<?php

declare(strict_types=1);

namespace App\Infrastructure\WebApp\Api\Http;

use App\Application\WebApp\Api\RateLimit\ApiKeyRateLimitAttributes;
use App\Application\WebApp\Api\RateLimit\ApiKeyRateLimitGateInterface;
use App\Application\WebApp\Api\RateLimit\ApiKeyRateLimitPolicy;
use App\Domain\WebApp\Endpoint\Entity\EndpointResult;
use App\Infrastructure\WebApp\Endpoint\Http\JsonResponder;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Rate limit для аутентифицированных запросов /api/*: 429 JSON + Retry-After / X-RateLimit-*.
 */
final class ApiRateLimitSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private ApiKeyRateLimitGateInterface $rateLimitGate,
        private JsonResponder $jsonResponder,
        private int $defaultLimitPerMinute,
        private int $defaultLimitPerHour,
        private int $defaultLimitPerDay,
        private int $defaultLimitPerMonth,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 7],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!$request->attributes->has(ApiKeyRateLimitAttributes::API_KEY_ID)) {
            return;
        }

        $apiKeyId = $request->attributes->get(ApiKeyRateLimitAttributes::API_KEY_ID);
        if (!is_int($apiKeyId) && !(is_string($apiKeyId) && ctype_digit($apiKeyId))) {
            return;
        }

        $decision = $this->rateLimitGate->consume(
            (int) $apiKeyId,
            $this->buildPolicy($request),
        );

        if ($decision->isAccepted()) {
            return;
        }

        $response = $this->jsonResponder->toHttpResponse(
            EndpointResult::failure(
                'endpoint.error.rate_limit_exceeded',
                429,
                errorCode: 'rate_limit_exceeded',
            ),
        );
        $response->headers->set('Retry-After', (string) $decision->getRetryAfter());
        $response->headers->set('X-RateLimit-Limit', (string) $decision->getLimit());
        $response->headers->set('X-RateLimit-Remaining', '0');
        $response->headers->set('X-RateLimit-Window', $decision->getWindow()->value);

        $event->setResponse($response);
    }

    private function buildPolicy(Request $request): ApiKeyRateLimitPolicy
    {
        return new ApiKeyRateLimitPolicy(
            $this->resolveLimit($request, ApiKeyRateLimitAttributes::RATE_LIMIT_PER_MINUTE, $this->defaultLimitPerMinute),
            $this->resolveLimit($request, ApiKeyRateLimitAttributes::RATE_LIMIT_PER_HOUR, $this->defaultLimitPerHour),
            $this->resolveLimit($request, ApiKeyRateLimitAttributes::RATE_LIMIT_PER_DAY, $this->defaultLimitPerDay),
            $this->resolveLimit($request, ApiKeyRateLimitAttributes::RATE_LIMIT_PER_MONTH, $this->defaultLimitPerMonth),
        );
    }

    private function resolveLimit(Request $request, string $attribute, int $default): int
    {
        if (!$request->attributes->has($attribute)) {
            return $default;
        }

        $value = $request->attributes->get($attribute);
        if ($value === null) {
            return $default;
        }

        if (!is_int($value) && !(is_string($value) && ctype_digit($value))) {
            return $default;
        }

        return (int) $value;
    }
}

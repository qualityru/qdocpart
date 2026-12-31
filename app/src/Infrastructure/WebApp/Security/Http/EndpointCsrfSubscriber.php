<?php

declare(strict_types=1);

namespace App\Infrastructure\WebApp\Security\Http;

use App\Application\WebApp\Security\HtmlFormCsrfTokens;
use App\Domain\WebApp\Endpoint\Entity\EndpointResult;
use App\Infrastructure\WebApp\Endpoint\Http\EndpointRequestClassifier;
use App\Infrastructure\WebApp\Endpoint\Http\JsonResponder;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * CSRF для mutating AJAX endpoint'ов (_route_type: ajax): заголовок X-CSRF-Token или _token в теле.
 * GET/HEAD и API — вне scope (см. doc/CSRF_AND_FORMS.md).
 */
final class EndpointCsrfSubscriber implements EventSubscriberInterface
{
    /** @var list<string> */
    private const MUTATING_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function __construct(
        private CsrfTokenManagerInterface $csrfTokenManager,
        private EndpointRequestClassifier $endpointRequestClassifier,
        private JsonResponder $jsonResponder,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 16],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!in_array($request->getMethod(), self::MUTATING_METHODS, true)) {
            return;
        }

        if (!$this->endpointRequestClassifier->isAjaxRequest($request)) {
            return;
        }

        if ($request->attributes->get('_csrf') === false) {
            return;
        }

        $tokenValue = $this->resolveTokenValue($request);
        $token = new CsrfToken(HtmlFormCsrfTokens::SUBMIT_TOKEN_ID, $tokenValue);

        if ($this->csrfTokenManager->isTokenValid($token)) {
            return;
        }

        $event->setResponse($this->jsonResponder->toHttpResponse(
            EndpointResult::failure(
                'endpoint.error.csrf_invalid',
                403,
                errorCode: 'csrf_invalid',
            ),
        ));
    }

    private function resolveTokenValue(Request $request): string
    {
        $header = $request->headers->get(HtmlFormCsrfTokens::AJAX_CSRF_HEADER);
        if (is_string($header) && $header !== '') {
            return $header;
        }

        $fromPost = $request->request->get(HtmlFormCsrfTokens::SUBMIT_FIELD_NAME);
        if (is_string($fromPost) && $fromPost !== '') {
            return $fromPost;
        }

        $content = $request->getContent();
        if (!is_string($content) || $content === '') {
            return '';
        }

        $decoded = json_decode($content, true);
        if (!is_array($decoded)) {
            return '';
        }

        $fromJson = $decoded[HtmlFormCsrfTokens::SUBMIT_FIELD_NAME] ?? null;

        return is_string($fromJson) ? $fromJson : '';
    }
}

<?php

declare(strict_types=1);

namespace App\Infrastructure\WebApp\Endpoint\Http\Security;

use App\Infrastructure\WebApp\Endpoint\Http\EndpointRequestClassifier;
use App\Application\WebApp\Page\Http\WebPageAreaResolverInterface;
use App\Domain\WebApp\Endpoint\Entity\EndpointResult;
use App\Domain\WebApp\Page\Enum\WebPageArea;
use App\Infrastructure\WebApp\Endpoint\Http\JsonResponder;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/**
 * Entry point Security: endpoint → JSON 401; HTML-страницы → redirect на login (admin/client).
 */
final class EndpointAuthenticationEntryPoint implements AuthenticationEntryPointInterface
{
    public function __construct(
        private EndpointRequestClassifier $endpointRequestClassifier,
        private JsonResponder $jsonResponder,
        private WebPageAreaResolverInterface $webPageAreaResolver,
    ) {}

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        if ($this->endpointRequestClassifier->isEndpointRequest($request)) {
            return $this->jsonResponder->toHttpResponse(
                EndpointResult::failure(
                    'endpoint.error.unauthenticated',
                    401,
                    errorCode: 'unauthenticated',
                ),
            );
        }

        return new RedirectResponse($this->resolveLoginPath($request));
    }

    private function resolveLoginPath(Request $request): string
    {
        $area = $this->webPageAreaResolver->resolveFromPath($request->getPathInfo());

        if ($area === WebPageArea::ADMIN) {
            $adminPrefix = $this->webPageAreaResolver->adminPathPrefix();
            if ($adminPrefix === '') {
                return '/login';
            }

            return $adminPrefix.'/login';
        }

        return '/login';
    }
}

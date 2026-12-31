<?php

declare(strict_types=1);

namespace App\Infrastructure\WebApp\Endpoint\Http\Security;

use App\Infrastructure\WebApp\Endpoint\Http\EndpointRequestClassifier;
use App\Domain\WebApp\Endpoint\Entity\EndpointResult;
use App\Infrastructure\WebApp\Endpoint\Http\JsonResponder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Authorization\AccessDeniedHandlerInterface;

/**
 * Access denied Security: endpoint → JSON 403; HTML-страницы → стандартное поведение Symfony.
 */
final class EndpointAccessDeniedHandler implements AccessDeniedHandlerInterface
{
    public function __construct(
        private EndpointRequestClassifier $endpointRequestClassifier,
        private JsonResponder $jsonResponder,
    ) {}

    public function handle(Request $request, AccessDeniedException $accessDeniedException): ?Response
    {
        if (!$this->endpointRequestClassifier->isEndpointRequest($request)) {
            return null;
        }

        return $this->jsonResponder->toHttpResponse(
            EndpointResult::failure(
                'endpoint.error.access_denied',
                403,
                errorCode: 'access_denied',
            ),
        );
    }
}

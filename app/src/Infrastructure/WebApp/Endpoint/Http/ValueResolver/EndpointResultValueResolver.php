<?php

declare(strict_types=1);

namespace App\Infrastructure\WebApp\Endpoint\Http\ValueResolver;

use App\Application\WebApp\Endpoint\DTO\ResolveEndpointResultInput;
use App\Application\WebApp\Endpoint\Exception\EndpointAccessDeniedException;
use App\Application\WebApp\Endpoint\Exception\EndpointHandlerNotFoundException;
use App\Application\WebApp\Endpoint\Service\EndpointResultService;
use App\Domain\WebApp\Endpoint\Entity\EndpointResult;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

/**
 * Резолвер EndpointResult: собирает ResolveEndpointResultInput из Request и вызывает EndpointResultService.
 */
final class EndpointResultValueResolver implements ValueResolverInterface
{
    public function __construct(
        private EndpointResultService $endpointResultService,
    ) {}

    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        if ($argument->getType() !== EndpointResult::class) {
            return [];
        }

        $handlerClass = $request->attributes->get('_handler');
        if (!is_string($handlerClass) || $handlerClass === '') {
            return [];
        }

        $accessRoutes = $request->attributes->get('_access_routes', []);
        if (!is_array($accessRoutes)) {
            $accessRoutes = [];
        }

        /** @var list<string> $accessRoutes */
        $accessRoutes = array_values(array_filter($accessRoutes, 'is_string'));

        $bodyParams = $request->request->all();
        $content = $request->getContent();
        if ($bodyParams === [] && is_string($content) && $content !== '') {
            $decoded = json_decode($content, true);
            if (is_array($decoded)) {
                $bodyParams = $decoded;
            }
        }

        $input = new ResolveEndpointResultInput(
            handlerClass: $handlerClass,
            accessRoutes: $accessRoutes,
            attributes: $request->attributes->all(),
            queryParams: $request->query->all(),
            bodyParams: $bodyParams,
            method: $request->getMethod(),
        );

        try {
            yield $this->endpointResultService->resolve($input);
        } catch (EndpointAccessDeniedException) {
            yield EndpointResult::failure(
                'endpoint.error.access_denied',
                403,
                errorCode: 'access_denied',
            );
        } catch (EndpointHandlerNotFoundException) {
            yield EndpointResult::failure(
                'endpoint.error.handler_not_found',
                500,
                errorCode: 'handler_not_found',
            );
        }
    }
}

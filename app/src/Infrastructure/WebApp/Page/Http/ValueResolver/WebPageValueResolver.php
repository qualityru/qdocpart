<?php

namespace App\Infrastructure\WebApp\Page\Http\ValueResolver;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\Enum\WebPageDenyBehavior;
use App\Application\WebApp\Page\Exception\WebPageAccessDeniedException;
use App\Application\WebApp\Page\Exception\WebPageNotFoundException;
use App\Application\WebApp\Page\Service\WebPageService;
use App\Domain\WebApp\Page\Entity\WebPage;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class WebPageValueResolver implements ValueResolverInterface
{
    public function __construct(
        private WebPageService $webPageService
    ) {}

    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        if ($argument->getType() !== WebPage::class) {
            return [];
        }

        $lookupClass = $request->attributes->get('_lookup');
        if (!is_string($lookupClass) || $lookupClass === '') {
            return [];
        }

        $builderClass = $request->attributes->get('_builder');
        if (!is_string($builderClass) || $builderClass === '') {
            return [];
        }

        $attributes = $request->attributes->all();
        $attributes['url'] = ltrim($request->getPathInfo(), '/');
        $input = new ResolveWebPageInput(
            $lookupClass,
            $builderClass,
            $attributes,
            $request->request->all(),
            $request->getMethod(),
        );
        try {
            $webPage = $this->webPageService->resolve($input);
        } catch (WebPageNotFoundException $exception) {
            throw new NotFoundHttpException($exception->getMessage(), $exception);
        } catch (WebPageAccessDeniedException $exception) {
            throw $this->toHttpException($exception);
        }

        if ($webPage !== null) {
            yield $webPage;
        }
    }

    private function toHttpException(WebPageAccessDeniedException $exception): \Throwable
    {
        return match ($exception->getDenyBehavior()) {
            WebPageDenyBehavior::NotFound => new NotFoundHttpException($exception->getMessage(), $exception),
            WebPageDenyBehavior::Forbidden => new AccessDeniedHttpException($exception->getMessage(), $exception),
        };
    }
}

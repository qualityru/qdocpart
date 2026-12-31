<?php

namespace App\Application\WebApp\Page\Builder;

use App\Application\User\Security\CurrentActorProviderInterface;
use App\Application\User\UserGroup\UserGroupTreeViewBuilder;
use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\Http\WebPageAreaResolverInterface;
use App\Application\WebApp\Page\Routing\RouteCategoryProviderInterface;
use App\Application\WebApp\Page\Routing\SystemRouteCatalogInterface;
use App\Application\WebApp\Page\Routing\DTO\ManageableSystemRoute;
use App\Application\WebApp\Page\Security\Exception\SystemAccessSaveException;
use App\Application\WebApp\Page\Security\SystemAccessRepositoryInterface;
use App\Application\WebApp\Page\Security\SystemAccessSaveHandler;
use App\Domain\WebApp\Page\DTO\WebPageFlashMessage;
use App\Domain\WebApp\Page\DTO\WebPageRedirect;
use App\Domain\WebApp\Page\Entity\WebPage;
use App\Domain\WebApp\Page\Enum\PageType;

/**
 * Билдер страницы редактирования прав доступа к системным маршрутам.
 * Обрабатывает и POST-запрос этой страницы (сохранение прав + редирект на GET того же маршрута).
 */
class SystemAccessWebPageBuilder implements WebPageBuilderInterface, WebPagePostHandlerInterface
{
    public function __construct(
        private SystemRouteCatalogInterface $systemRouteCatalog,
        private RouteCategoryProviderInterface $routeCategoryProvider,
        private SystemAccessRepositoryInterface $systemAccessRepository,
        private UserGroupTreeViewBuilder $userGroupTreeViewBuilder,
        private WebPageAreaResolverInterface $webPageAreaResolver,
        private CurrentActorProviderInterface $currentActorProvider,
        private SystemAccessSaveHandler $saveHandler,
    ) {}

    public function build(ResolveWebPageInput $input): WebPage
    {
        $webPage = new WebPage(PageType::SYSTEM);

        $routes = $this->systemRouteCatalog->listSystemRoutes();
        $routeNames = array_map(
            static fn (ManageableSystemRoute $route): string => $route->getName(),
            $routes,
        );
        $accessByRoute = $this->normalizeAccessByRoute(
            $this->systemAccessRepository->findAllowedGroupIdsByRouteNames($routeNames),
            $routeNames,
        );

        $webPage->addData([
            'routeCategories' => $this->buildRouteCategories($routes, $accessByRoute),
            'groups' => $this->userGroupTreeViewBuilder->buildTree(),
            'accessByRoute' => $accessByRoute,
            'actorGroupIds' => array_values(array_map(
                'intval',
                $this->currentActorProvider->getCurrentActor()->getGroupIds(),
            )),
            'selfLockRoutes' => $this->collectSelfLockRouteNames($routes),
        ]);

        return $webPage;
    }

    public function handlePost(ResolveWebPageInput $input): WebPage
    {
        $decoded = json_decode((string) $input->getBodyParam('access_by_route', ''), true);
        if (!is_array($decoded)) {
            return $this->buildRedirectPage($input, WebPageFlashMessage::danger('system_access.error.invalid_payload'));
        }

        try {
            $this->saveHandler->save($decoded);
            $flashMessage = WebPageFlashMessage::success('system_access.saved');
        } catch (SystemAccessSaveException $exception) {
            $flashMessage = WebPageFlashMessage::danger(
                $exception->getMessageKey(),
                $exception->getMessageParams(),
            );
        }

        return $this->buildRedirectPage($input, $flashMessage);
    }

    /**
     * WebPage без данных для рендеринга: только редирект на GET текущего маршрута (PRG) и flash-сообщение.
     */
    private function buildRedirectPage(ResolveWebPageInput $input, WebPageFlashMessage $flashMessage): WebPage
    {
        $redirect = new WebPageRedirect(
            $input->getRouteName() ?? 'page_admin_system_access_edit',
            $input->getRouteParams(),
            [$flashMessage],
        );

        return (new WebPage(PageType::SYSTEM))->setRedirect($redirect);
    }

    /**
     * @param list<ManageableSystemRoute> $routes
     * @param array<string, list<int>>  $accessByRoute
     *
     * @return list<array<string, mixed>>
     */
    private function buildRouteCategories(array $routes, array $accessByRoute): array
    {
        $routesByCategory = [];
        foreach ($routes as $route) {
            $routesByCategory[$route->getCategoryCode()][] = [
                'name' => $route->getName(),
                'path' => $route->getPath(),
                'labelKey' => $route->getLabelKey(),
                'zone' => $this->webPageAreaResolver->resolveFromPath($route->getPath())->value,
                'groupCount' => count($accessByRoute[$route->getName()] ?? []),
            ];
        }

        $categories = [];
        $usedCategoryCodes = [];
        foreach ($this->routeCategoryProvider->listCategories() as $category) {
            $categoryRoutes = $routesByCategory[$category->getCode()] ?? [];
            if ($categoryRoutes === []) {
                continue;
            }

            usort($categoryRoutes, static fn (array $a, array $b): int => strcmp($a['labelKey'], $b['labelKey']));

            $categories[] = [
                'code' => $category->getCode(),
                'label' => $category->getLabel(),
                'order' => $category->getOrder(),
                'routes' => $categoryRoutes,
            ];
            $usedCategoryCodes[$category->getCode()] = true;
        }

        foreach ($routesByCategory as $categoryCode => $categoryRoutes) {
            if (isset($usedCategoryCodes[$categoryCode]) || $categoryRoutes === []) {
                continue;
            }

            usort($categoryRoutes, static fn (array $a, array $b): int => strcmp($a['labelKey'], $b['labelKey']));

            $categories[] = [
                'code' => (string) $categoryCode,
                'label' => (string) $categoryCode,
                'order' => 999,
                'routes' => $categoryRoutes,
            ];
        }

        usort($categories, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        return $categories;
    }

    /**
     * @param array<string, list<int>> $accessByRoute
     * @param list<string>             $routeNames
     *
     * @return array<string, list<int>>
     */
    private function normalizeAccessByRoute(array $accessByRoute, array $routeNames): array
    {
        $normalized = [];
        foreach ($routeNames as $routeName) {
            $normalized[$routeName] = array_values(array_map('intval', $accessByRoute[$routeName] ?? []));
        }

        return $normalized;
    }

    /**
     * @param list<ManageableSystemRoute> $routes
     *
     * @return list<string>
     */
    private function collectSelfLockRouteNames(array $routes): array
    {
        $routeNames = [];
        foreach ($routes as $route) {
            if ($route->isSelfLock()) {
                $routeNames[] = $route->getName();
            }
        }

        return $routeNames;
    }
}

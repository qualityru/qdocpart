<?php

namespace App\Application\WebApp\Topbar;

use App\Application\Shared\UiTranslatorInterface;
use App\Application\User\Security\CurrentActor;
use App\Application\WebApp\Menu\MenuLinkNode;
use App\Application\WebApp\Menu\Security\MenuAccessFilterInterface;
use App\Application\WebApp\Topbar\Cache\TopbarSnapshotCacheInterface;
use App\Application\WebApp\Topbar\State\TopbarItemStateResolverInterface;
use App\Domain\WebApp\Topbar\DTO\TopbarItemRuntimeState;
use App\Domain\WebApp\Topbar\DTO\TopbarSnapshotItemView;
use App\Domain\WebApp\Topbar\Entity\TopbarItem;
use App\Domain\WebApp\Topbar\Enum\TopbarLinkType;
use App\Domain\WebApp\Topbar\Enum\TopbarStateSource;
use App\Domain\WebApp\Topbar\Repository\TopbarItemRepositoryInterface;

final class TopbarSnapshotProvider implements TopbarSnapshotProviderInterface
{
    private const CACHE_TTL_SECONDS = 120;

    /** @param iterable<TopbarItemStateResolverInterface> $stateResolvers */
    public function __construct(
        private TopbarItemRepositoryInterface $topbarItemRepository,
        private TopbarLinkResolver $linkResolver,
        private MenuAccessFilterInterface $menuAccessFilter,
        private UiTranslatorInterface $translator,
        private TopbarSnapshotCacheInterface $cache,
        private iterable $stateResolvers,
    ) {}

    public function getSnapshot(CurrentActor $actor): array
    {
        if (!$actor->isAuthenticated()) {
            return ['items' => []];
        }

        $locale = $this->translator->getLocale();
        $cacheKey = sprintf('topbar_snapshot_%d_%s', $actor->getId(), $locale);

        $items = $this->cache->get(
            $cacheKey,
            fn (): array => $this->buildItems($actor),
            self::CACHE_TTL_SECONDS,
        );

        return [
            'items' => array_map(fn (array $item): array => $this->localizeItem($item), $items),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildItems(CurrentActor $actor): array
    {
        $result = [];

        foreach ($this->topbarItemRepository->findAllEnabledOrdered() as $catalogItem) {
            $debugShow = $catalogItem->isDebugShow();

            if (!$debugShow && !$this->canAccess($catalogItem)) {
                continue;
            }

            $runtime = $this->resolveRuntime($catalogItem, $actor);
            if (!$debugShow && !$runtime->visible) {
                continue;
            }

            if (
                !$debugShow
                && $catalogItem->hasCounter()
                && !$catalogItem->isShowWhenCounterZero()
            ) {
                $count = $runtime->counter ?? 0;
                if ($count <= 0) {
                    continue;
                }
            }

            $view = $this->buildView($catalogItem, $runtime);
            if ($view !== null) {
                $result[] = $view->toCacheArray();
            }
        }

        return $result;
    }

    private function canAccess(TopbarItem $item): bool
    {
        if ($item->isShowAnyway()) {
            return true;
        }

        if (!$item->hasLink() || $item->getLinkType() === TopbarLinkType::None) {
            return true;
        }

        $linkRef = $item->getLinkRef();
        if ($linkRef === null || $linkRef === '') {
            return true;
        }

        $accessRef = $this->linkResolver->stripQueryFromRef($linkRef);
        if ($accessRef === null || $accessRef === '') {
            return true;
        }

        $rawUrl = $this->linkResolver->buildRawUrl($item->getLinkType(), $accessRef);
        $resolvedUrl = $this->linkResolver->buildResolvedUrl($item->getLinkType(), $accessRef);

        if ($rawUrl === null || $resolvedUrl === null) {
            return false;
        }

        $node = new MenuLinkNode($rawUrl, $resolvedUrl, $item->isShowAnyway());

        return $this->menuAccessFilter->filter([$node]) !== [];
    }

    private function resolveRuntime(TopbarItem $item, CurrentActor $actor): TopbarItemRuntimeState
    {
        if ($item->getStateSource() === TopbarStateSource::None) {
            return new TopbarItemRuntimeState();
        }

        foreach ($this->stateResolvers as $resolver) {
            if ($resolver->supports($item)) {
                return $resolver->resolve($item, $actor);
            }
        }

        return new TopbarItemRuntimeState(visible: false);
    }

    private function buildView(TopbarItem $item, TopbarItemRuntimeState $runtime): ?TopbarSnapshotItemView
    {
        $url = null;
        $clickable = false;

        if ($item->hasLink() && $item->getLinkRef() !== null && $item->getLinkRef() !== '') {
            $url = $this->linkResolver->buildResolvedUrl($item->getLinkType(), $item->getLinkRef());
            if ($runtime->urlQuery !== null && $url !== null) {
                $separator = str_contains($url, '?') ? '&' : '?';
                $url .= $separator . ltrim($runtime->urlQuery, '?&');
            }
            $clickable = $url !== null;
        }

        $textKey = $runtime->textKey ?? $item->getTextKey();
        $titleKey = $item->getTitleKey();

        $counter = $item->hasCounter() ? max(0, $runtime->counter ?? 0) : null;
        $background = $item->isBackgroundEnabled() ? $runtime->background : null;

        return new TopbarSnapshotItemView(
            code: $item->getCode(),
            iconClass: $item->getIconClass(),
            iconStyle: $item->getIconStyle(),
            iconColor: $item->getIconColor(),
            url: $url,
            linkTarget: $item->getLinkTarget(),
            clickable: $clickable,
            hasText: $item->hasText(),
            text: null,
            title: null,
            titleKey: $titleKey,
            textKey: $textKey,
            background: $background,
            counter: $counter,
            warningSign: $item->hasWarningSign() ? $runtime->warningSign : null,
            visibleFrom: $item->getVisibleFrom(),
            debugShow: $item->isDebugShow(),
        );
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private function localizeItem(array $item): array
    {
        $titleKey = $item['titleKey'] ?? null;
        $textKey = $item['textKey'] ?? null;
        unset($item['titleKey'], $item['textKey']);

        $item['title'] = is_string($titleKey) && $titleKey !== ''
            ? $this->translator->trans($titleKey, [], 'messages')
            : null;
        $item['text'] = is_string($textKey) && $textKey !== ''
            ? $this->translator->trans($textKey, [], 'messages')
            : null;

        return $item;
    }
}

<?php

namespace App\Application\WebApp\Menu;

use App\Application\WebApp\Menu\Security\MenuAccessFilterInterface;
use App\Application\WebApp\Menu\Source\MenuSourceInterface;
use InvalidArgumentException;

/**
 * Единый провайдер меню: выбирает источник по коду, прогоняет дерево через
 * фильтр доступа и мемоизирует результат по коду в рамках запроса (несколько
 * меню на странице кэшируются независимо).
 */
final class MenuProvider implements MenuProviderInterface
{
    /** @var array<string, MenuSourceInterface>|null */
    private ?array $sourcesByCode = null;

    /** @var array<string, list<\App\Domain\WebApp\Menu\Contract\MenuNodeInterface>> */
    private array $cache = [];

    /**
     * @param iterable<MenuSourceInterface> $menuSources
     */
    public function __construct(
        private iterable $menuSources,
        private MenuAccessFilterInterface $accessFilter,
    ) {}

    public function getAccessibleMenu(string $menuCode): array
    {
        if (array_key_exists($menuCode, $this->cache)) {
            return $this->cache[$menuCode];
        }

        $source = $this->resolveSource($menuCode);
        if ($source === null) {
            throw new InvalidArgumentException(sprintf('Неизвестный код меню: "%s".', $menuCode));
        }

        return $this->cache[$menuCode] = $this->accessFilter->filter($source->load());
    }

    private function resolveSource(string $menuCode): ?MenuSourceInterface
    {
        if ($this->sourcesByCode === null) {
            $map = [];
            foreach ($this->menuSources as $source) {
                $map[$source->getCode()] = $source;
            }
            $this->sourcesByCode = $map;
        }

        return $this->sourcesByCode[$menuCode] ?? null;
    }
}

<?php

namespace App\Domain\WebApp\Menu\Entity;

use App\Domain\WebApp\Menu\Contract\MenuNodeInterface;
use LogicException;

class ControlGroup implements MenuNodeInterface
{
    private int $id;
    private string $caption;
    private int $order;
    private ?string $fontawesomeClass = null;

    /** @var ControlItem[] */
    private array $items = [];

    public function __construct(){}

    public function addItem(ControlItem $item): self
    {
        if ($item->getControlGroup() !== $this->getId()) {
            throw new LogicException('ControlItem must belong to this ControlGroup.');
        }

        $this->items[] = $item;
        return $this;
    }

    /**
     * @param ControlItem[] $items
     */
    public function setItems(array $items): self
    {
        $this->items = [];
        foreach ($items as $item) {
            if (!$item instanceof ControlItem) {
                throw new LogicException('All items must be instances of ControlItem.');
            }
            $this->addItem($item);
        }

        return $this;
    }



    //setters
    public function setId(int $value) : ControlGroup
    {
        $this->id = $value;
        return $this;
    }
    public function setCaption(string $value) : ControlGroup
    {
        $this->caption = $value;
        return $this;
    }
    public function setOrder(int $value) : ControlGroup
    {
        $this->order = $value;
        return $this;
    }
    public function setFontawesomeClass(?string $value) : ControlGroup
    {
        $this->fontawesomeClass = $value;
        return $this;
    }


    //getters

    public function getId() : int
    {
        return $this->id;
    }
    public function getCaption() : string
    {
        return $this->caption;
    }
    public function getOrder() : int
    {
        return $this->order;
    }
    public function getFontawesomeClass() : ?string
    {
        return $this->fontawesomeClass;
    }


    /**
     * @return ControlItem[]
     */
    public function getItems(): array
    {
        return $this->items;
    }


    //MenuNodeInterface: группа - ветвь-заголовок дерева меню (без собственной ссылки)

    public function getMenuUrl(): ?string
    {
        return null;
    }

    public function getMenuResolvedUrl(): ?string
    {
        return null;
    }

    public function isShowAnyway(): bool
    {
        return false;
    }

    /**
     * @return list<MenuNodeInterface>
     */
    public function getMenuChildren(): array
    {
        return array_values($this->items);
    }

    /**
     * @param list<MenuNodeInterface> $children
     */
    public function setMenuChildren(array $children): void
    {
        $this->setItems($children);
    }
}

?>
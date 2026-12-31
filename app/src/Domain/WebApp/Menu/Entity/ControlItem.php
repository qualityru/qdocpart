<?php

namespace App\Domain\WebApp\Menu\Entity;

use App\Domain\WebApp\Menu\Contract\MenuNodeInterface;

class ControlItem implements MenuNodeInterface
{
    private int $id;
    private int $controlGroup;
    private string $caption;
    private string $url;
    private ?string $resolvedUrl = null;
    private string $img;
    private int $order;
    private string $backgroundColor;
    private string $fontawesomeClass;
    private string $target;
    private bool $showAnyway;


    public function __construct(){}

    //setters
    public function setId(int $value) : ControlItem
    {
        $this->id = $value;
        return $this;
    }
    public function setControlGroup(int $value) : ControlItem
    {
        $this->controlGroup = $value;
        return $this;
    }
    public function setCaption(string $value) : ControlItem
    {
        $this->caption = $value;
        return $this;
    }
    public function setUrl(string $value) : ControlItem
    {
        $this->url = $value;
        return $this;
    }
    public function setResolvedUrl(string $value) : ControlItem
    {
        $this->resolvedUrl = $value;
        return $this;
    }
    public function setImg(string $value) : ControlItem
    {
        $this->img = $value;
        return $this;
    }
    public function setOrder(int $value) : ControlItem
    {
        $this->order = $value;
        return $this;
    }
    public function setBackgroundColor(string $value) : ControlItem
    {
        $this->backgroundColor = $value;
        return $this;
    }
    public function setFontawesomeClass(string $value) : ControlItem
    {
        $this->fontawesomeClass = $value;
        return $this;
    }
    public function setTarget(string $value) : ControlItem
    {
        $this->target = $value;
        return $this;
    }
    public function setShowAnyway(bool $value) : ControlItem
    {
        $this->showAnyway = $value;
        return $this;
    }

    //getters
    public function getId() : int
    {
        return $this->id;
    }
    public function getControlGroup() : int
    {
        return $this->controlGroup;
    }
    public function getCaption() : string
    {
        return $this->caption;
    }
    public function getUrl() : string
    {
        return $this->url;
    }
    public function getResolvedUrl() : ?string
    {
        return $this->resolvedUrl;
    }
    public function getImg() : string
    {
        return $this->img;
    }
    public function getOrder() : int
    {
        return $this->order;
    }
    public function getBackgroundColor() : string
    {
        return $this->backgroundColor;
    }
    public function getFontawesomeClass() : string
    {
        return $this->fontawesomeClass;
    }
    public function getTarget() : string
    {
        return $this->target;
    }
    public function getShowAnyway() : bool
    {
        return $this->showAnyway;
    }


    //MenuNodeInterface: item - лист дерева меню (есть ссылка, детей нет)

    public function getMenuUrl(): ?string
    {
        return $this->url;
    }

    public function getMenuResolvedUrl(): ?string
    {
        return $this->resolvedUrl;
    }

    public function isShowAnyway(): bool
    {
        return $this->showAnyway;
    }

    /**
     * @return list<MenuNodeInterface>
     */
    public function getMenuChildren(): array
    {
        return [];
    }

    /**
     * @param list<MenuNodeInterface> $children
     */
    public function setMenuChildren(array $children): void
    {
        // Лист не имеет детей - обрезка ничего не меняет.
    }
}

?>
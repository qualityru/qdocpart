<?php

namespace App\Domain\WebApp\Page\Entity;

use App\Domain\WebApp\Page\Enum\PageType;
use App\Domain\WebApp\Page\DTO\WebPageContextData;
use App\Domain\WebApp\Page\DTO\BreadcrumbItem;
use App\Domain\WebApp\Page\DTO\WebPageRedirect;

class WebPage
{
    // Пустые значения по умолчанию: метаданные применяются не для каждой WebPage (например, при редиректе),
    // а чтение неинициализированного типизированного свойства в PHP - ошибка.
    private string $h1Tag = '';
    private string $titleTag = '';
    private string $metaDescriptionTag = '';
    private string $metaKeywordsTag = '';
    private string $metaAuthorTag = '';

    //Здесь храним данные для содержимого страницы. Twig-шаблон соответствующей страницы знает, что с этим делать, т.е. знает структуру внутри $data, которая у каждой страницы - своя
    private array $data = [];

    // Общие данные оболочки (приветствие, корзина, реклама и т.д.) — одинаковые по смыслу на многих страницах зоны admin/client
    private ?WebPageContextData $contextData = null;

    // Хлебные крошки. Свои у каждой страницы, поэтому это отдельное поле, а не contextData.
    /** @var list<BreadcrumbItem> */
    private array $breadcrumbItems = [];

    // Заполняется только при обработке POST-запроса страницы (PRG): вместо рендеринга выполняется редирект.
    private ?WebPageRedirect $redirect = null;

    public function __construct(private PageType $type){}

    //setters

    public function setH1Tag(string $value)
    {
        $this->h1Tag = $value;
        return $this;
    }

    public function setTitleTag(string $value)
    {
        $this->titleTag = $value;
        return $this;
    }

    public function setMetaDescriptionTag(string $value)
    {
        $this->metaDescriptionTag = $value;
        return $this;
    }

    public function setMetaKeywordsTag(string $value)
    {
        $this->metaKeywordsTag = $value;
        return $this;
    }

    public function setMetaAuthorTag(string $value)
    {
        $this->metaAuthorTag = $value;
        return $this;
    }

    public function addData(array|string $key, mixed $value = null): self
    {
        if (is_array($key)) {
            $this->data = array_merge($this->data, $key);
            return $this;
        }

        $this->data[$key] = $value;
        return $this;
    }



    //getters
    public function getH1Tag()
    {
        return $this->h1Tag;
    }

    public function getTitleTag()
    {
        return $this->titleTag;
    }

    public function getMetaDescriptionTag()
    {
        return $this->metaDescriptionTag;
    }

    public function getMetaKeywordsTag()
    {
        return $this->metaKeywordsTag;
    }

    public function getMetaAuthorTag()
    {
        return $this->metaAuthorTag;
    }

    public function getData()
    {
        return $this->data;
    }

    public function setContextData(WebPageContextData $contextData): self
    {
        $this->contextData = $contextData;

        return $this;
    }

    public function getContextData(): ?WebPageContextData
    {
        return $this->contextData;
    }

    /**
     * @param list<BreadcrumbItem> $breadcrumbItems
     */
    public function setBreadcrumbItems(array $breadcrumbItems): self
    {
        $this->breadcrumbItems = $breadcrumbItems;

        return $this;
    }

    /**
     * @return list<BreadcrumbItem>
     */
    public function getBreadcrumbItems(): array
    {
        return $this->breadcrumbItems;
    }

    public function setRedirect(WebPageRedirect $redirect): self
    {
        $this->redirect = $redirect;

        return $this;
    }

    /**
     * Не null - страницу рендерить нельзя, нужно выполнить редирект (см. WebPageRedirectResponder).
     */
    public function getRedirect(): ?WebPageRedirect
    {
        return $this->redirect;
    }

    public function getType(): PageType
    {
        return $this->type;
    }
}
<?php

namespace App\Domain\WebApp\Page\Repository;

use App\Domain\WebApp\Page\Entity\Content;

/**
 * ЭТАП symfony_start
 * 
 * Репозиторий для работы с контентом.
 * Это интерфейс, который будет использоваться для работы с доменной сущностью Content (пользоваетельская страница из таблицы content).
 * В процессе переходного периода Docpart на Symfony в той таблице пока еще хранятся некоторые системные страницы ПУ и клиентской части.
 * После полного перехода на Symfony, в таблице content останутся только пользовательские страницы и только для клиентской части. Вот тогда и станут востребованными: сущность Content, интерфейс ее репозитория ContentRepositoryInterface, реализация этого репозитория и др. компоненты, а также их применение в чекере, резолвере и т.д.
 * 
 * Почему некоторые из этих компонентов сделаны на этапе symfony_start? - чтобы потом не забыть, как оно было оптимально продумано и как оно красиво согласуется с системными страницами
 */

interface ContentRepositoryInterface
{
    public function findByUrl(string $url): ?Content;

    public function findMain(): ?Content;

    /**
     * Материалы по списку URL с фильтром по зоне (is_frontend), одним запросом.
     * Нужно для построения хлебных крошек без N запросов.
     *
     * @param list<string> $urls
     * @return array<string, Content> ключ - url материала
     */
    public function findByUrls(array $urls, bool $isFrontend): array;
}


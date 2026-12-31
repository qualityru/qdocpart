<?php

namespace App\Domain\WebApp\Menu\Repository;

interface ControlGroupRepositoryInterface
{
    //Получить массив с объектами ControlGroup с заполненным массивом $items, содержащим объекты ControlItem
    public function findAll() : array;

}

?>
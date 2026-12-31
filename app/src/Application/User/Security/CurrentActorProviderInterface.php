<?php

namespace App\Application\User\Security;

interface CurrentActorProviderInterface
{
    /**
     * Вернуть текущего actor'а запроса.
     * Аутентифицирован - данные из User. Гость - id = 0 и гостевая группа.
     */
    public function getCurrentActor(): CurrentActor;
}

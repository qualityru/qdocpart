<?php

namespace App\Application\WebApp\Topbar;

use App\Application\User\Security\CurrentActor;

interface TopbarSnapshotProviderInterface
{
    /**
     * @return array{items: list<array<string, mixed>>}
     */
    public function getSnapshot(CurrentActor $actor): array;
}

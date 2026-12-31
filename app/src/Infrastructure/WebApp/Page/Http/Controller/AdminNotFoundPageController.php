<?php

namespace App\Infrastructure\WebApp\Page\Http\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Fallback-контроллер: неизвестный путь админ-зоны → 404 HTML (ErrorPageController).
 */
final class AdminNotFoundPageController extends AbstractController
{
    public function notFound(): never
    {
        throw new NotFoundHttpException('Requested page was not found.');
    }
}

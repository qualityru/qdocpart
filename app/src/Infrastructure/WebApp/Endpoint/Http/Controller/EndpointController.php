<?php

declare(strict_types=1);

namespace App\Infrastructure\WebApp\Endpoint\Http\Controller;

use App\Domain\WebApp\Endpoint\Entity\EndpointResult;
use App\Infrastructure\WebApp\Endpoint\Http\JsonResponder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Универсальный контроллер AJAX/API endpoint: EndpointResult → JsonResponse через JsonResponder.
 */
final class EndpointController extends AbstractController
{
    public function __construct(
        private JsonResponder $jsonResponder,
    ) {}

    public function __invoke(EndpointResult $result): JsonResponse
    {
        return $this->jsonResponder->toHttpResponse($result);
    }
}

<?php

namespace App\Infrastructure\WebApp\Page\Http\Controller;

use App\Application\WebApp\Page\Error\ErrorWebPageBuilder;
use App\Infrastructure\WebApp\Page\Template\WebPageViewRenderer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ErrorPageController extends AbstractController
{
    public function __construct(
        private ErrorWebPageBuilder $errorWebPageBuilder,
        private WebPageViewRenderer $webPageViewRenderer,
    ) {}

    public function show(Request $request, FlattenException $exception): Response
    {
        $webPage = $this->errorWebPageBuilder->build($exception->getStatusCode(), $request->getPathInfo());
        $response = $this->webPageViewRenderer->renderWebPage(
            $webPage,
            'errors/error.html.twig',
            $exception->getStatusCode(),
        );

        foreach ($exception->getHeaders() as $name => $values) {
            $response->headers->set($name, $values);
        }

        return $response;
    }
}

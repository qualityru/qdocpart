<?php

declare(strict_types=1);

namespace App\Application\WebApp\Api\Handler;

use App\Application\WebApp\Endpoint\DTO\ResolveEndpointResultInput;
use App\Application\WebApp\Endpoint\Handler\EndpointHandlerInterface;
use App\Domain\WebApp\Endpoint\Entity\EndpointResult;

/**
 * Тестовый демонстрационный handler: локализованное «Hello, World» (i18n через messageKey).
 * Подключается из разных интерфейсов и зон:
 * API (/api/v1/hello), AJAX клиента (/ajax/hello), AJAX админки (/%docpart_admin_dir%/ajax/hello).
 * Один handler — демонстрация общей внутренней логики из разных внешних точек входа.
 */
final class HelloWorldEndpointHandler implements EndpointHandlerInterface
{
    public function handle(ResolveEndpointResultInput $input): EndpointResult
    {
        return EndpointResult::success(messageKey: 'api.hello.message');
    }
}

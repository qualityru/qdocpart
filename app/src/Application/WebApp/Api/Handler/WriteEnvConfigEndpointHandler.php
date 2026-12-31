<?php

declare(strict_types=1);

namespace App\Application\WebApp\Api\Handler;

use App\Application\Config\EnvFileWriterInterface;
use App\Application\Config\Exception\EnvFileWriteException;
use App\Application\User\Security\AdminPanelAccessCheckerInterface;
use App\Application\User\Security\CurrentActorProviderInterface;
use App\Application\WebApp\Endpoint\DTO\ResolveEndpointResultInput;
use App\Application\WebApp\Endpoint\Handler\EndpointHandlerInterface;
use App\Domain\WebApp\Endpoint\Entity\EndpointResult;

/**
 * Запись ENV-параметров в .env.local (admin AJAX: POST /{admin_dir}/ajax/config/env).
 */
final class WriteEnvConfigEndpointHandler implements EndpointHandlerInterface
{
    public function __construct(
        private EnvFileWriterInterface $envFileWriter,
        private CurrentActorProviderInterface $currentActorProvider,
        private AdminPanelAccessCheckerInterface $adminPanelAccessChecker,
    ) {}

    public function handle(ResolveEndpointResultInput $input): EndpointResult
    {
        if (!$this->adminPanelAccessChecker->hasAccess($this->currentActorProvider->getCurrentActor()->getGroupIds())) {
            return EndpointResult::failure(
                'endpoint.error.access_denied',
                403,
                errorCode: 'access_denied',
            );
        }

        $valuesResult = $this->resolveValues($input->getBodyParams());
        if ($valuesResult instanceof EndpointResult) {
            return $valuesResult;
        }

        if ($valuesResult === []) {
            return EndpointResult::failure(
                'api.config.env.error.empty_payload',
                400,
                errorCode: 'empty_payload',
            );
        }

        try {
            $this->envFileWriter->write($valuesResult);
        } catch (EnvFileWriteException $exception) {
            return EndpointResult::failure(
                $exception->getMessageKey(),
                400,
                messageParams: $exception->getMessageParams(),
                errorCode: 'env_file_write_failed',
            );
        }

        return EndpointResult::success(
            data: ['written' => array_keys($valuesResult)],
            messageKey: 'api.config.env.success',
            messageParams: ['%count%' => count($valuesResult)],
        );
    }

    /**
     * @param array<string, mixed> $bodyParams
     *
     * @return array<string, string>|EndpointResult
     */
    private function resolveValues(array $bodyParams): array|EndpointResult
    {
        if (isset($bodyParams['values']) && is_array($bodyParams['values'])) {
            return $this->normalizeValuesMap($bodyParams['values']);
        }

        if (array_key_exists('name', $bodyParams) && array_key_exists('value', $bodyParams)) {
            if (!is_string($bodyParams['name']) || $bodyParams['name'] === '') {
                return EndpointResult::failure(
                    'api.config.env.error.invalid_name',
                    400,
                    errorCode: 'invalid_name',
                );
            }

            if (!is_scalar($bodyParams['value']) && $bodyParams['value'] !== null) {
                return EndpointResult::failure(
                    'api.config.env.error.invalid_value',
                    400,
                    messageParams: ['%name%' => $bodyParams['name']],
                    errorCode: 'invalid_value',
                );
            }

            return [$bodyParams['name'] => (string) ($bodyParams['value'] ?? '')];
        }

        return EndpointResult::failure(
            'api.config.env.error.invalid_payload',
            400,
            errorCode: 'invalid_payload',
        );
    }

    /**
     * @param array<mixed, mixed> $values
     *
     * @return array<string, string>|EndpointResult
     */
    private function normalizeValuesMap(array $values): array|EndpointResult
    {
        if ($values === []) {
            return [];
        }

        $normalized = [];

        foreach ($values as $name => $value) {
            if (!is_string($name) || $name === '') {
                return EndpointResult::failure(
                    'api.config.env.error.invalid_name',
                    400,
                    errorCode: 'invalid_name',
                );
            }

            if (!is_scalar($value) && $value !== null) {
                return EndpointResult::failure(
                    'api.config.env.error.invalid_value',
                    400,
                    messageParams: ['%name%' => $name],
                    errorCode: 'invalid_value',
                );
            }

            $normalized[$name] = (string) ($value ?? '');
        }

        return $normalized;
    }
}

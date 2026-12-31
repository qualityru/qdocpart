<?php

namespace App\Infrastructure\User\Console;

use App\Application\User\UserProfile\UserProfileSchemaProviderInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

final class InvalidateUserProfileSchemaCommand extends Command
{
    public function __construct(
        private UserProfileSchemaProviderInterface $schemaProvider,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('app:user-profile-schema:invalidate')
            ->setDescription('Сбросить закешированную схему профиля пользователя (reg_variants, reg_fields).');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $this->schemaProvider->invalidate();

        $io->success('Схема профиля сброшена.');

        return Command::SUCCESS;
    }
}

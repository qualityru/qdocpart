<?php

namespace App\Infrastructure\User\Console;

use App\Application\User\UserGroup\UserGroupRegistryInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

final class InvalidateUserGroupRegistryCommand extends Command
{
    public function __construct(
        private UserGroupRegistryInterface $userGroupRegistry
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('app:user-group-registry:invalidate')
            ->setDescription('Сбросить закешированный реестр групп пользователей.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $this->userGroupRegistry->invalidate();

        $io->success('Реестр групп сброшен.');

        return Command::SUCCESS;
    }
}

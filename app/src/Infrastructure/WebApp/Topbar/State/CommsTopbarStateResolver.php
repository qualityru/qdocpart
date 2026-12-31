<?php

namespace App\Infrastructure\WebApp\Topbar\State;

use App\Application\User\Security\CurrentActor;
use App\Application\WebApp\Topbar\State\TopbarItemStateResolverInterface;
use App\Domain\WebApp\Topbar\DTO\TopbarItemRuntimeState;
use App\Domain\WebApp\Topbar\Entity\TopbarItem;
use App\Domain\WebApp\Topbar\Enum\TopbarStateSource;
use App\Domain\WebApp\Topbar\Enum\TopbarWarningSign;
use App\Application\Config\MailNotificationSmtpStatusInterface;
use App\Infrastructure\WebApp\Topbar\Query\CommsDebugQuery;

final class CommsTopbarStateResolver implements TopbarItemStateResolverInterface
{
    public function __construct(
        private MailNotificationSmtpStatusInterface $mailNotificationSmtpStatus,
        private CommsDebugQuery $commsDebugQuery,
    ) {}

    public function supports(TopbarItem $item): bool
    {
        return $item->getStateSource() === TopbarStateSource::Comms;
    }

    public function resolve(TopbarItem $item, CurrentActor $actor): TopbarItemRuntimeState
    {
        if ($item->getCode() === 'comms_sms') {
            return $this->resolveSms();
        }

        return $this->resolveEmail();
    }

    private function resolveEmail(): TopbarItemRuntimeState
    {
        if (!$this->mailNotificationSmtpStatus->isConfigured()) {
            return new TopbarItemRuntimeState(
                textKey: 'topbar.comms.email.state.broken',
                background: '#f00',
                warningSign: TopbarWarningSign::Attention,
            );
        }

        $debug = $this->commsDebugQuery->findByName('email');
        if ($debug === null) {
            return new TopbarItemRuntimeState(
                textKey: 'topbar.comms.email.state.unchecked',
                background: '#ffde00',
                warningSign: TopbarWarningSign::Attention,
            );
        }

        if ($debug['status'] !== 1) {
            return new TopbarItemRuntimeState(
                textKey: 'topbar.comms.email.state.broken',
                background: '#f00',
                warningSign: TopbarWarningSign::Attention,
            );
        }

        if (time() - $debug['time'] >= 86400) {
            return new TopbarItemRuntimeState(
                textKey: 'topbar.comms.email.state.stale',
                background: '#f5f5f5',
                warningSign: TopbarWarningSign::Info,
            );
        }

        return new TopbarItemRuntimeState(textKey: 'topbar.comms.email.state.ok');
    }

    private function resolveSms(): TopbarItemRuntimeState
    {
        if (!$this->commsDebugQuery->hasActiveSmsProvider()) {
            return new TopbarItemRuntimeState(visible: false);
        }

        $debug = $this->commsDebugQuery->findByName('sms');
        if ($debug === null) {
            return new TopbarItemRuntimeState(
                textKey: 'topbar.comms.sms.state.unchecked',
                background: '#ffde00',
                warningSign: TopbarWarningSign::Attention,
            );
        }

        if ($debug['status'] !== 1) {
            return new TopbarItemRuntimeState(
                textKey: 'topbar.comms.sms.state.broken',
                background: '#f00',
                warningSign: TopbarWarningSign::Attention,
            );
        }

        if (time() - $debug['time'] >= 86400) {
            return new TopbarItemRuntimeState(
                textKey: 'topbar.comms.sms.state.stale',
                background: '#f5f5f5',
                warningSign: TopbarWarningSign::Info,
            );
        }

        return new TopbarItemRuntimeState(textKey: 'topbar.comms.sms.state.ok');
    }
}

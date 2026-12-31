<?php

namespace App\Infrastructure\User\Http;


use App\Infrastructure\User\Security\UserSecurityAdapter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;


class RequestSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private Security $security,
        private EntityManagerInterface $em
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => 'onKernelResponse',
        ];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        //Исключаем подзапросы (twig, ajax и т.д.)
        if (!$event->isMainRequest()) {
            return;
        }

        $user = $this->security->getUser();

        if (!$user instanceof UserSecurityAdapter) {
            return;
        }

        $domainUser = $user->getDomainUser();

        $now = time();

        //Обновляем раз в 5 минут, не чаще
        if ( $now - $domainUser->getTimeLastVisit() > 300) {
            $domainUser->setTimeLastVisit( $now );
            $this->em->flush($domainUser);
        }
    }
}


?>
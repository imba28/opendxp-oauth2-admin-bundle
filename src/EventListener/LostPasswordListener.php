<?php

declare(strict_types=1);

namespace Imba28\OpenDxpOAuth2AdminBundle\EventListener;

use Imba28\OpenDxpOAuth2AdminBundle\User\UserSynchronizer;
use OpenDxp\Bundle\AdminBundle\Event\AdminEvents;
use OpenDxp\Bundle\AdminBundle\Event\Login\LostPasswordEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: AdminEvents::LOGIN_LOSTPASSWORD)]
final readonly class LostPasswordListener
{
    public function __invoke(LostPasswordEvent $event): void
    {
        if (str_starts_with((string) $event->getUser()->getProvider(), UserSynchronizer::PROVIDER_PREFIX)) {
            $event->setSendMail(false);
        }
    }
}

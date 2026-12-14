<?php

namespace Imba28\OpenDxpOAuth2AdminBundle\EventListener;

use OpenDxp\Bundle\AdminBundle\Event\AdminEvents;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\EventDispatcher\GenericEvent;

#[AsEventListener(event: AdminEvents::LOGIN_BEFORE_RENDER)]
final readonly class LoginPageListener
{
    public function __construct(private array $clients)
    {
    }

    public function __invoke(GenericEvent $event): void
    {
        if ([] === $this->clients) {
            return;
        }

        $parameters = $event->getArgument('parameters');
        $parameters['oauth2AdminClients'] = array_map(static fn (array $client) => $client['label'], $this->clients);
        $parameters['includeTemplates']['OpenDxpOAuth2AdminBundle'] = '@OpenDxpOAuth2Admin/login_buttons.html.twig';
        $event->setArgument('parameters', $parameters);
    }
}

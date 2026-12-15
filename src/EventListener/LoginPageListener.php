<?php

declare(strict_types=1);

namespace Imba28\OpenDxpOAuth2AdminBundle\EventListener;

use Imba28\OpenDxpOAuth2AdminBundle\DependencyInjection\Configuration;
use OpenDxp\Bundle\AdminBundle\Event\AdminEvents;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\EventDispatcher\GenericEvent;

/**
 * @phpstan-import-type ClientConfig from Configuration
 */
#[AsEventListener(event: AdminEvents::LOGIN_BEFORE_RENDER)]
final readonly class LoginPageListener
{
    /**
     * @param array<string, ClientConfig> $clients
     */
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

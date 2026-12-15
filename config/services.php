<?php

declare(strict_types=1);

use Imba28\OpenDxpOAuth2AdminBundle\Controller\OAuth2Controller;
use Imba28\OpenDxpOAuth2AdminBundle\EventListener\LoginPageListener;
use Imba28\OpenDxpOAuth2AdminBundle\EventListener\LostPasswordListener;
use Imba28\OpenDxpOAuth2AdminBundle\Security\OAuth2AdminAuthenticator;
use Imba28\OpenDxpOAuth2AdminBundle\User\UserRepository;
use Imba28\OpenDxpOAuth2AdminBundle\User\UserSynchronizer;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure()
            ->bind('array $clients', '%opendxp_oauth2_admin.clients%');

    $services->set(UserRepository::class);
    $services->set(UserSynchronizer::class);

    $services->set(OAuth2AdminAuthenticator::class)
        ->call('setLogger', [service('logger')])
        ->tag('monolog.logger', ['channel' => 'security']);

    $services->set(OAuth2Controller::class)
        ->public()
        ->tag('controller.service_arguments');

    $services->set(LoginPageListener::class);
    $services->set(LostPasswordListener::class);
};

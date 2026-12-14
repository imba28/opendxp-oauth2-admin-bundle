<?php

use Imba28\OpenDxpOAuth2AdminBundle\User\UserRepository;
use Imba28\OpenDxpOAuth2AdminBundle\User\UserSynchronizer;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure()
            ->bind('array $clients', '%opendxp_oauth2_admin.clients%');

    $services->set(UserRepository::class);
    $services->set(UserSynchronizer::class);
};

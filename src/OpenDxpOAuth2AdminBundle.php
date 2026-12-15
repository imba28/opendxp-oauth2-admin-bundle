<?php

declare(strict_types=1);

namespace Imba28\OpenDxpOAuth2AdminBundle;

use Imba28\OpenDxpOAuth2AdminBundle\DependencyInjection\OpenDxpOAuth2AdminExtension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class OpenDxpOAuth2AdminBundle extends Bundle
{
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    public function getContainerExtension(): ExtensionInterface
    {
        return new OpenDxpOAuth2AdminExtension();
    }
}

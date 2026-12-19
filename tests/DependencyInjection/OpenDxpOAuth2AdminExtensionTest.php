<?php

namespace Imba28\OpenDxpOAuth2AdminBundle\Tests\DependencyInjection;

use Imba28\OpenDxpOAuth2AdminBundle\DependencyInjection\OpenDxpOAuth2AdminExtension;
use Imba28\OpenDxpOAuth2AdminBundle\Security\OAuth2AdminAuthenticator;
use Imba28\OpenDxpOAuth2AdminBundle\Security\OAuth2AdminToken;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class OpenDxpOAuth2AdminExtensionTest extends TestCase
{
    public function testPrependAllowsTheTokenInTheAdminSession(): void
    {
        $container = $this->prepend();

        $allowed = array_merge(...array_map(
            static fn (array $config): array => $config['serialization']['authentication']['allowed_classes'] ?? [],
            $container->getExtensionConfig('opendxp'),
        ));

        self::assertTrue($allowed[OAuth2AdminToken::class] ?? false);
    }

    public function testPrependAddsTheAuthenticatorToTheAdminFirewall(): void
    {
        $settings = $this->prepend()->getParameter('opendxp_admin_bundle.firewall_settings');

        self::assertSame(['Other', OAuth2AdminAuthenticator::class], $settings['custom_authenticators']);
    }

    private function prepend(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('opendxp_admin_bundle.firewall_settings', ['custom_authenticators' => ['Other']]);

        (new OpenDxpOAuth2AdminExtension())->prepend($container);

        return $container;
    }
}

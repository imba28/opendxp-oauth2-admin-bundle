<?php

declare(strict_types=1);

namespace Imba28\OpenDxpOAuth2AdminBundle\DependencyInjection;

use Imba28\OpenDxpOAuth2AdminBundle\Security\OAuth2AdminAuthenticator;
use Imba28\OpenDxpOAuth2AdminBundle\Security\OAuth2AdminToken;
use OpenDxp\Bundle\CoreBundle\DependencyInjection\ConfigurationHelper;
use OpenDxp\Tool\SerializationScope;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

final class OpenDxpOAuth2AdminExtension extends Extension implements PrependExtensionInterface
{
    private const string FIREWALL_SETTINGS = 'opendxp_admin_bundle.firewall_settings';

    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration(new Configuration(), $configs);
        $container->setParameter('opendxp_oauth2_admin.clients', $config['clients']);

        (new PhpFileLoader($container, new FileLocator(\dirname(__DIR__, 2).'/config')))->load('services.php');
    }

    /**
     * Adds the authenticator to the admin firewall, which the security config reads from a parameter.
     */
    public function prepend(ContainerBuilder $container): void
    {
        // allows editmode/preview to read our custom token
        $container->prependExtensionConfig('opendxp', [
            'serialization' => [
                SerializationScope::Authentication->value => [
                    'allowed_classes' => [OAuth2AdminToken::class => true],
                ],
            ],
        ]);

        if ($container->hasParameter(self::FIREWALL_SETTINGS)) {
            $settings = $container->getParameter(self::FIREWALL_SETTINGS);
        } else {
            $settings = ConfigurationHelper::getConfigNodeFromSymfonyTree($container, 'opendxp_admin')['security_firewall'];
        }

        $authenticators = $settings['custom_authenticators'] ?? [];
        if (!\in_array(OAuth2AdminAuthenticator::class, $authenticators, true)) {
            $authenticators[] = OAuth2AdminAuthenticator::class;
        }
        $settings['custom_authenticators'] = $authenticators;

        $container->setParameter(self::FIREWALL_SETTINGS, $settings);
    }

    public function getAlias(): string
    {
        return 'opendxp_oauth2_admin';
    }
}

<?php

namespace Imba28\OpenDxpOAuth2AdminBundle\Tests\DependencyInjection;

use Imba28\OpenDxpOAuth2AdminBundle\DependencyInjection\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

class ConfigurationTest extends TestCase
{
    public function testDefaults(): void
    {
        $config = $this->process(['label' => 'Log in']);

        self::assertSame('preferred_username', $config['claims']['username']);
        self::assertSame('groups', $config['claims']['groups']);
        self::assertFalse($config['create_users']);
        self::assertSame('none', $config['link_existing_users']);
        self::assertFalse($config['pkce']);
        self::assertSame('sub', $config['claims']['id']);
        self::assertNull($config['folder']);
    }

    public function testUsersAreCreatedByDefaultWithGroups(): void
    {
        $config = $this->process(['label' => 'Log in', 'roles' => ['Editor' => ['editors']]]);

        self::assertTrue($config['create_users']);
        self::assertSame(['Editor' => ['editors']], $config['roles']);
        self::assertTrue($this->process(['label' => 'Log in', 'admin_groups' => ['admins']])['create_users']);
    }

    public function testCreateUsersCanBeDisabledWithGroups(): void
    {
        $config = $this->process(['label' => 'Log in', 'create_users' => false, 'admin_groups' => ['admins']]);

        self::assertFalse($config['create_users']);
    }

    public function testCreateUsersRequiresGroups(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('"create_users" requires "admin_groups" or "roles"');

        $this->process(['label' => 'Log in', 'create_users' => true]);
    }

    private function process(array $client): array
    {
        return (new Processor())->processConfiguration(new Configuration(), [['clients' => ['test' => $client]]])['clients']['test'];
    }
}

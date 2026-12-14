<?php

namespace Imba28\OpenDxpOAuth2AdminBundle\Tests\User;

use Imba28\OpenDxpOAuth2AdminBundle\User\GroupMapping;
use PHPUnit\Framework\TestCase;

class GroupMappingTest extends TestCase
{
    public function testWithoutGroupsEveryoneMayLogInAndPermissionsAreNotManaged(): void
    {
        $mapping = new GroupMapping([], []);

        self::assertFalse($mapping->managesPermissions());
        self::assertTrue($mapping->isAllowed([]));
        self::assertTrue($mapping->isAllowed(['anything']));
    }

    public function testOnlyMembersOfConfiguredGroupsMayLogIn(): void
    {
        $mapping = new GroupMapping(['admins'], ['Editor' => ['editors', 'authors']]);

        self::assertTrue($mapping->managesPermissions());
        self::assertTrue($mapping->isAllowed(['admins']));
        self::assertTrue($mapping->isAllowed(['authors']));
        self::assertFalse($mapping->isAllowed(['guests']));
        self::assertFalse($mapping->isAllowed([]));
    }

    public function testAdminAndRoles(): void
    {
        $mapping = new GroupMapping(['admins'], ['Editor' => ['editors'], 'Translator' => ['translators'], 'Viewer' => ['editors', 'viewers']]);

        self::assertTrue($mapping->isAdmin(['admins', 'editors']));
        self::assertFalse($mapping->isAdmin(['editors']));
        self::assertSame(['Editor', 'Viewer'], $mapping->roleNames(['editors']));
        self::assertSame([], $mapping->roleNames(['admins']));
    }

    public function testFromConfig(): void
    {
        $mapping = GroupMapping::fromConfig(['admin_groups' => ['admins'], 'roles' => ['Editor' => ['editors']]]);

        self::assertTrue($mapping->isAdmin(['admins']));
        self::assertSame(['Editor'], $mapping->roleNames(['editors']));
    }
}

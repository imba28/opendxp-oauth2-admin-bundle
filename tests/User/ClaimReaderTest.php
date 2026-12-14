<?php

namespace Imba28\OpenDxpOAuth2AdminBundle\Tests\User;

use Imba28\OpenDxpOAuth2AdminBundle\User\ClaimReader;
use PHPUnit\Framework\TestCase;

class ClaimReaderTest extends TestCase
{
    public function testString(): void
    {
        $claims = new ClaimReader(['email' => ' jane@example.com ', 'id' => 42, 'empty' => '', 'list' => ['a']]);

        self::assertSame('jane@example.com', $claims->string('email'));
        self::assertSame('42', $claims->string('id'));
        self::assertNull($claims->string('empty'));
        self::assertNull($claims->string('list'));
        self::assertNull($claims->string('missing'));
        self::assertNull($claims->string(null));
    }

    public function testNestedValues(): void
    {
        $claims = new ClaimReader(['user' => ['profile' => ['email' => 'jane@example.com']], 'a.b' => 'flat']);

        self::assertSame('jane@example.com', $claims->string('user.profile.email'));
        self::assertSame('flat', $claims->string('a.b'));
        self::assertNull($claims->string('user.missing.email'));
    }

    public function testList(): void
    {
        $claims = new ClaimReader(['groups' => ['admins', '', 7, ['nested']], 'single' => 'editors']);

        self::assertSame(['admins', '7'], $claims->list('groups'));
        self::assertSame(['editors'], $claims->list('single'));
        self::assertSame([], $claims->list('missing'));
        self::assertSame([], $claims->list(''));
    }
}

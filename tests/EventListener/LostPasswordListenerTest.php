<?php

namespace Imba28\OpenDxpOAuth2AdminBundle\Tests\EventListener;

use Imba28\OpenDxpOAuth2AdminBundle\EventListener\LostPasswordListener;
use OpenDxp\Bundle\AdminBundle\Event\Login\LostPasswordEvent;
use OpenDxp\Model\User;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class LostPasswordListenerTest extends TestCase
{
    #[TestWith(['oauth2:idp:123', false])]
    #[TestWith(['other:123', true])]
    #[TestWith([null, true])]
    public function testOnlyUsersOfAProviderGetNoMail(?string $provider, bool $sendMail): void
    {
        $user = new User();
        $user->setProvider($provider);
        $event = new LostPasswordEvent($user, 'https://cms.example.com/admin/login/login?token=abc');

        (new LostPasswordListener())($event);

        self::assertSame($sendMail, $event->getSendMail());
    }
}

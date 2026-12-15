<?php

namespace Imba28\OpenDxpOAuth2AdminBundle\Tests\User;

use Imba28\OpenDxpOAuth2AdminBundle\DependencyInjection\Configuration;
use Imba28\OpenDxpOAuth2AdminBundle\User\UserRepository;
use Imba28\OpenDxpOAuth2AdminBundle\User\UserSynchronizer;
use OpenDxp\Model\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

class UserSynchronizerTest extends TestCase
{
    private FakeUserRepository $users;

    protected function setUp(): void
    {
        $this->users = new FakeUserRepository();
    }

    public function testLinkedUserIsFoundByTheProviderIdNotByTheUsername(): void
    {
        $anna = $this->users->add($this->user(5, 'anna', 'oauth2:idp:123'));
        $this->users->add($this->user(1, 'admin'));

        $user = $this->synchronizer()->synchronize('idp', ['sub' => '123', 'preferred_username' => 'admin', 'email' => 'anna@example.com', 'groups' => ['admins']]);

        self::assertSame($anna, $user);
        self::assertSame('anna', $user->getName());
        self::assertSame('anna@example.com', $user->getEmail());
        self::assertSame([$anna], $this->users->saved);
    }

    public function testExistingUserWithTheSameUsernameIsNotTakenOver(): void
    {
        $this->users->add($this->user(1, 'admin'));

        $this->expectExceptionMessage('exists but is not linked');

        $this->synchronizer(['create_users' => true])->synchronize('idp', ['sub' => '999', 'preferred_username' => 'admin', 'groups' => ['admins']]);
    }

    public function testExistingUserIsLinkedByUsernameIfEnabled(): void
    {
        $sg = $this->users->add($this->user(3, 'sg'));

        $user = $this->synchronizer(['link_existing_users' => 'username'])->synchronize('idp', ['sub' => '42', 'preferred_username' => 'sg', 'groups' => ['admins']]);

        self::assertSame($sg, $user);
        self::assertSame('oauth2:idp:42', $user->getProvider());
    }

    public function testExistingUserIsLinkedByEmailIfEnabled(): void
    {
        $sg = $this->users->add($this->user(3, 'sg', null, 'sg@example.com'));

        $user = $this->synchronizer(['link_existing_users' => 'email'])->synchronize('idp', ['sub' => '42', 'preferred_username' => 'sylvia', 'email' => 'sg@example.com', 'groups' => ['admins']]);

        self::assertSame($sg, $user);
        self::assertSame('oauth2:idp:42', $user->getProvider());
    }

    public function testUserLinkedToAnotherAccountIsNotLinkedAgain(): void
    {
        $this->users->add($this->user(3, 'sg', 'oauth2:idp:1'));

        $this->expectExceptionMessage('is already linked to oauth2:idp:1');

        $this->synchronizer(['link_existing_users' => 'username'])->synchronize('idp', ['sub' => '2', 'preferred_username' => 'sg', 'groups' => ['admins']]);
    }

    public function testSystemUserIsNeverLinked(): void
    {
        $this->users->add($this->user(0, 'system'));

        $this->expectExceptionMessage('system user');

        $this->synchronizer(['link_existing_users' => 'username'])->synchronize('idp', ['sub' => '1', 'preferred_username' => 'system', 'groups' => ['admins']]);
    }

    public function testInactiveUserMayNotLogIn(): void
    {
        $user = $this->users->add($this->user(5, 'anna', 'oauth2:idp:123'));
        $user->setActive(false);

        $this->expectExceptionMessage('is not active');

        $this->synchronizer()->synchronize('idp', ['sub' => '123', 'groups' => ['admins']]);
    }

    public function testNewUserIsCreatedLinkedAndInTheFolder(): void
    {
        $user = $this->synchronizer(['create_users' => true, 'folder' => 'SSO', 'language' => 'de'])
            ->synchronize('idp', ['sub' => '7', 'preferred_username' => 'erika', 'given_name' => 'Erika', 'groups' => ['editors']]);

        self::assertSame('erika', $user->getName());
        self::assertSame('oauth2:idp:7', $user->getProvider());
        self::assertSame(77, $user->getParentId());
        self::assertSame('de', $user->getLanguage());
        self::assertSame('Erika', $user->getFirstname());
        self::assertFalse($user->isAdmin());
        self::assertSame([12], $user->getRoles());
        self::assertTrue($user->isActive());
        self::assertNotEmpty($user->getPassword());
    }

    public function testUnknownUserIsRejectedWithoutCreateUsers(): void
    {
        $this->expectExceptionMessage('does not exist');

        $this->synchronizer(['create_users' => false])->synchronize('idp', ['sub' => '7', 'preferred_username' => 'erika', 'groups' => ['admins']]);
    }

    public function testUserOutsideTheGroupsIsRejectedBeforeAnythingChanges(): void
    {
        $anna = $this->users->add($this->user(5, 'anna', 'oauth2:idp:123'));
        $anna->setAdmin(true);

        try {
            $this->synchronizer()->synchronize('idp', ['sub' => '123', 'groups' => ['guests']]);
            self::fail('The login must be rejected');
        } catch (AuthenticationException) {
        }

        self::assertTrue($anna->isAdmin());
        self::assertSame([], $this->users->saved);
    }

    public function testPermissionsFollowTheGroups(): void
    {
        $anna = $this->users->add($this->user(5, 'anna', 'oauth2:idp:123'));
        $anna->setAdmin(true);

        $this->synchronizer()->synchronize('idp', ['sub' => '123', 'groups' => ['editors']]);

        self::assertFalse($anna->isAdmin());
        self::assertSame([12], $anna->getRoles());
    }

    #[DataProvider('invalidClaims')]
    public function testInvalidClaimsAreRejected(array $claims, string $message): void
    {
        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage($message);

        $this->synchronizer(['create_users' => true])->synchronize('idp', $claims + ['groups' => ['admins']]);
    }

    public static function invalidClaims(): iterable
    {
        yield 'missing id' => [['preferred_username' => 'erika'], 'id of the user is missing'];
        yield 'too long id' => [['sub' => str_repeat('x', 250), 'preferred_username' => 'erika'], 'too long'];
        yield 'missing username' => [['sub' => '7'], 'username is missing'];
        yield 'invalid username' => [['sub' => '7', 'preferred_username' => 'Jürgen Müller'], 'characters OpenDXP does not allow'];
    }

    public function testSaveErrorsBecomeAuthenticationErrors(): void
    {
        $this->users->add($this->user(5, 'anna', 'oauth2:idp:123'));
        $this->users->failOnSave = true;

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('Could not save the user');

        $this->synchronizer()->synchronize('idp', ['sub' => '123', 'groups' => ['admins']]);
    }

    public function testConfigWithANumericFolderAndADisabledClaim(): void
    {
        $user = $this->synchronizer(['folder' => 2024, 'claims' => ['email' => false]])
            ->synchronize('idp', ['sub' => '7', 'preferred_username' => 'erika', 'email' => 'erika@example.com', 'groups' => ['admins']]);

        self::assertSame(77, $user->getParentId());
        self::assertNull($user->getEmail());
    }

    private function synchronizer(array $client = []): UserSynchronizer
    {
        $clients = (new Processor())->processConfiguration(new Configuration(), [['clients' => ['idp' => $client + [
            'label' => 'Log in',
            'admin_groups' => ['admins'],
            'roles' => ['Editor' => ['editors']],
        ]]]])['clients'];

        return new UserSynchronizer($clients, $this->users, new NullLogger());
    }

    private function user(int $id, string $name, ?string $provider = null, ?string $email = null): User
    {
        $user = new User();
        $user->setId($id);
        $user->setName($name);
        $user->setProvider($provider);
        $user->setEmail($email);
        $user->setActive(true);

        return $user;
    }
}

class FakeUserRepository extends UserRepository
{
    /** @var User[] */
    public array $users = [];

    /** @var User[] */
    public array $saved = [];

    public bool $failOnSave = false;

    public function __construct()
    {
    }

    public function add(User $user): User
    {
        $this->users[] = $user;

        return $user;
    }

    public function findByProvider(string $provider): ?User
    {
        return $this->find(static fn (User $user) => $user->getProvider() === $provider);
    }

    public function findByName(string $name): ?User
    {
        return $this->find(static fn (User $user) => $user->getName() === $name);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->find(static fn (User $user) => $user->getEmail() === $email);
    }

    public function findRoleId(string $name): ?int
    {
        return 'Editor' === $name ? 12 : null;
    }

    public function findOrCreateFolder(string $name): int
    {
        return 77;
    }

    public function save(User $user): void
    {
        if ($this->failOnSave) {
            throw new \RuntimeException('database is gone');
        }
        $this->saved[] = $user;
    }

    private function find(callable $filter): ?User
    {
        return array_values(array_filter($this->users, $filter))[0] ?? null;
    }
}

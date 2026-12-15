<?php

namespace Imba28\OpenDxpOAuth2AdminBundle\User;

use Imba28\OpenDxpOAuth2AdminBundle\DependencyInjection\Configuration;
use OpenDxp\Model\User;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

/**
 * A user is linked to the immutable id of the provider (claim "sub" by default), stored as
 * "oauth2:<client>:<id>" in the provider field of the user. The username or email of the provider are
 * only used to create a user or, if enabled, to link an existing one on the first login: they can
 * change and must not decide which user is logged in.
 *
 * @phpstan-import-type ClientConfig from Configuration
 */
final readonly class UserSynchronizer
{
    public const string PROVIDER_PREFIX = 'oauth2:';

    private const string NAME_PATTERN = '/^[a-zA-Z0-9\-\.~_@]+$/';

    /**
     * @param array<string, ClientConfig> $clients
     */
    public function __construct(
        private array $clients,
        private UserRepository $users,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param array<array-key, mixed> $data resource owner data of the provider
     *
     * @throws AuthenticationException if the user may not log in
     */
    public function synchronize(string $client, array $data): User
    {
        $config = $this->clients[$client] ?? throw new AuthenticationException(\sprintf('Unknown client "%s"', $client));
        $claims = new ClaimReader($data);

        $id = $claims->string($config['claims']['id']);
        if (null === $id) {
            throw new AuthenticationException(\sprintf('Claim "%s" with the id of the user is missing', $config['claims']['id']));
        }
        $provider = self::PROVIDER_PREFIX.$client.':'.$id;
        if (\strlen($provider) > 255) {
            throw new AuthenticationException(\sprintf('The id of the user is too long (claim "%s")', $config['claims']['id']));
        }

        $username = $claims->string($config['claims']['username']);
        $email = $claims->string($config['claims']['email']);
        $groups = $claims->list($config['claims']['groups']);
        $mapping = GroupMapping::fromConfig($config);

        if (!$mapping->isAllowed($groups)) {
            throw new AuthenticationException(\sprintf('User "%s" (%s) is in none of the configured groups', $username, $provider));
        }

        try {
            $user = $this->users->findByProvider($provider) ?? $this->linkOrCreate($config, $provider, $username, $email);

            if (null !== $user->getId() && (0 === $user->getId() || !$user->isActive())) {
                throw new AuthenticationException(\sprintf('User "%s" is not active', $user->getName()));
            }

            if (null !== $email) {
                $user->setEmail($email);
            }
            if (null !== $firstname = $claims->string($config['claims']['firstname'])) {
                $user->setFirstname($firstname);
            }
            if (null !== $lastname = $claims->string($config['claims']['lastname'])) {
                $user->setLastname($lastname);
            }
            if ($mapping->managesPermissions()) {
                $user->setAdmin($mapping->isAdmin($groups));
                $user->setRoles($this->roleIds($mapping->roleNames($groups)));
            }

            $this->users->save($user);
        } catch (AuthenticationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new AuthenticationException(\sprintf('Could not save the user of %s: %s', $provider, $e->getMessage()), 0, $e);
        }

        return $user;
    }

    /**
     * @param ClientConfig $config
     */
    private function linkOrCreate(array $config, string $provider, ?string $username, ?string $email): User
    {
        if (null === $username) {
            throw new AuthenticationException(\sprintf('Claim "%s" with the username is missing', $config['claims']['username']));
        }
        if (!preg_match(self::NAME_PATTERN, $username)) {
            throw new AuthenticationException(\sprintf('Username "%s" contains characters OpenDXP does not allow (a-z A-Z 0-9 -.~_@)', $username));
        }

        $existing = $this->users->findByName($username);
        if ('email' === $config['link_existing_users'] && null === $existing && null !== $email) {
            $existing = $this->users->findByEmail($email);
        }

        if (null !== $existing) {
            if ('none' === $config['link_existing_users']) {
                throw new AuthenticationException(\sprintf('User "%s" exists but is not linked to %s, linking existing users is disabled', $existing->getName(), $provider));
            }
            if (0 === $existing->getId()) {
                throw new AuthenticationException('The system user can not be linked');
            }
            if (null !== $existing->getProvider() && '' !== $existing->getProvider()) {
                throw new AuthenticationException(\sprintf('User "%s" is already linked to %s, not to %s', $existing->getName(), $existing->getProvider(), $provider));
            }

            $existing->setProvider($provider);
            $this->logger->notice('Linked the OpenDXP user {username} to {provider}', ['username' => $existing->getName(), 'provider' => $provider]);

            return $existing;
        }

        if (!$config['create_users']) {
            throw new AuthenticationException(\sprintf('User "%s" does not exist', $username));
        }

        return $this->createUser($username, $provider, $config['language'], $config['folder']);
    }

    private function createUser(string $username, string $provider, string $language, ?string $folder): User
    {
        $user = new User();
        $user->setParentId(null !== $folder ? $this->users->findOrCreateFolder($folder) : 0);
        $user->setName($username);
        $user->setProvider($provider);
        $user->setActive(true);
        $user->setLanguage($language);
        // OpenDXP only accepts users with a password, nobody knows this one
        $user->setPassword(password_hash(bin2hex(random_bytes(32)), \PASSWORD_DEFAULT));

        $this->logger->notice('Created the OpenDXP user {username} for {provider}', ['username' => $username, 'provider' => $provider]);

        return $user;
    }

    /**
     * @param string[] $names
     *
     * @return int[]
     */
    private function roleIds(array $names): array
    {
        $ids = [];
        foreach ($names as $name) {
            $id = $this->users->findRoleId($name);
            if (null !== $id) {
                $ids[] = $id;
            } else {
                $this->logger->warning('The OpenDXP role {role} does not exist', ['role' => $name]);
            }
        }

        return $ids;
    }
}

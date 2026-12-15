<?php

declare(strict_types=1);

namespace Imba28\OpenDxpOAuth2AdminBundle\User;

/**
 * Without configured groups the permissions are not managed: every user of the provider may log in
 * and keeps the permissions set in OpenDXP. With configured groups only members of at least one
 * of them may log in, the admin flag and the roles are set on every login.
 */
final readonly class GroupMapping
{
    /**
     * @param string[]                $adminGroups
     * @param array<string, string[]> $roles       OpenDXP role name => groups
     */
    public function __construct(
        private array $adminGroups,
        private array $roles,
    ) {
    }

    /**
     * @param array{admin_groups: string[], roles: array<string, string[]>, ...} $config
     */
    public static function fromConfig(array $config): self
    {
        return new self($config['admin_groups'], $config['roles']);
    }

    public function managesPermissions(): bool
    {
        return [] !== $this->adminGroups || [] !== $this->roles;
    }

    /**
     * @param string[] $groups
     */
    public function isAllowed(array $groups): bool
    {
        return !$this->managesPermissions() || $this->isAdmin($groups) || [] !== $this->roleNames($groups);
    }

    /**
     * @param string[] $groups
     */
    public function isAdmin(array $groups): bool
    {
        return [] !== array_intersect($this->adminGroups, $groups);
    }

    /**
     * @param string[] $groups
     *
     * @return string[]
     */
    public function roleNames(array $groups): array
    {
        $names = [];
        foreach ($this->roles as $role => $roleGroups) {
            if ([] !== array_intersect($roleGroups, $groups)) {
                $names[] = (string) $role;
            }
        }

        return $names;
    }
}

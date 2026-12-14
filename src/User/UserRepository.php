<?php

namespace Imba28\OpenDxpOAuth2AdminBundle\User;

use OpenDxp\Model\User;
use OpenDxp\Model\User\Folder;
use OpenDxp\Model\User\Listing;
use OpenDxp\Model\User\Role;

class UserRepository
{
    public function findByProvider(string $provider): ?User
    {
        return $this->findOneBy('provider = ?', $provider);
    }

    public function findByName(string $name): ?User
    {
        return User::getByName($name);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->findOneBy('email = ?', $email);
    }

    public function findRoleId(string $name): ?int
    {
        return Role::getByName($name)?->getId();
    }

    public function findOrCreateFolder(string $name): int
    {
        $folder = Folder::getByName($name);
        if ($folder instanceof Folder) {
            return $folder->getId();
        }

        $folder = new Folder();
        $folder->setParentId(0);
        $folder->setName($name);
        $folder->save();

        return $folder->getId();
    }

    public function save(User $user): void
    {
        $user->save();
    }

    /**
     * @throws \UnexpectedValueException if several users match
     */
    private function findOneBy(string $condition, string $value): ?User
    {
        $listing = new Listing();
        $listing->setCondition($condition, [$value]);
        $users = array_values(array_filter($listing->getUsers(), static fn ($item) => $item instanceof User));

        if (\count($users) > 1) {
            throw new \UnexpectedValueException('Several users match');
        }

        return $users[0] ?? null;
    }
}

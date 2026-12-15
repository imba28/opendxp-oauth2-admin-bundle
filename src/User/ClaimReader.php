<?php

declare(strict_types=1);

namespace Imba28\OpenDxpOAuth2AdminBundle\User;

/**
 * Reads values from the resource owner data of a provider, nested values with dots ("user.email").
 */
final readonly class ClaimReader
{
    /**
     * @param array<array-key, mixed> $data
     */
    public function __construct(private array $data)
    {
    }

    public function string(?string $claim): ?string
    {
        $value = $this->get($claim);

        if (\is_string($value) || \is_int($value)) {
            $value = trim((string) $value);

            return '' === $value ? null : $value;
        }

        return null;
    }

    /**
     * @return string[]
     */
    public function list(?string $claim): array
    {
        $value = $this->get($claim);

        if (\is_string($value)) {
            $value = [$value];
        }
        if (!\is_array($value)) {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn ($item): ?string => \is_string($item) || \is_int($item) ? (string) $item : null,
            $value,
        ), static fn (?string $item): bool => null !== $item && '' !== $item));
    }

    private function get(?string $claim): mixed
    {
        if (null === $claim || '' === $claim) {
            return null;
        }

        if (\array_key_exists($claim, $this->data)) {
            return $this->data[$claim];
        }

        $value = $this->data;
        foreach (explode('.', $claim) as $key) {
            if (!\is_array($value) || !\array_key_exists($key, $value)) {
                return null;
            }
            $value = $value[$key];
        }

        return $value;
    }
}

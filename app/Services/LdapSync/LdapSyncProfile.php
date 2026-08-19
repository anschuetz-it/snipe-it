<?php

namespace App\Services\LdapSync;

use InvalidArgumentException;

final readonly class LdapSyncProfile
{
    public function __construct(
        public string $id,
        public string $name,
        public bool $enabled,
        public string $location,
        public ?string $company,
        public string $baseDn,
        public string $filter,
    ) {}

    public static function fromArray(array $data, int $index): self
    {
        $context = sprintf('profiles[%d]', $index);

        self::rejectUnknownKeys($data, $context);

        return new self(
            id: self::requiredString($data, 'id', $context),
            name: self::requiredString($data, 'name', $context),
            enabled: self::requiredBoolean($data, 'enabled', $context),
            location: self::requiredString($data, 'location', $context),
            company: self::optionalString($data, 'company', $context, 255),
            baseDn: self::requiredString($data, 'base_dn', $context),
            filter: self::requiredString($data, 'filter', $context),
        );
    }

    private static function rejectUnknownKeys(array $data, string $context): void
    {
        $allowedKeys = [
            'id',
            'name',
            'enabled',
            'location',
            'company',
            'base_dn',
            'filter',
        ];

        $unknownKeys = array_diff(array_keys($data), $allowedKeys);

        if ($unknownKeys !== []) {
            throw new InvalidArgumentException(sprintf(
                '%s contains unsupported fields: %s.',
                $context,
                implode(', ', $unknownKeys),
            ));
        }
    }

    private static function requiredString(
        array $data,
        string $key,
        string $context,
    ): string {
        if (! array_key_exists($key, $data) || ! is_string($data[$key])) {
            throw new InvalidArgumentException(sprintf(
                '%s.%s must be a string.',
                $context,
                $key,
            ));
        }

        $value = trim($data[$key]);

        if ($value === '') {
            throw new InvalidArgumentException(sprintf(
                '%s.%s must not be empty.',
                $context,
                $key,
            ));
        }

        if (
            $key === 'id'
            && preg_match('/^[a-z0-9][a-z0-9._-]*$/', $value) !== 1
        ) {
            throw new InvalidArgumentException(sprintf(
                '%s.id may only contain lowercase letters, numbers, dots, underscores, and hyphens.',
                $context,
            ));
        }

        return $value;
    }

    private static function optionalString(
        array $data,
        string $key,
        string $context,
        int $maximumLength,
    ): ?string {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }

        if (! is_string($data[$key])) {
            throw new InvalidArgumentException(sprintf(
                '%s.%s must be a string or null.',
                $context,
                $key,
            ));
        }

        $value = trim($data[$key]);

        if ($value === '') {
            throw new InvalidArgumentException(sprintf(
                '%s.%s must not be empty.',
                $context,
                $key,
            ));
        }

        if (mb_strlen($value) > $maximumLength) {
            throw new InvalidArgumentException(sprintf(
                '%s.%s must not exceed %d characters.',
                $context,
                $key,
                $maximumLength,
            ));
        }

        return $value;
    }

    private static function requiredBoolean(
        array $data,
        string $key,
        string $context,
    ): bool {
        if (! array_key_exists($key, $data) || ! is_bool($data[$key])) {
            throw new InvalidArgumentException(sprintf(
                '%s.%s must be a boolean.',
                $context,
                $key,
            ));
        }

        return $data[$key];
    }
}

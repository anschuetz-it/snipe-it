<?php

namespace App\Services\LdapSync;

use JsonException;
use RuntimeException;

final class LdapSyncProfileLoader
{
    /**
     * @return list<LdapSyncProfile>
     */
    public function load(?string $path = null): array
    {
        $resolvedPath = trim(
            $path ?? (string) config('custom_ldap_sync.profiles_path'),
        );

        if ($resolvedPath === '') {
            throw new RuntimeException(
                'LDAP sync profile path is not configured.',
            );
        }

        if (! is_file($resolvedPath)) {
            throw new RuntimeException(sprintf(
                'LDAP sync profile file does not exist: %s',
                $resolvedPath,
            ));
        }

        if (! is_readable($resolvedPath)) {
            throw new RuntimeException(sprintf(
                'LDAP sync profile file is not readable: %s',
                $resolvedPath,
            ));
        }

        $contents = file_get_contents($resolvedPath);

        if ($contents === false) {
            throw new RuntimeException(sprintf(
                'LDAP sync profile file could not be read: %s',
                $resolvedPath,
            ));
        }

        $maximumBytes = max(
            1,
            (int) config(
                'custom_ldap_sync.maximum_file_size',
                1048576,
            ),
        );

        if (strlen($contents) > $maximumBytes) {
            throw new RuntimeException(sprintf(
                'LDAP sync profile file exceeds the configured limit of %d bytes.',
                $maximumBytes,
            ));
        }

        try {
            $document = json_decode(
                $contents,
                true,
                512,
                JSON_THROW_ON_ERROR,
            );
        } catch (JsonException $exception) {
            throw new RuntimeException(
                sprintf(
                    'LDAP sync profile file contains invalid JSON: %s',
                    $exception->getMessage(),
                ),
                previous: $exception,
            );
        }

        if (! is_array($document)) {
            throw new RuntimeException(
                'LDAP sync profile document must be a JSON object.',
            );
        }

        if (($document['version'] ?? null) !== 1) {
            throw new RuntimeException(
                'LDAP sync profile document version must be 1.',
            );
        }

        $unknownDocumentKeys = array_diff(
            array_keys($document),
            ['version', 'profiles'],
        );

        if ($unknownDocumentKeys !== []) {
            throw new RuntimeException(sprintf(
                'LDAP sync profile document contains unsupported fields: %s.',
                implode(', ', $unknownDocumentKeys),
            ));
        }

        if (
            ! isset($document['profiles'])
            || ! is_array($document['profiles'])
            || ! array_is_list($document['profiles'])
        ) {
            throw new RuntimeException(
                'LDAP sync profile document must contain a profiles array.',
            );
        }

        $profiles = [];
        $knownIds = [];

        foreach ($document['profiles'] as $index => $profileData) {
            if (! is_array($profileData)) {
                throw new RuntimeException(sprintf(
                    'profiles[%d] must be a JSON object.',
                    $index,
                ));
            }

            $profile = LdapSyncProfile::fromArray(
                $profileData,
                $index,
            );

            if (isset($knownIds[$profile->id])) {
                throw new RuntimeException(sprintf(
                    'LDAP sync profile ID is duplicated: %s',
                    $profile->id,
                ));
            }

            $knownIds[$profile->id] = true;
            $profiles[] = $profile;
        }

        return $profiles;
    }
}

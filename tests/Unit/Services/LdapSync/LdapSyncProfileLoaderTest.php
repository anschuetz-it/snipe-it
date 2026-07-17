<?php

namespace Tests\Unit\Services\LdapSync;

use App\Services\LdapSync\LdapSyncProfileLoader;
use RuntimeException;
use Tests\TestCase;

class LdapSyncProfileLoaderTest extends TestCase
{
    public function test_it_loads_valid_profiles(): void
    {
        $path = $this->writeProfileFile([
            'version' => 1,
            'profiles' => [
                [
                    'id' => 'kiel-internal',
                    'name' => 'KIEL Internal',
                    'enabled' => true,
                    'location' => 'KIEL',
                    'base_dn' => 'OU=Internal,DC=example,DC=com',
                    'filter' =>
                        '&(objectCategory=Person)(sAMAccountName=*)',
                ],
            ],
        ]);

        $profiles = (
            new LdapSyncProfileLoader()
        )->load($path);

        $this->assertCount(1, $profiles);
        $this->assertSame(
            'kiel-internal',
            $profiles[0]->id,
        );
        $this->assertTrue($profiles[0]->enabled);
    }

    public function test_it_rejects_duplicate_profile_ids(): void
    {
        $profile = [
            'id' => 'duplicate',
            'name' => 'Duplicate',
            'enabled' => false,
            'location' => 'KIEL',
            'base_dn' => 'OU=Internal,DC=example,DC=com',
            'filter' =>
                '&(objectCategory=Person)(sAMAccountName=*)',
        ];

        $path = $this->writeProfileFile([
            'version' => 1,
            'profiles' => [
                $profile,
                $profile,
            ],
        ]);

        $this->expectException(RuntimeException::class);

        $this->expectExceptionMessage(
            'LDAP sync profile ID is duplicated: duplicate',
        );

        (new LdapSyncProfileLoader())->load($path);
    }

    public function test_it_rejects_unknown_profile_fields(): void
    {
        $path = $this->writeProfileFile([
            'version' => 1,
            'profiles' => [
                [
                    'id' => 'unsafe-delete',
                    'name' => 'Unsafe delete option',
                    'enabled' => false,
                    'location' => 'KIEL',
                    'base_dn' => 'OU=Internal,DC=example,DC=com',
                    'filter' =>
                        '&(objectCategory=Person)(sAMAccountName=*)',
                    'delete' => true,
                ],
            ],
        ]);

        $this->expectExceptionMessage(
            'contains unsupported fields: delete',
        );

        (new LdapSyncProfileLoader())->load($path);
    }

    private function writeProfileFile(array $document): string
    {
        $path = tempnam(
            sys_get_temp_dir(),
            'ldap-sync-profiles-',
        );

        $this->assertNotFalse($path);

        file_put_contents(
            $path,
            json_encode(
                $document,
                JSON_THROW_ON_ERROR,
            ),
        );

        $this->beforeApplicationDestroyed(
            static fn () => @unlink($path),
        );

        return $path;
    }
}

<?php

namespace Tests\Unit\Services\LdapSync;

use App\Services\LdapSync\LdapSyncProfile;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class LdapSyncProfileCompanyTest extends TestCase
{
    public function test_company_is_optional(): void
    {
        $profile = LdapSyncProfile::fromArray($this->profileData(), 0);

        self::assertNull($profile->company);
    }

    public function test_company_is_trimmed_and_loaded(): void
    {
        $profile = LdapSyncProfile::fromArray(
            $this->profileData([
                'company' => '  Example Company GmbH  ',
            ]),
            0,
        );

        self::assertSame('Example Company GmbH', $profile->company);
    }

    public function test_empty_company_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('profiles[0].company must not be empty.');

        LdapSyncProfile::fromArray(
            $this->profileData([
                'company' => '   ',
            ]),
            0,
        );
    }

    public function test_non_string_company_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'profiles[0].company must be a string or null.',
        );

        LdapSyncProfile::fromArray(
            $this->profileData([
                'company' => 123,
            ]),
            0,
        );
    }

    public function test_company_longer_than_255_characters_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'profiles[0].company must not exceed 255 characters.',
        );

        LdapSyncProfile::fromArray(
            $this->profileData([
                'company' => str_repeat('a', 256),
            ]),
            0,
        );
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function profileData(array $overrides = []): array
    {
        return array_replace([
            'id' => 'kiel-internal',
            'name' => 'KIEL internal users',
            'enabled' => true,
            'location' => 'KIEL',
            'base_dn' => 'OU=Internal,DC=example,DC=com',
            'filter' => '&(objectCategory=Person)(sAMAccountName=*)',
        ], $overrides);
    }
}

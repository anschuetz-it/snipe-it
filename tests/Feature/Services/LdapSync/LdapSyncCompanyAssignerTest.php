<?php

namespace Tests\Feature\Services\LdapSync;

use App\Models\Company;
use App\Models\User;
use App\Services\LdapSync\LdapSyncCompanyAssigner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LdapSyncCompanyAssignerTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_configuration_keeps_existing_company(): void
    {
        $oldCompany = Company::factory()->create();
        $user = User::factory()->create([
            'company_id' => $oldCompany->id,
        ]);
        $user->companies()->sync([$oldCompany->id]);

        $result = app(LdapSyncCompanyAssigner::class)->assign(
            companyName: null,
            summary: [$this->successfulSummaryItem($user)],
        );

        self::assertFalse($result->configured);
        self::assertSame(
            [$oldCompany->id],
            $user->fresh()->companies()->pluck('companies.id')->all(),
        );
    }

    public function test_unknown_company_keeps_existing_company(): void
    {
        $oldCompany = Company::factory()->create();
        $user = User::factory()->create([
            'company_id' => $oldCompany->id,
        ]);
        $user->companies()->sync([$oldCompany->id]);

        $result = app(LdapSyncCompanyAssigner::class)->assign(
            companyName: 'Missing Company',
            summary: [$this->successfulSummaryItem($user)],
        );

        self::assertTrue($result->configured);
        self::assertFalse($result->companyFound);
        self::assertSame(
            [$oldCompany->id],
            $user->fresh()->companies()->pluck('companies.id')->all(),
        );
        self::assertSame($oldCompany->id, $user->fresh()->company_id);
    }

    public function test_existing_company_replaces_previous_assignment(): void
    {
        $oldCompany = Company::factory()->create();
        $newCompany = Company::factory()->create([
            'name' => 'Target Company',
        ]);
        $user = User::factory()->create([
            'company_id' => $oldCompany->id,
        ]);
        $user->companies()->sync([$oldCompany->id]);

        $result = app(LdapSyncCompanyAssigner::class)->assign(
            companyName: $newCompany->name,
            summary: [$this->successfulSummaryItem($user)],
        );

        self::assertSame(1, $result->assignedUsers);
        self::assertSame(
            [$newCompany->id],
            $user->fresh()->companies()->pluck('companies.id')->all(),
        );
        self::assertSame($newCompany->id, $user->fresh()->company_id);
    }

    public function test_only_successful_created_or_updated_users_are_changed(): void
    {
        $company = Company::factory()->create([
            'name' => 'Target Company',
        ]);
        $successful = User::factory()->create();
        $failed = User::factory()->create();
        $deleted = User::factory()->create();

        $result = app(LdapSyncCompanyAssigner::class)->assign(
            companyName: $company->name,
            summary: [
                $this->successfulSummaryItem($successful),
                [
                    'id' => $failed->id,
                    'status' => 'error',
                    'createorupdate' => 'updated',
                ],
                [
                    'id' => $deleted->id,
                    'status' => 'success',
                    'createorupdate' => 'deleted',
                ],
            ],
        );

        self::assertSame(1, $result->candidateUsers);
        self::assertTrue(
            $successful->fresh()->companies()->whereKey($company->id)->exists(),
        );
        self::assertFalse(
            $failed->fresh()->companies()->whereKey($company->id)->exists(),
        );
        self::assertFalse(
            $deleted->fresh()->companies()->whereKey($company->id)->exists(),
        );
    }

    public function test_duplicate_user_ids_are_processed_once(): void
    {
        $company = Company::factory()->create([
            'name' => 'Target Company',
        ]);
        $user = User::factory()->create();
        $item = $this->successfulSummaryItem($user);

        $result = app(LdapSyncCompanyAssigner::class)->assign(
            companyName: $company->name,
            summary: [$item, $item],
        );

        self::assertSame(1, $result->candidateUsers);
        self::assertSame(1, $result->assignedUsers);
    }

    public function test_correct_assignment_is_counted_as_unchanged(): void
    {
        $company = Company::factory()->create([
            'name' => 'Target Company',
        ]);
        $user = User::factory()->create([
            'company_id' => $company->id,
        ]);
        $user->companies()->sync([$company->id]);

        $result = app(LdapSyncCompanyAssigner::class)->assign(
            companyName: $company->name,
            summary: [$this->successfulSummaryItem($user)],
        );

        self::assertSame(0, $result->assignedUsers);
        self::assertSame(1, $result->unchangedUsers);
    }

    /**
     * @return array<string, mixed>
     */
    private function successfulSummaryItem(User $user): array
    {
        return [
            'id' => $user->id,
            'status' => 'success',
            'createorupdate' => 'updated',
        ];
    }
}

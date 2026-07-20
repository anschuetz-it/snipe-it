<?php

namespace App\Services\LdapSync;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

final class LdapSyncCompanyAssigner
{
    /**
     * Assigns the configured profile company to successfully synchronized users.
     *
     * @param list<array<string, mixed>> $summary
     */
    public function assign(
        ?string $companyName,
        array $summary,
    ): LdapSyncCompanyAssignmentResult {
        if ($companyName === null) {
            return LdapSyncCompanyAssignmentResult::notConfigured();
        }

        $userIds = $this->successfulUserIds($summary);
        $company = Company::query()
            ->where('name', $companyName)
            ->first();

        if ($company === null) {
            return LdapSyncCompanyAssignmentResult::companyMissing(
                companyName: $companyName,
                candidateUsers: count($userIds),
            );
        }

        $assignedUsers = 0;
        $unchangedUsers = 0;
        $errors = [];

        foreach (array_chunk($userIds, 200) as $chunk) {
            $users = User::query()
                ->with('companies')
                ->whereIn('id', $chunk)
                ->get()
                ->keyBy('id');

            foreach ($chunk as $userId) {
                $user = $users->get($userId);

                if ($user === null) {
                    $errors[] = sprintf(
                        'Synchronized user ID %d was not found while assigning company "%s".',
                        $userId,
                        $companyName,
                    );

                    continue;
                }

                $currentCompanyIds = $user->companies
                    ->pluck('id')
                    ->map(static fn ($id): int => (int) $id)
                    ->sort()
                    ->values()
                    ->all();

                $alreadyAssigned = $currentCompanyIds === [(int) $company->id]
                    && (int) $user->company_id === (int) $company->id;

                if ($alreadyAssigned) {
                    $unchangedUsers++;

                    continue;
                }

                try {
                    DB::transaction(function () use ($user, $company): void {
                        $user->syncCompaniesWithLogging([(int) $company->id]);
                        $user->forceFill([
                            'company_id' => (int) $company->id,
                        ])->saveQuietly();
                    });

                    $assignedUsers++;
                } catch (Throwable $exception) {
                    $errors[] = sprintf(
                        'Could not assign company "%s" to user ID %d: %s',
                        $companyName,
                        $user->id,
                        $exception->getMessage(),
                    );
                }
            }
        }

        return new LdapSyncCompanyAssignmentResult(
            companyName: $companyName,
            companyId: (int) $company->id,
            configured: true,
            companyFound: true,
            candidateUsers: count($userIds),
            assignedUsers: $assignedUsers,
            unchangedUsers: $unchangedUsers,
            errors: $errors,
        );
    }

    /**
     * @param list<array<string, mixed>> $summary
     *
     * @return list<int>
     */
    private function successfulUserIds(array $summary): array
    {
        $userIds = [];

        foreach ($summary as $item) {
            $action = $item['createorupdate'] ?? null;
            $status = $item['status'] ?? null;
            $id = $item['id'] ?? null;

            if ($status !== 'success') {
                continue;
            }

            if (!in_array($action, ['created', 'updated'], true)) {
                continue;
            }

            if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
                continue;
            }

            $userId = (int) $id;

            if ($userId > 0) {
                $userIds[] = $userId;
            }
        }

        $userIds = array_values(array_unique($userIds));
        sort($userIds);

        return $userIds;
    }
}

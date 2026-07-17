<?php

namespace App\Console\Commands;

use App\Models\Location;
use App\Services\LdapSync\LdapSyncProfile;
use App\Services\LdapSync\LdapSyncProfileLoader;
use App\Services\LdapSync\LdapSyncResult;
use App\Services\LdapSync\LdapSyncRunner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class LdapSyncProfiles extends Command
{
    protected $signature = 'snipeit:ldap-sync-profiles
                            {--profile=* : Run only the selected profile IDs}
                            {--include-disabled : Allow explicitly selected disabled profiles}
                            {--list : List configured profiles without synchronizing}
                            {--validate-only : Validate the external profile file without synchronizing}
                            {--fail-fast : Stop after the first failed profile}';

    protected $description =
        'Synchronize LDAP users using externally configured profiles';

    public function __construct(
        private readonly LdapSyncProfileLoader $profileLoader,
        private readonly LdapSyncRunner $runner,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $profiles = $this->profileLoader->load();
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            Log::error(
                'LDAP sync profile configuration could not be loaded.',
                [
                    'exception' => $exception,
                ],
            );

            return self::FAILURE;
        }

        if ($this->option('list')) {
            $this->renderProfileTable($profiles);

            return self::SUCCESS;
        }

        if ($this->option('validate-only')) {
            $enabledCount = count(array_filter(
                $profiles,
                static fn (
                    LdapSyncProfile $profile,
                ): bool => $profile->enabled,
            ));

            $this->info(sprintf(
                'LDAP sync profile configuration is valid: %d profiles, %d enabled.',
                count($profiles),
                $enabledCount,
            ));

            return self::SUCCESS;
        }

        $selectedProfiles = $this->selectProfiles($profiles);

        if ($selectedProfiles === null) {
            return self::INVALID;
        }

        if ($selectedProfiles === []) {
            $this->warn(
                'No enabled LDAP sync profiles were selected.',
            );

            return self::SUCCESS;
        }

        $failedProfiles = 0;

        foreach ($selectedProfiles as $profile) {
            if (
                ! Location::where(
                    'name',
                    $profile->location,
                )->exists()
            ) {
                $failedProfiles++;

                $this->error(sprintf(
                    '[%s] Snipe-IT location does not exist: %s',
                    $profile->id,
                    $profile->location,
                ));

                Log::error(
                    'LDAP sync profile references an unknown Snipe-IT location.',
                    [
                        'profile_id' => $profile->id,
                        'location' => $profile->location,
                    ],
                );

                if ($this->option('fail-fast')) {
                    break;
                }

                continue;
            }

            $this->newLine();

            $this->info(sprintf(
                '[%s] %s',
                $profile->id,
                $profile->name,
            ));

            $result = $this->runner->run($profile);

            $this->renderResult(
                $profile,
                $result,
            );

            if (! $result->successful) {
                $failedProfiles++;

                if ($this->option('fail-fast')) {
                    break;
                }
            }
        }

        if ($failedProfiles > 0) {
            $this->error(sprintf(
                'LDAP synchronization finished with %d failed profile(s).',
                $failedProfiles,
            ));

            return self::FAILURE;
        }

        $this->info(
            'LDAP synchronization finished successfully.',
        );

        return self::SUCCESS;
    }

    /**
     * @param list<LdapSyncProfile> $profiles
     *
     * @return list<LdapSyncProfile>|null
     */
    private function selectProfiles(array $profiles): ?array
    {
        $requestedIds = array_values(array_unique(array_filter(
            $this->option('profile'),
            static fn (mixed $value): bool =>
                is_string($value) && trim($value) !== '',
        )));

        if ($requestedIds === []) {
            return array_values(array_filter(
                $profiles,
                static fn (
                    LdapSyncProfile $profile,
                ): bool => $profile->enabled,
            ));
        }

        $profilesById = [];

        foreach ($profiles as $profile) {
            $profilesById[$profile->id] = $profile;
        }

        $unknownIds = array_values(array_diff(
            $requestedIds,
            array_keys($profilesById),
        ));

        if ($unknownIds !== []) {
            $this->error(sprintf(
                'Unknown LDAP sync profile IDs: %s',
                implode(', ', $unknownIds),
            ));

            return null;
        }

        $includeDisabled = (bool) $this->option(
            'include-disabled',
        );

        $selectedProfiles = [];

        foreach ($requestedIds as $profileId) {
            $profile = $profilesById[$profileId];

            if (! $profile->enabled && ! $includeDisabled) {
                $this->warn(sprintf(
                    '[%s] Profile is disabled. Use --include-disabled for an explicit manual run.',
                    $profile->id,
                ));

                continue;
            }

            $selectedProfiles[] = $profile;
        }

        return $selectedProfiles;
    }

    /**
     * @param list<LdapSyncProfile> $profiles
     */
    private function renderProfileTable(array $profiles): void
    {
        $this->table(
            [
                'ID',
                'Name',
                'Enabled',
                'Location',
            ],
            array_map(
                static fn (
                    LdapSyncProfile $profile,
                ): array => [
                    $profile->id,
                    $profile->name,
                    $profile->enabled ? 'yes' : 'no',
                    $profile->location,
                ],
                $profiles,
            ),
        );
    }

    private function renderResult(
        LdapSyncProfile $profile,
        LdapSyncResult $result,
    ): void {
        $message = sprintf(
            '[%s] processed=%d created=%d updated=%d deleted=%d skipped=%d errors=%d other=%d',
            $profile->id,
            $result->processedCount(),
            $result->counts['created'],
            $result->counts['updated'],
            $result->counts['deleted'],
            $result->counts['skipped'],
            $result->counts['errors'],
            $result->counts['other'],
        );

        $context = [
            'profile_id' => $profile->id,
            'location' => $profile->location,
            'counts' => $result->counts,
            'exit_code' => $result->exitCode,
        ];

        if ($result->successful) {
            $this->info($message);

            Log::info(
                'LDAP sync profile completed.',
                $context,
            );

            return;
        }

        $errorMessage = $result->errorMessage
            ?? 'Unknown LDAP sync error.';

        $this->error(sprintf(
            '%s: %s',
            $message,
            $errorMessage,
        ));

        Log::error(
            'LDAP sync profile failed.',
            $context + [
                'error' => $errorMessage,
            ],
        );
    }
}

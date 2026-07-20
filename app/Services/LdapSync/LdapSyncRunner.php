<?php

namespace App\Services\LdapSync;

use App\Models\Setting;
use Illuminate\Support\Facades\Artisan;
use JsonException;
use Symfony\Component\Console\Output\BufferedOutput;
use Throwable;

class LdapSyncRunner
{
    public function __construct(
        private readonly LdapSyncCompanyAssigner $companyAssigner,
    ) {
    }

    public function run(LdapSyncProfile $profile): LdapSyncResult
    {
        if (Setting::getSettings()?->ldap_enabled != '1') {
            return LdapSyncResult::failure(
                'LDAP is not enabled in Snipe-IT.',
            );
        }

        $output = new BufferedOutput();
        $exitCode = 1;
        $throwable = null;

        try {
            $exitCode = Artisan::call(
                'snipeit:ldap-sync',
                [
                    '--location' => $profile->location,
                    '--base_dn' => $profile->baseDn,
                    '--filter' => $profile->filter,
                    '--json_summary' => true,
                ],
                $output,
            );
        } catch (Throwable $exception) {
            $throwable = $exception;
        }

        $payload = $this->extractPayload($output->fetch());

        if ($payload === null) {
            return LdapSyncResult::failure(
                $throwable?->getMessage()
                ?? 'LDAP sync did not return a valid JSON summary.',
                $exitCode,
            );
        }

        if (($payload['error'] ?? false) === true) {
            return LdapSyncResult::failure(
                (string) (
                    $payload['error_message']
                    ?? 'LDAP sync reported an unknown error.'
                ),
                $exitCode,
            );
        }

        $summary = $payload['summary'] ?? null;

        if (!is_array($summary)) {
            return LdapSyncResult::failure(
                'LDAP sync JSON summary does not contain a summary array.',
                $exitCode,
            );
        }

        $counts = LdapSyncResult::emptyCounts();

        foreach ($summary as $item) {
            if (!is_array($item)) {
                $counts['other']++;

                continue;
            }

            if (($item['status'] ?? null) === 'error') {
                $counts['errors']++;

                continue;
            }

            $action = $item['createorupdate'] ?? null;

            if (
                is_string($action)
                && array_key_exists($action, $counts)
                && $action !== 'errors'
            ) {
                $counts[$action]++;
            } else {
                $counts['other']++;
            }
        }

        /** @var list<array<string, mixed>> $summary */
        $companyAssignment = $this->companyAssigner->assign(
            companyName: $profile->company,
            summary: $summary,
        );

        $companyAssignmentSuccessful = !$companyAssignment->configured
            || (
                $companyAssignment->companyFound
                && !$companyAssignment->hasErrors()
            );

        $successful = $exitCode === 0
            && $throwable === null
            && $counts['errors'] === 0
            && $companyAssignmentSuccessful;

        $errorMessage = null;

        if (!$successful) {
            if ($throwable !== null) {
                $errorMessage = $throwable->getMessage();
            } elseif (
                $companyAssignment->configured
                && !$companyAssignment->companyFound
            ) {
                $errorMessage = sprintf(
                    'Configured Snipe-IT company does not exist: %s',
                    $companyAssignment->companyName,
                );
            } elseif ($companyAssignment->hasErrors()) {
                $errorMessage = 'LDAP sync completed, but company assignment failed for one or more users.';
            } else {
                $errorMessage = 'LDAP sync completed with errors.';
            }
        }

        return new LdapSyncResult(
            successful: $successful,
            exitCode: $exitCode,
            counts: $counts,
            companyAssignment: $companyAssignment,
            errorMessage: $errorMessage,
        );
    }

    private function extractPayload(string $output): ?array
    {
        $lines = preg_split('/\R/', trim($output)) ?: [];

        for ($index = count($lines) - 1; $index >= 0; $index--) {
            $line = trim($lines[$index]);

            if ($line === '') {
                continue;
            }

            try {
                $payload = json_decode(
                    $line,
                    true,
                    512,
                    JSON_THROW_ON_ERROR,
                );
            } catch (JsonException) {
                continue;
            }

            if (is_array($payload)) {
                return $payload;
            }
        }

        return null;
    }
}

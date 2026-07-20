<?php

namespace App\Services\LdapSync;

final readonly class LdapSyncResult
{
    /**
     * @param array{
     *     created: int,
     *     updated: int,
     *     deleted: int,
     *     skipped: int,
     *     errors: int,
     *     other: int
     * } $counts
     */
    public function __construct(
        public bool $successful,
        public int $exitCode,
        public array $counts,
        public LdapSyncCompanyAssignmentResult $companyAssignment,
        public ?string $errorMessage = null,
    ) {
    }

    public static function failure(
        string $message,
        int $exitCode = 1,
    ): self {
        return new self(
            successful: false,
            exitCode: $exitCode,
            counts: self::emptyCounts(),
            companyAssignment: LdapSyncCompanyAssignmentResult::notConfigured(),
            errorMessage: $message,
        );
    }

    /**
     * @return array{
     *     created: int,
     *     updated: int,
     *     deleted: int,
     *     skipped: int,
     *     errors: int,
     *     other: int
     * }
     */
    public static function emptyCounts(): array
    {
        return [
            'created' => 0,
            'updated' => 0,
            'deleted' => 0,
            'skipped' => 0,
            'errors' => 0,
            'other' => 0,
        ];
    }

    public function processedCount(): int
    {
        return array_sum($this->counts);
    }
}

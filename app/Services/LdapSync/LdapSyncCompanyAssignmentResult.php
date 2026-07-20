<?php

namespace App\Services\LdapSync;

final readonly class LdapSyncCompanyAssignmentResult
{
    /**
     * @param list<string> $errors
     */
    public function __construct(
        public ?string $companyName,
        public ?int $companyId,
        public bool $configured,
        public bool $companyFound,
        public int $candidateUsers,
        public int $assignedUsers,
        public int $unchangedUsers,
        public array $errors = [],
    ) {
    }

    public static function notConfigured(): self
    {
        return new self(
            companyName: null,
            companyId: null,
            configured: false,
            companyFound: false,
            candidateUsers: 0,
            assignedUsers: 0,
            unchangedUsers: 0,
        );
    }

    public static function companyMissing(
        string $companyName,
        int $candidateUsers,
    ): self {
        return new self(
            companyName: $companyName,
            companyId: null,
            configured: true,
            companyFound: false,
            candidateUsers: $candidateUsers,
            assignedUsers: 0,
            unchangedUsers: 0,
        );
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }
}

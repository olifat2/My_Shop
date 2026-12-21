<?php

namespace App\Services\BusinessDomains;

final readonly class BusinessDomainVersionValidationResult
{
    /**
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     * @param  array<string, int>  $counts
     */
    public function __construct(
        public bool $isValid,
        public array $errors,
        public array $warnings,
        public array $counts,
    ) {}

    /**
     * @return array{
     *     is_valid: bool,
     *     errors: list<string>,
     *     warnings: list<string>,
     *     counts: array<string, int>
     * }
     */
    public function toArray(): array
    {
        return [
            'is_valid' => $this->isValid,
            'errors' => $this->errors,
            'warnings' => $this->warnings,
            'counts' => $this->counts,
        ];
    }
}

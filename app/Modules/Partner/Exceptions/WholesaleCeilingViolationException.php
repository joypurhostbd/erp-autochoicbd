<?php

declare(strict_types=1);

namespace App\Modules\Partner\Exceptions;

use RuntimeException;

class WholesaleCeilingViolationException extends RuntimeException
{
    /**
     * @param  array<string, string>  $violations
     */
    public function __construct(
        protected array $violations = [],
        string $message = 'The proposed package definition violates wholesale contract limits.',
    ) {
        parent::__construct($message);
    }

    /**
     * @param  array<string, string>  $violations
     */
    public static function withViolations(array $violations): self
    {
        $details = implode(' ', array_values($violations));

        return new self($violations, "Wholesale contract ceiling violation: {$details}");
    }

    /**
     * @return array<string, string>
     */
    public function getViolations(): array
    {
        return $this->violations;
    }
}

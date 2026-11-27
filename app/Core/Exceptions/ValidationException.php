<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

use RuntimeException;

class ValidationException extends RuntimeException
{
    private const SENSITIVE = ['password', 'password_confirmation', 'current_password', '_token', '_method', 'code'];

    public array $old;

    public function __construct(public array $errors, array $old = [])
    {
        parent::__construct('Les données fournies sont invalides.');
        $this->old = array_diff_key($old, array_flip(self::SENSITIVE));
    }

    public static function withMessage(string $field, string $message, array $old = []): self
    {
        return new self([$field => $message], $old);
    }
}

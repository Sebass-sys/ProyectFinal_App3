<?php

declare(strict_types=1);

namespace App\Helpers;

use RuntimeException;

/** Error de negocio/validación que se convierte en respuesta JSON. */
class ApiException extends RuntimeException
{
    public function __construct(string $message, int $status = 400, private array $errors = [])
    {
        parent::__construct($message, $status);
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public static function validation(array $errors, string $message = 'Datos inválidos'): self
    {
        return new self($message, 422, $errors);
    }
}

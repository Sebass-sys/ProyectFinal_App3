<?php

declare(strict_types=1);

namespace App\Helpers;

class Validator
{
    /** Devuelve los campos obligatorios que faltan o vienen vacíos. */
    public static function required(array $data, array $fields): array
    {
        $errors = [];
        foreach ($fields as $field) {
            if (!array_key_exists($field, $data) || $data[$field] === null || trim((string) $data[$field]) === '') {
                $errors[$field] = 'Campo obligatorio';
            }
        }
        return $errors;
    }

    public static function isDate(?string $value): bool
    {
        if ($value === null) {
            return false;
        }
        $d = \DateTime::createFromFormat('Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }

    public static function isTime(?string $value): bool
    {
        return $value !== null && preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value) === 1;
    }

    /** Lee el cuerpo como array (JSON o formulario). */
    public static function body($request): array
    {
        $b = $request->getParsedBody();
        return is_array($b) ? $b : [];
    }
}

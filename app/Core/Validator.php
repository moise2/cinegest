<?php

declare(strict_types=1);

namespace App\Core;

use DateTime;

/**
 * Validation déclarative :
 *   ['titre' => 'required|string|max:190', 'budget' => 'nullable|numeric|min:0']
 */
final class Validator
{
    private array $errors = [];
    private array $validated = [];

    private const MESSAGES = [
        'required'        => 'Le champ :label est obligatoire.',
        'string'          => 'Le champ :label doit être un texte.',
        'array'           => 'Le champ :label est invalide.',
        'email'           => 'Le champ :label doit être une adresse e-mail valide.',
        'numeric'         => 'Le champ :label doit être un nombre.',
        'integer'         => 'Le champ :label doit être un nombre entier.',
        'min.numeric'     => 'Le champ :label doit être supérieur ou égal à :param.',
        'max.numeric'     => 'Le champ :label doit être inférieur ou égal à :param.',
        'min.string'      => 'Le champ :label doit contenir au moins :param caractères.',
        'max.string'      => 'Le champ :label ne doit pas dépasser :param caractères.',
        'date'            => 'Le champ :label doit être une date valide.',
        'after_or_equal'  => 'Le champ :label doit être postérieur ou égal au champ :param.',
        'in'              => 'La valeur du champ :label est invalide.',
        'unique'          => 'Cette valeur de :label est déjà utilisée.',
        'exists'          => 'La valeur sélectionnée pour :label est introuvable.',
        'confirmed'       => 'La confirmation du champ :label ne correspond pas.',
        'url'             => 'Le champ :label doit être une URL valide.',
        'boolean'         => 'Le champ :label doit être vrai ou faux.',
        'strong_password' => 'Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule et un chiffre.',
        'digits'          => 'Le champ :label doit contenir :param chiffres.',
    ];

    public function __construct(
        private array $data,
        private array $rules,
        private array $labels = [],
    ) {
    }

    public static function make(array $data, array $rules, array $labels = []): self
    {
        return new self($data, $rules, $labels);
    }

    public function passes(): bool
    {
        $this->errors = [];
        $this->validated = [];

        foreach ($this->rules as $field => $ruleset) {
            $rules = is_array($ruleset) ? $ruleset : explode('|', $ruleset);
            $value = $this->data[$field] ?? null;
            if (is_string($value)) {
                $value = trim($value);
            }

            $isNumeric = in_array('numeric', $rules, true) || in_array('integer', $rules, true);
            if ($isNumeric && is_string($value)) {
                $value = str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], $value);
            }
            if (in_array('boolean', $rules, true)) {
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
            }

            $empty = $value === null || $value === '' || $value === [];
            if ($empty) {
                if (in_array('required', $rules, true)) {
                    $this->addError($field, 'required');
                    continue;
                }
                $this->validated[$field] = in_array('array', $rules, true) ? [] : null;
                continue;
            }

            foreach ($rules as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $error = $this->check($name, $param, $value, $field, $isNumeric);
                if ($error !== null) {
                    $this->addError($field, $error, $param);
                    continue 2;
                }
            }

            if ($isNumeric) {
                $value = in_array('integer', $rules, true) ? (int) $value : (float) $value;
            }
            $this->validated[$field] = $value;
        }

        return $this->errors === [];
    }

    public function fails(): bool
    {
        return !$this->passes();
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validated(): array
    {
        return $this->validated;
    }

    private function check(string $rule, ?string $param, mixed $value, string $field, bool $isNumeric): ?string
    {
        // Un tableau n'est accepté que par la règle « array » (évite les erreurs sur des envois malformés)
        if (is_array($value) && !in_array($rule, ['array', 'required', 'nullable', 'boolean'], true)) {
            return $rule === 'string' ? 'string' : 'in';
        }
        switch ($rule) {
            case 'required':
            case 'nullable':
            case 'boolean':
                return null;
            case 'string':
                return is_string($value) ? null : 'string';
            case 'array':
                return is_array($value) ? null : 'array';
            case 'email':
                return filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'email';
            case 'numeric':
                return is_numeric($value) ? null : 'numeric';
            case 'integer':
                return filter_var($value, FILTER_VALIDATE_INT) !== false ? null : 'integer';
            case 'digits':
                return (is_string($value) && preg_match('/^\d{' . (int) $param . '}$/', $value)) ? null : 'digits';
            case 'url':
                return filter_var($value, FILTER_VALIDATE_URL) ? null : 'url';
            case 'min':
                if ($isNumeric) {
                    return is_numeric($value) && (float) $value >= (float) $param ? null : 'min.numeric';
                }
                return mb_strlen((string) $value) >= (int) $param ? null : 'min.string';
            case 'max':
                if ($isNumeric) {
                    return is_numeric($value) && (float) $value <= (float) $param ? null : 'max.numeric';
                }
                return mb_strlen((string) $value) <= (int) $param ? null : 'max.string';
            case 'date':
                return self::isDate($value) ? null : 'date';
            case 'after_or_equal':
                $other = $this->data[(string) $param] ?? null;
                if (!$other || !self::isDate($other) || !self::isDate($value)) {
                    return null;
                }
                return $value >= $other ? null : 'after_or_equal';
            case 'in':
                return in_array((string) $value, explode(',', (string) $param), true) ? null : 'in';
            case 'unique':
                [$table, $column, $ignore] = array_pad(explode(',', (string) $param), 3, null);
                $sql = "SELECT COUNT(*) FROM `$table` WHERE `" . ($column ?: $field) . '` = ?';
                $params = [$value];
                if ($ignore !== null && $ignore !== '') {
                    $sql .= ' AND id <> ?';
                    $params[] = (int) $ignore;
                }
                return (int) Database::scalar($sql, $params) === 0 ? null : 'unique';
            case 'exists':
                [$table, $column] = array_pad(explode(',', (string) $param), 2, null);
                $count = (int) Database::scalar("SELECT COUNT(*) FROM `$table` WHERE `" . ($column ?: 'id') . '` = ?', [$value]);
                return $count > 0 ? null : 'exists';
            case 'confirmed':
                return ($this->data[$field . '_confirmation'] ?? null) === $value ? null : 'confirmed';
            case 'strong_password':
                return (is_string($value) && mb_strlen($value) >= 8
                    && preg_match('/[A-Z]/', $value) && preg_match('/[a-z]/', $value) && preg_match('/\d/', $value))
                    ? null : 'strong_password';
            default:
                return null;
        }
    }

    private static function isDate(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        $d = DateTime::createFromFormat('!Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }

    private function addError(string $field, string $key, ?string $param = null): void
    {
        $label = $this->labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
        if ($key === 'after_or_equal' && $param !== null) {
            $param = $this->labels[$param] ?? str_replace('_', ' ', $param);
        }
        $this->errors[$field] = strtr(self::MESSAGES[$key] ?? 'Le champ :label est invalide.', [
            ':label' => '« ' . $label . ' »',
            ':param' => (string) $param,
        ]);
    }
}

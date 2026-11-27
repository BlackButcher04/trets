<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Small chainable validator for request data.
 *
 *   $validator = Validator::make($data)
 *       ->required('username', 'Username')
 *       ->max('username', 50, 'Username');
 *
 *   if ($validator->fails()) { ... $validator->all() ... }
 */
final class Validator
{
    /** @var array<string, list<string>> */
    private array $errors = [];

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(private readonly array $data)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function make(array $data): self
    {
        return new self($data);
    }

    public function required(string $field, string $label): self
    {
        $value = $this->data[$field] ?? null;

        if ($value === null || (is_string($value) && trim($value) === '')) {
            $this->add($field, $label . ' is required.');
        }

        return $this;
    }

    public function email(string $field, string $label): self
    {
        $value = $this->data[$field] ?? null;

        if (is_string($value) && $value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->add($field, $label . ' must be a valid email address.');
        }

        return $this;
    }

    public function max(string $field, int $max, string $label): self
    {
        $value = $this->data[$field] ?? null;

        if (is_string($value) && mb_strlen($value) > $max) {
            $this->add($field, sprintf('%s must not exceed %d characters.', $label, $max));
        }

        return $this;
    }

    public function confirmed(string $field, string $label): self
    {
        $value = $this->data[$field] ?? null;
        $confirmation = $this->data[$field . '_confirmation'] ?? null;

        if ($value !== $confirmation) {
            $this->add($field . '_confirmation', $label . ' confirmation does not match.');
        }

        return $this;
    }

    public function add(string $field, string $message): self
    {
        $this->errors[$field][] = $message;

        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /**
     * @return list<string>
     */
    public function all(): array
    {
        $messages = [];

        foreach ($this->errors as $fieldErrors) {
            foreach ($fieldErrors as $message) {
                $messages[] = $message;
            }
        }

        return $messages;
    }

    /**
     * @return array<string, list<string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}

<?php

declare(strict_types=1);

namespace Joseph\Core;

/**
 * Tiny rule-based validator. Rule strings look like "required|string|max:255".
 */
final class Validator
{
    private array $errors = [];
    private array $validated = [];

    private function __construct(private array $data, private array $rules)
    {
        $this->run();
    }

    public static function make(array $data, array $rules): self
    {
        return new self($data, $rules);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validated(): array
    {
        return $this->validated;
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $rules = explode('|', $ruleString);
            $value = $this->data[$field] ?? null;
            $nullable = in_array('nullable', $rules, true);
            $isEmpty = $value === null || $value === '';

            if ($isEmpty && $nullable) {
                $this->validated[$field] = null;
                continue;
            }

            $valid = true;
            foreach ($rules as $rule) {
                if ($rule === 'nullable') {
                    continue;
                }
                if (!$this->applyRule($field, $value, $rule)) {
                    $valid = false;
                    break;
                }
            }

            if ($valid) {
                $this->validated[$field] = $value;
            }
        }
    }

    private function applyRule(string $field, mixed $value, string $rule): bool
    {
        [$name, $param] = str_contains($rule, ':') ? explode(':', $rule, 2) : [$rule, null];

        $ok = match ($name) {
            'required' => $value !== null && $value !== '',
            'string' => is_string($value) || is_numeric($value),
            'int' => is_numeric($value) && (string) (int) $value === (string) $value,
            'numeric' => is_numeric($value),
            'decimal' => is_numeric($value),
            'email' => is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'max' => is_string($value) ? mb_strlen($value) <= (int) $param : (float) $value <= (float) $param,
            'min' => is_string($value) ? mb_strlen($value) >= (int) $param : (float) $value >= (float) $param,
            'in' => in_array((string) $value, explode(',', (string) $param), true),
            'hex_color' => is_string($value) && preg_match('/^#[0-9A-Fa-f]{6}$/', $value) === 1,
            'date' => is_string($value) && strtotime($value) !== false,
            'bool' => is_bool($value) || in_array($value, [0, 1, '0', '1', true, false], true),
            'array' => is_array($value),
            default => true,
        };

        if (!$ok) {
            $this->errors[$field] = $this->message($field, $name, $param);
        }

        return $ok;
    }

    private function label(string $field): string
    {
        return match ($field) {
            'name' => t('validation.field.name'),
            'title' => t('validation.field.title'),
            'description' => t('validation.field.description'),
            'color' => t('validation.field.color'),
            'currency' => t('validation.field.currency'),
            'type' => t('validation.field.type'),
            'role' => t('validation.field.role'),
            'email' => t('validation.field.email'),
            'password' => t('validation.field.password'),
            'wip_limit' => t('validation.field.wip_limit'),
            'wip_mode' => t('validation.field.wip_mode'),
            'priority' => t('validation.field.priority'),
            'due_date' => t('validation.field.due_date'),
            'deal_value' => t('validation.field.deal_value'),
            'probability' => t('validation.field.probability'),
            'category' => t('validation.field.category'),
            default => ucfirst(str_replace('_', ' ', $field)),
        };
    }

    private function message(string $field, string $rule, ?string $param): string
    {
        $p = ['field' => $this->label($field)];
        return match ($rule) {
            'required' => t('validation.required', $p),
            'email' => t('validation.email', $p),
            'max' => t('validation.max', $p + ['max' => $param]),
            'min' => t('validation.min', $p + ['min' => $param]),
            'in' => t('validation.in', $p + ['values' => $param]),
            'hex_color' => t('validation.hex_color', $p),
            'date' => t('validation.date', $p),
            'int' => t('validation.int', $p),
            default => t('validation.invalid', $p),
        };
    }
}

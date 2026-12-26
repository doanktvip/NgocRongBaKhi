<?php

declare(strict_types=1);

namespace App\Core;

class Validator
{
    /** @var array<string, mixed> */
    private array $data;
    /** @var array<string, string> */
    private array $labels = [];
    /** @var array<string, array<int, string>> */
    private array $errors = [];

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $labels
     */
    public function __construct(array $data, array $labels = [])
    {
        $this->data = $data;
        $this->labels = $labels;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string|array<int, string>> $rules
     * @param array<string, string> $labels
     */
    public static function make(array $data, array $rules, array $labels = []): self
    {
        $validator = new self($data, $labels);
        $validator->validate($rules);
        return $validator;
    }

    /**
     * @param array<string, string|array<int, string>> $rules
     * @param array<string, string> $labels
     */
    public function validate(array $rules, array $labels = []): void
    {
        if (!empty($labels)) {
            $this->labels = array_merge($this->labels, $labels);
        }

        foreach ($rules as $field => $fieldRules) {
            $value    = $this->data[$field] ?? null;
            $ruleList = is_string($fieldRules) ? explode('|', $fieldRules) : $fieldRules;
            $isNumericField = in_array('int', $ruleList, true)
                || in_array('integer', $ruleList, true)
                || in_array('numeric', $ruleList, true);

            foreach ($ruleList as $rule) {
                $params = [];
                if (str_contains($rule, ':')) {
                    [$rule, $paramStr] = explode(':', $rule, 2);
                    $params = ($rule === 'regex') ? [$paramStr] : explode(',', $paramStr);
                }

                $this->applyRule($field, $value, $rule, $params, $isNumericField);
            }
        }
    }

    /**
     * @param array<int, string> $params
     */
    private function applyRule(string $field, mixed $value, string $rule, array $params, bool $isNumericField = false): void
    {
        $label = $this->labels[$field] ?? $field;

        switch ($rule) {
            case 'required':
                if ($value === null || (is_string($value) && trim($value) === '') || (is_array($value) && empty($value))) {
                    $this->addError($field, "{$label} bắt buộc phải nhập.");
                }
                break;

            case 'email':
                if ($value !== null && $value !== '') {
                    if (is_array($value) || !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $this->addError($field, "{$label} không đúng định dạng email.");
                    }
                }
                break;

            case 'min':
                if ($value === null || $value === '') {
                    break;
                }
                if (is_array($value)) {
                    $this->addError($field, "{$label} không hợp lệ.");
                    break;
                }
                $min = (int)($params[0] ?? 0);
                if ($isNumericField && is_numeric($value)) {
                    if ((float)$value < $min) {
                        $this->addError($field, "{$label} phải tối thiểu là {$min}.");
                    }
                } elseif (mb_strlen((string)$value, 'UTF-8') < $min) {
                    $this->addError($field, "{$label} phải từ {$min} ký tự trở lên.");
                }
                break;

            case 'max':
                if ($value === null || $value === '') {
                    break;
                }
                if (is_array($value)) {
                    $this->addError($field, "{$label} không hợp lệ.");
                    break;
                }
                $max = (int)($params[0] ?? 0);
                if ($isNumericField && is_numeric($value)) {
                    if ((float)$value > $max) {
                        $this->addError($field, "{$label} tối đa là {$max}.");
                    }
                } elseif (mb_strlen((string)$value, 'UTF-8') > $max) {
                    $this->addError($field, "{$label} không được vượt quá {$max} ký tự.");
                }
                break;

            case 'int':
            case 'integer':
                if ($value !== null && $value !== '') {
                    if (is_array($value) || filter_var($value, FILTER_VALIDATE_INT) === false) {
                        $this->addError($field, "{$label} phải là số nguyên.");
                    }
                }
                break;

            case 'numeric':
                if ($value !== null && $value !== '') {
                    if (is_array($value) || !is_numeric($value)) {
                        $this->addError($field, "{$label} phải là số.");
                    }
                }
                break;

            case 'alpha_num':
                if ($value !== null && $value !== '') {
                    if (is_array($value) || !preg_match('/^[a-zA-Z0-9_]+$/', (string)$value)) {
                        $this->addError($field, "{$label} chỉ được chứa chữ cái, số và dấu gạch dưới (_).");
                    }
                }
                break;

            case 'regex':
                if ($value !== null && $value !== '') {
                    $pattern = (string)($params[0] ?? '');
                    if (is_array($value) || $pattern === '' || @preg_match($pattern, (string)$value) !== 1) {
                        $this->addError($field, "{$label} không đúng định dạng cho phép.");
                    }
                }
                break;

            case 'in':
                if ($value !== null && $value !== '') {
                    if (is_array($value) || !in_array((string)$value, $params, true)) {
                        $this->addError($field, "{$label} có giá trị không hợp lệ.");
                    }
                }
                break;

            case 'confirmed':
                $confirmationField = $field . '_confirmation';
                $confirmationValue = $this->data[$confirmationField] ?? null;
                if ($value !== $confirmationValue) {
                    $this->addError($field, "Xác nhận {$label} không trùng khớp.");
                }
                break;
        }
    }

    public function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function fails(): bool
    {
        return !$this->passes();
    }

    /** @return array<string, array<int, string>> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function first(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }
}

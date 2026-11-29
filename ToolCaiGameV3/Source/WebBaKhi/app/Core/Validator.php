<?php

namespace App\Core;

class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function make(array $data, array $rules): self
    {
        $validator = new self($data);
        $validator->validate($rules);
        return $validator;
    }

    public function validate(array $rules): void
    {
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
                    $params = explode(',', $paramStr);
                }

                $this->applyRule($field, $value, $rule, $params, $isNumericField);
            }
        }
    }

    private function applyRule(string $field, $value, string $rule, array $params, bool $isNumericField = false): void
    {
        switch ($rule) {
            case 'required':
                if ($value === null || (is_string($value) && trim($value) === '') || (is_array($value) && empty($value))) {
                    $this->addError($field, "Trường '{$field}' bắt buộc phải nhập.");
                }
                break;

            case 'email':
                if ($value !== null && $value !== '') {
                    if (is_array($value) || !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $this->addError($field, 'Địa chỉ email không đúng định dạng.');
                    }
                }
                break;

            case 'min':
                if ($value === null || $value === '') {
                    break;
                }
                if (is_array($value)) {
                    $this->addError($field, "Trường '{$field}' không hợp lệ.");
                    break;
                }
                $min = (int)($params[0] ?? 0);
                if ($isNumericField && is_numeric($value)) {
                    if ((float)$value < $min) {
                        $this->addError($field, "Giá trị '{$field}' phải tối thiểu là {$min}.");
                    }
                } elseif (mb_strlen((string)$value, 'UTF-8') < $min) {
                    $this->addError($field, "Độ dài '{$field}' phải từ {$min} ký tự trở lên.");
                }
                break;

            case 'max':
                if ($value === null || $value === '') {
                    break;
                }
                if (is_array($value)) {
                    $this->addError($field, "Trường '{$field}' không hợp lệ.");
                    break;
                }
                $max = (int)($params[0] ?? 0);
                if ($isNumericField && is_numeric($value)) {
                    if ((float)$value > $max) {
                        $this->addError($field, "Giá trị '{$field}' tối đa là {$max}.");
                    }
                } elseif (mb_strlen((string)$value, 'UTF-8') > $max) {
                    $this->addError($field, "Độ dài '{$field}' không được vượt quá {$max} ký tự.");
                }
                break;

            case 'int':
            case 'integer':
                if ($value !== null && $value !== '') {
                    if (is_array($value) || filter_var($value, FILTER_VALIDATE_INT) === false) {
                        $this->addError($field, "Trường '{$field}' phải là số nguyên.");
                    }
                }
                break;

            case 'numeric':
                if ($value !== null && $value !== '') {
                    if (is_array($value) || !is_numeric($value)) {
                        $this->addError($field, "Trường '{$field}' phải là số.");
                    }
                }
                break;

            case 'confirmed':
                $confirmationField = $field . '_confirmation';
                $confirmationValue = $this->data[$confirmationField] ?? null;
                if ($value !== $confirmationValue) {
                    $this->addError($field, "Xác nhận '{$field}' không trùng khớp.");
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

    public function errors(): array
    {
        return $this->errors;
    }

    public function first(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }
}

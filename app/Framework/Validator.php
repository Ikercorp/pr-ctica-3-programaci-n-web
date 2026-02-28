<?php

namespace App\Framework;

class Validator
{
    protected $errors = [];
    protected $data;

    protected $messages = [];

    public function __construct(array $data, array $messages = [])
    {
        $this->data = $data;
        $this->messages = $messages;
    }

    public static function make(array $data, array $rules, array $messages = [])
    {
        $validator = new static($data, $messages);
        $validator->validate($rules);
        return $validator;
    }

    public function validate(array $rules)
    {
        foreach ($rules as $field => $ruleString) {
            $rulesArray = explode('|', $ruleString);

            foreach ($rulesArray as $ruleItem) {
                // Parse rule with parameters: max:255 -> rule=max, param=255
                $params = [];
                $ruleName = $ruleItem;
                
                if (strpos($ruleItem, ':') !== false) {
                    list($ruleName, $paramStr) = explode(':', $ruleItem, 2);
                    $params = explode(',', $paramStr);
                }

                $method = 'validate' . ucfirst($ruleName);

                if (method_exists($this, $method)) {
                    if (!$this->$method($field, $params)) {
                        // Pass rule name to addError to lookup custom message
                        $this->addError($field, $ruleName, $params);
                    }
                } else {
                    throw new \Exception("Validation rule '$ruleName' not supported.");
                }
            }
        }
    }
    
    public function fails()
    {
        return !empty($this->errors);
    }

    public function errors()
    {
        return $this->errors;
    }

    protected function addError($field, $rule, $params = [])
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }

        // Check for custom message: 'email.required' or 'email.email'
        $customKey = "$field.$rule";
        if (isset($this->messages[$customKey])) {
            $message = $this->messages[$customKey];
        } else {
            // Default messages
            $message = $this->getDefaultMessage($field, $rule, $params);
        }

        $this->errors[$field][] = $message;
    }

    protected function getDefaultMessage($field, $rule, $params)
    {
        switch ($rule) {
            case 'required':
                return "The $field field is required.";
            case 'email':
                return "The $field must be a valid email address.";
            case 'min':
                return "The $field must be at least {$params[0]} characters.";
            case 'max':
                return "The $field may not be greater than {$params[0]} characters.";
            case 'unique':
                return "The $field has already been taken.";
            case 'string':
                return "The $field must be a string.";
            default:
                return "The $field field is invalid.";
        }
    }

    // --- Validation Rules ---

    protected function validateRequired($field, $params)
    {
        $value = $this->data[$field] ?? null;
        if ($value === null || trim($value) === '') {
            return false;
        }
        return true;
    }

    protected function validateEmail($field, $params)
    {
        $value = $this->data[$field] ?? null;
        if ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        return true;
    }

    protected function validateMin($field, $params)
    {
        $value = $this->data[$field] ?? '';
        $min = $params[0] ?? 0;
        if (strlen($value) < $min) {
            return false;
        }
        return true;
    }

    protected function validateMax($field, $params)
    {
        $value = $this->data[$field] ?? '';
        $max = $params[0] ?? 255;
        if (strlen($value) > $max) {
            return false;
        }
        return true;
    }

    protected function validateUnique($field, $params)
    {
        // usage: unique:table,column (optional, defaults to field name)
        $value = $this->data[$field] ?? null;
        if (!$value) return true; // Let 'required' handle empty values

        $table = $params[0] ?? null;
        $column = $params[1] ?? $field;

        if (!$table) {
             throw new \Exception("Rule 'unique' requires a table name parameter (e.g., unique:users).");
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT COUNT(*) FROM $table WHERE $column = :value");
        $stmt->execute(['value' => $value]);
        $count = $stmt->fetchColumn();

        if ($count > 0) {
            return false;
        }
        return true;
    }
    
    // Helper for strings
    protected function validateString($field, $params)
    {
        $value = $this->data[$field] ?? null;
        if ($value && !is_string($value)) {
            return false;
        }
        return true;
    }
}

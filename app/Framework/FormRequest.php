<?php

namespace App\Framework;

abstract class FormRequest extends Request
{
    public function __construct()
    {
        // 1. Load data from Request (parent)
        parent::__construct();

        // 2. Authorization check
        if (!$this->authorize()) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'This action is unauthorized.']);
            exit;
        }

        // 3. Validation
        $this->validate();
    }

    /**
     * Determine if the user is authorized to make this request.
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     * @return array
     */
    abstract public function rules();

    /**
     * Get custom messages for validator errors.
     * @return array
     */
    public function messages()
    {
        return [];
    }

    protected function validate()
    {
        $validator = Validator::make($this->all(), $this->rules(), $this->messages());

        if ($validator->fails()) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode([
                'error' => 'Validation failed',
                'details' => $validator->errors()
            ]);
            exit;
        }
    }
}

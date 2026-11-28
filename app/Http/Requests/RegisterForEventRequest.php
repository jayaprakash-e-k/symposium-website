<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterForEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->participant !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'team_name' => ['nullable', 'string', 'max:80'],
            'members' => ['nullable', 'array', 'max:20'],
            'members.*' => ['nullable', 'string', 'max:20', 'alpha_num'],
        ];
    }
}

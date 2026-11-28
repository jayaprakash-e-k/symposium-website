<?php

namespace App\Http\Requests;

use App\Models\EventRegistration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class PaperSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->participant !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $registration = $this->route('registration');
        $hasFile = $registration instanceof EventRegistration && $registration->paperSubmission?->file_path !== null;

        return [
            'title' => ['required', 'string', 'max:200'],
            'abstract' => ['required', 'string', 'min:50', 'max:5000'],
            'file' => [
                $hasFile ? 'nullable' : 'required',
                File::types(['pdf', 'ppt', 'pptx', 'doc', 'docx'])->max(10 * 1024),
            ],
        ];
    }
}

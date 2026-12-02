<?php

namespace App\Http\Requests;

use App\Models\TechLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'issue_status' => ['required', 'string', Rule::in(array_keys(TechLog::issueStatuses()))],
            'severity' => ['required', 'string', Rule::in(array_keys(TechLog::severities()))],
            'issue_summary' => ['nullable', 'string', 'max:255'],
            'admin_notes' => ['nullable', 'string'],
            'show_admin_notes_public' => ['nullable', 'boolean'],
        ];
    }
}

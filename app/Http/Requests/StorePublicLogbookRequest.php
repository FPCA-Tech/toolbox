<?php

namespace App\Http\Requests;

use App\Models\TechLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePublicLogbookRequest extends FormRequest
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
            'service_key' => ['required', 'string', Rule::in(array_keys(TechLog::services()))],
            'tech_post' => ['required', 'string'],
            'service_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.now()->subYear()->toDateString(),
                'before_or_equal:'.now()->addDays(30)->toDateString(),
            ],
            'volunteer_name' => ['required', 'string', 'max:120'],
            'outcome' => ['required', 'string', Rule::in(array_keys(config('toolbox.logbook.outcomes', [])))],
            'notes' => ['required', 'string', 'max:5000'],
            'is_issue' => ['nullable', 'boolean'],
            'issue_summary' => ['nullable', 'string', 'max:255'],
            'severity' => ['nullable', 'string', Rule::in(array_keys(TechLog::severities()))],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $serviceKey = (string) $this->input('service_key', '');
                $techPost = (string) $this->input('tech_post', '');

                if (TechLog::isValidService($serviceKey) && $techPost !== '' && ! TechLog::isValidServicePost($serviceKey, $techPost)) {
                    $validator->errors()->add('tech_post', 'Please select a valid role for the chosen location.');
                }

                $maxUrls = (int) config('toolbox.logbook.max_note_urls', 2);
                $notes = (string) $this->input('notes', '');
                if ($maxUrls >= 0 && preg_match_all('/(?:https?:\/\/|www\.)\S+/i', $notes) > $maxUrls) {
                    $validator->errors()->add('notes', 'Please limit links in logbook notes to at most '.$maxUrls.'.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'service_key.required' => 'Please select a valid location.',
            'service_key.in' => 'Please select a valid location.',
            'tech_post.required' => 'Please select a valid role for the chosen location.',
            'service_date.required' => 'Please provide a valid service/rehearsal date.',
            'service_date.date_format' => 'Please provide a valid service/rehearsal date.',
            'service_date.after_or_equal' => 'Please provide a service/rehearsal date within the past year.',
            'service_date.before_or_equal' => 'Please provide a service/rehearsal date no more than 30 days in the future.',
            'volunteer_name.required' => 'Please enter your name.',
            'outcome.required' => 'Please select how the service went (Good or Bad).',
            'outcome.in' => 'Please select how the service went (Good or Bad).',
            'notes.required' => 'Please enter a brief note about the service or issue.',
            'notes.max' => 'Notes may not exceed 5,000 characters.',
        ];
    }
}

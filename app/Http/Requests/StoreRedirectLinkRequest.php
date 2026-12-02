<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRedirectLinkRequest extends FormRequest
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
        $allowedSlugs = array_keys(config('toolbox.redirect.allowed_slugs', []));

        return [
            'slug' => ['required', 'string', Rule::in($allowedSlugs)],
            'active_at' => ['required', 'date'],
            'youtube_id' => ['nullable', 'string', 'max:64'],
            'target_url' => ['nullable', 'url', 'max:2048'],
            'pdf' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $slug = (string) $this->input('slug', '');
                $livestreamSlugs = config('toolbox.redirect.livestream_slugs', []);
                $isLivestream = in_array($slug, $livestreamSlugs, true);

                $hasYoutube = $isLivestream && trim((string) $this->input('youtube_id', '')) !== '';
                $hasUrl = trim((string) $this->input('target_url', '')) !== '';
                $hasPdf = $this->hasFile('pdf');

                if (! $hasYoutube && ! $hasUrl && ! $hasPdf) {
                    $validator->errors()->add('target_url', 'Please provide a YouTube ID, destination URL, or PDF file.');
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
            'slug.required' => 'Please select a valid slug.',
            'slug.in' => 'Please select a valid slug.',
            'active_at.required' => 'Please provide a valid Go Live date and time.',
            'active_at.date' => 'Please provide a valid Go Live date and time.',
            'pdf.mimes' => 'Only PDF files can be uploaded.',
        ];
    }
}

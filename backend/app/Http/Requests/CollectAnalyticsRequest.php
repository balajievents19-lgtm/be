<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CollectAnalyticsRequest extends FormRequest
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
            'visitor_uuid' => ['required', 'uuid'],
            'session_uuid' => ['required', 'uuid'],
            'event' => ['required', 'string', Rule::in(['page_view', 'heartbeat', 'leave'])],
            'path' => ['required', 'string', 'max:500', 'regex:/^\//'],
            'title' => ['nullable', 'string', 'max:200'],
            'referrer' => ['nullable', 'string', 'max:500'],
        ];
    }
}

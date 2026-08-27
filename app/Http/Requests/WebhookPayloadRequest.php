<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WebhookPayloadRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'event_type' => ['required', 'string', 'max:100'],
            'timestamp' => ['nullable', 'string'],
            'source_url' => ['nullable', 'string', 'max:500'],
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['nullable', 'in:auto_log,error,manual'],
            'priority' => ['nullable', 'in:low,medium,high,critical'],
            'payload_data' => ['nullable', 'array'],
            'error_trace' => ['nullable'],
            'source' => ['nullable', 'string', 'max:50'],
        ];
    }
}

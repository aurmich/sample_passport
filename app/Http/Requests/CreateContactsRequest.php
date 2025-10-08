<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CreateContactsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization handled by policy in controller
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'survey_id' => 'required|integer|exists:surveys,id',
            'contacts' => 'required|array|min:1',
            'contacts.*.name' => 'required|string|max:255',
            'contacts.*.email' => 'required|email|max:255',
            'contacts.*.phone' => 'nullable|string|max:50',
            'contacts.*.data' => 'nullable|array',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    #[\Override]
    public function messages(): array
    {
        return [
            'survey_id.required' => 'Il survey_id è obbligatorio',
            'survey_id.exists' => 'Il survey specificato non esiste',
            'contacts.required' => 'L\'array contacts è obbligatorio',
            'contacts.min' => 'Devi fornire almeno un contatto',
            'contacts.*.name.required' => 'Il nome è obbligatorio per ogni contatto',
            'contacts.*.email.required' => 'L\'email è obbligatoria per ogni contatto',
            'contacts.*.email.email' => 'L\'email deve essere valida',
        ];
    }
}

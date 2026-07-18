<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreConversationRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['direct', 'group'])],
            'user_id' => [
                'required_if:type,direct',
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('is_active', true),
                Rule::notIn([$this->user()->id]),
            ],
            'name' => ['required_if:type,group', 'nullable', 'string', 'max:255'],
            'participant_ids' => ['required_if:type,group', 'nullable', 'array', 'min:1', 'max:50'],
            'participant_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where('is_active', true),
                Rule::notIn([$this->user()->id]),
            ],
        ];
    }
}

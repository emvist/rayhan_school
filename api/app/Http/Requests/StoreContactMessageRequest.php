<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreContactMessageRequest extends PublicFormRequest
{
    public const TOPICS = ['admission', 'academic', 'fees', 'other'];

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:'.self::MOBILE],
            'topic' => ['nullable', Rule::in(self::TOPICS)],
            'message' => ['required', 'string', 'max:2000'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreAdmissionEnquiryRequest extends PublicFormRequest
{
    /** The English version runs from Play Group to Class V only. */
    public const ENGLISH_CLASSES = ['PG', 'NUR', 'KG', 'I', 'II', 'III', 'IV', 'V'];

    public function rules(): array
    {
        return [
            'student_name' => ['required', 'string', 'max:120'],
            'guardian_name' => ['required', 'string', 'max:120'],
            'class_code' => [
                'required', 'string', 'max:10',
                Rule::exists('classes', 'code'),
                Rule::when($this->input('version') === 'english', [Rule::in(self::ENGLISH_CLASSES)]),
            ],
            'version' => ['nullable', Rule::in(['bangla', 'english'])],
            'phone' => ['required', 'string', 'regex:'.self::MOBILE],
            'dob' => ['nullable', 'date_format:Y-m-d', 'before:today', 'after:1990-01-01'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + ['class_code.in' => 'The English version is for Play Group to Class V only.'];
    }
}

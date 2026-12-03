<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Shared rules for the public website forms: Bangladeshi mobile numbers and the honeypot. */
abstract class PublicFormRequest extends FormRequest
{
    /** A hidden field people never see; bots fill it. */
    public const HONEYPOT = 'website';

    /** 01XXXXXXXXX, operator digit 3 to 9. */
    public const MOBILE = '/^01[3-9]\d{8}$/';

    public function authorize(): bool
    {
        return true;
    }

    public function isSpam(): bool
    {
        return filled($this->input(self::HONEYPOT));
    }

    /** Accept "+880 1711-223344" and the like; store 01711223344. */
    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');

        if (is_string($phone)) {
            $digits = preg_replace('/[\s\-().]/', '', $phone);
            $digits = preg_replace('/^(\+?88)(?=01)/', '', $digits);
            $this->merge(['phone' => $digits]);
        }
    }

    public function messages(): array
    {
        return ['phone.regex' => 'Enter a mobile number like 01XXXXXXXXX.'];
    }
}

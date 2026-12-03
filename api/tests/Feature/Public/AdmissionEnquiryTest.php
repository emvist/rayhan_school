<?php

use App\Models\AdmissionEnquiry;

function enquiry(array $overrides = []): array
{
    return array_merge([
        'student_name' => 'আয়েশা সিদ্দিকা',
        'guardian_name' => 'আব্দুর রহমান',
        'class_code' => 'VI',
        'version' => 'bangla',
        'phone' => '01711223344',
        'dob' => '2014-05-20',
        'note' => 'হোস্টেল সুবিধা আছে কি?',
    ], $overrides);
}

it('stores an enquiry and answers 201', function () {
    $this->postJson('/api/v1/admission-enquiries', enquiry())
        ->assertCreated()
        ->assertExactJson(['data' => ['status' => 'received']]);

    $row = AdmissionEnquiry::sole();
    expect($row->student_name)->toBe('আয়েশা সিদ্দিকা')
        ->and($row->note)->toBe('হোস্টেল সুবিধা আছে কি?')
        ->and($row->class_code)->toBe('VI')
        ->and($row->dob->toDateString())->toBe('2014-05-20')
        ->and($row->getRawOriginal('status'))->toBe('new')
        ->and($row->created_at->diffInSeconds(now(), true))->toBeLessThan(60);
});

it('defaults the version to bangla', function () {
    $this->postJson('/api/v1/admission-enquiries', enquiry(['version' => null]))->assertCreated();
    $this->postJson('/api/v1/admission-enquiries', array_diff_key(enquiry(), ['version' => 1]))->assertCreated();

    expect(AdmissionEnquiry::pluck('version')->all())->toBe(['bangla', 'bangla']);
});

it('normalises the phone number', function (string $typed) {
    $this->postJson('/api/v1/admission-enquiries', enquiry(['phone' => $typed]))->assertCreated();

    expect(AdmissionEnquiry::sole()->phone)->toBe('01711223344');
})->with(['01711223344', '+8801711223344', '8801711223344', '01711-223344', '+880 1711 223 344']);

it('refuses bad input with field errors', function (array $overrides, string $field) {
    $this->postJson('/api/v1/admission-enquiries', enquiry($overrides))
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonStructure(['error' => ['fields' => [$field]]]);

    expect(AdmissionEnquiry::count())->toBe(0);
})->with([
    'no student' => [['student_name' => ''], 'student_name'],
    'no guardian' => [['guardian_name' => null], 'guardian_name'],
    'unknown class' => [['class_code' => 'XIII'], 'class_code'],
    'english above V' => [['version' => 'english', 'class_code' => 'VI'], 'class_code'],
    'bad version' => [['version' => 'french'], 'version'],
    'landline' => [['phone' => '029876543'], 'phone'],
    'short mobile' => [['phone' => '0171122334'], 'phone'],
    'bad operator' => [['phone' => '01211223344'], 'phone'],
    'future dob' => [['dob' => now()->addDay()->toDateString()], 'dob'],
    'bad dob' => [['dob' => '20/05/2014'], 'dob'],
    'long note' => [['note' => str_repeat('a', 1001)], 'note'],
    'long name' => [['student_name' => str_repeat('আ', 121)], 'student_name'],
]);

it('accepts the english version up to class V', function () {
    $this->postJson('/api/v1/admission-enquiries', enquiry(['version' => 'english', 'class_code' => 'KG']))->assertCreated();
});

it('answers a filled honeypot the same way but stores nothing', function () {
    $this->postJson('/api/v1/admission-enquiries', enquiry(['website' => 'http://spam.example']))
        ->assertCreated()
        ->assertExactJson(['data' => ['status' => 'received']]);

    expect(AdmissionEnquiry::count())->toBe(0);
});

it('ignores fields the form does not have', function () {
    $this->postJson('/api/v1/admission-enquiries', enquiry(['status' => 'admitted', 'handled_by' => 1]))->assertCreated();

    $row = AdmissionEnquiry::sole();
    expect($row->status)->toBe('new')
        ->and($row->handled_by)->toBeNull();
});

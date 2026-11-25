<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVisitorRegistrationRequest extends FormRequest
{
    public const PURPOSES = [
        'Meeting with faculty/staff',
        'Parent / guardian visit',
        'Enrollment / records',
        'Library visit',
        'Job interview',
        'OJT / internship',
        'Delivery',
        'Event attendance',
        'Maintenance / repair',
        'Other',
    ];

    public const ID_TYPES = [
        "Driver's License",
        'Passport',
        'National ID',
        'UMID (SSS)',
        'GSIS eCard',
        'PRC License',
        'Postal ID',
        'PhilHealth ID',
        'TIN ID',
        "Voter's ID",
        'Senior Citizen ID',
        'PWD ID',
        'School ID',
        'Company / Employee ID',
        'Barangay ID',
    ];

    public const GENDERS = [
        'Male',
        'Female',
    ];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fullname' => ['required', 'string', 'max:255'],
            'contact' => [
                'required',
                'string',
                'regex:/^09\d{9}$/',
                Rule::unique('visitor_registrations', 'contact')->where(function ($query) {
                    return $query->whereDate('visit_date', $this->visit_date);
                }),
            ],
            'age' => ['required', 'integer', 'between:1,120'],
            'gender' => ['required', 'string', Rule::in(self::GENDERS)],
            'purpose' => ['required', 'string', Rule::in(self::PURPOSES)],
            'purpose_other' => ['nullable', 'string', 'max:255', 'required_if:purpose,Other'],
            'person_office_to_visit' => ['required', 'string', 'max:255'],
            'id_type' => ['required', 'string', Rule::in(self::ID_TYPES)],
            'id_number' => ['required', 'string', 'max:255'],
            'visit_date' => ['required', 'date'],
            'with_vehicle' => ['required', 'boolean'],
            'plate_number' => ['nullable', 'string', 'max:20', Rule::requiredIf(fn (): bool => $this->boolean('with_vehicle'))],
            'driver_is_visitor' => ['nullable', 'boolean', Rule::requiredIf(fn (): bool => $this->boolean('with_vehicle'))],
            'driver_name' => ['nullable', 'string', 'max:255', Rule::requiredIf(fn (): bool => $this->hasExternalDriver())],
            'driver_age' => ['nullable', 'integer', 'between:1,120', Rule::requiredIf(fn (): bool => $this->hasExternalDriver())],
            'driver_gender' => ['nullable', 'string', Rule::in(self::GENDERS), Rule::requiredIf(fn (): bool => $this->hasExternalDriver())],
            'passenger_count' => ['nullable', 'integer', 'between:0,20', Rule::requiredIf(fn (): bool => $this->boolean('with_vehicle'))],
            'website' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contact.regex' => 'Contact number must be 11 digits starting with 09 (e.g. 09171234567).',
            'contact.unique' => 'This contact number is already registered for the selected visit date.',
            'age.between' => 'Age must be between 1 and 120.',
            'gender.in' => 'Select a valid gender.',
            'purpose.in' => 'Select a valid purpose of visit.',
            'purpose_other.required_if' => 'Please specify your purpose.',
            'id_type.in' => 'Select a valid ID type.',
            'plate_number.required' => 'Plate number is required when bringing a vehicle.',
            'driver_name.required' => 'Driver name is required when someone else is driving.',
            'driver_age.required' => 'Driver age is required when someone else is driving.',
            'driver_gender.required' => 'Driver gender is required when someone else is driving.',
            'passenger_count.required' => 'Passenger count is required when bringing a vehicle.',
            'passenger_count.between' => 'Passenger count must be between 0 and 20.',
            'website.prohibited' => 'Form submission blocked.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->boolean('with_vehicle')) {
            $this->merge([
                'plate_number' => null,
                'driver_name' => null,
                'driver_age' => null,
                'driver_gender' => null,
                'passenger_count' => null,
            ]);

            return;
        }

        if ($this->input('passenger_count') === null || $this->input('passenger_count') === '') {
            $this->merge(['passenger_count' => 0]);
        }

        if ($this->boolean('driver_is_visitor')) {
            $this->merge([
                'driver_name' => null,
                'driver_age' => null,
                'driver_gender' => null,
            ]);
        }
    }

    private function hasExternalDriver(): bool
    {
        return $this->boolean('with_vehicle') && ! $this->boolean('driver_is_visitor');
    }
}

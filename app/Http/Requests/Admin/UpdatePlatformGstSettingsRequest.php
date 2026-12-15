<?php

namespace App\Http\Requests\Admin;

use App\Models\PlatformGstSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePlatformGstSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $stateCode = trim((string) $this->input('state_code', ''));
        $state = trim((string) $this->input('state', ''));

        if ($state === '' && $stateCode !== '' && isset(PlatformGstSetting::INDIAN_STATES[$stateCode])) {
            $state = PlatformGstSetting::INDIAN_STATES[$stateCode];
        }

        $this->merge([
            'gstin' => strtoupper(preg_replace('/\s+/', '', (string) $this->input('gstin', ''))),
            'state_code' => $stateCode,
            'state' => $state,
            'pin_code' => trim((string) $this->input('pin_code', '')),
            'invoice_prefix' => strtoupper(trim((string) $this->input('invoice_prefix', ''))),
            'currency' => strtoupper(trim((string) $this->input('currency', 'INR'))),
            'sac_code' => trim((string) $this->input('sac_code', '')) ?: null,
            'tax_applicable' => $this->boolean('tax_applicable'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'legal_business_name' => ['required', 'string', 'max:200'],
            'trade_name' => ['nullable', 'string', 'max:200'],
            'gstin' => ['required', 'string', 'size:15', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/'],
            'registered_address' => ['required', 'string', 'max:1000'],
            'state_code' => ['required', 'string', Rule::in(array_keys(PlatformGstSetting::INDIAN_STATES))],
            'state' => ['required', 'string', 'max:100'],
            'pin_code' => ['required', 'string', 'regex:/^[1-9][0-9]{5}$/'],
            'business_email' => ['required', 'email', 'max:150'],
            'business_phone' => ['required', 'string', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'country' => ['required', 'string', 'max:100'],

            'invoice_prefix' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-_]+$/'],
            'financial_year' => ['required', 'string', 'regex:/^\d{4}-\d{2}$/'],
            'starting_sequence' => ['required', 'integer', 'min:1', 'max:999999'],
            'number_padding' => ['required', 'integer', 'min:1', 'max:8'],
            'reset_policy' => ['required', 'string', Rule::in(array_keys(PlatformGstSetting::RESET_POLICIES))],
            'currency' => ['required', 'string', 'max:10'],
            'default_payment_terms' => ['nullable', 'string', 'max:255'],
            'signatory_name' => ['nullable', 'string', 'max:150'],
            'signatory_designation' => ['nullable', 'string', 'max:150'],
            'invoice_footer_notes' => ['nullable', 'string', 'max:1000'],

            'sac_code' => ['nullable', 'string', 'regex:/^[0-9]{4,8}$/'],
            'gst_rate' => ['nullable', 'numeric', 'min:0', 'max:28'],
            'cgst_rate' => ['nullable', 'numeric', 'min:0', 'max:14'],
            'sgst_rate' => ['nullable', 'numeric', 'min:0', 'max:14'],
            'igst_rate' => ['nullable', 'numeric', 'min:0', 'max:28'],
            'tax_treatment' => ['required', 'string', Rule::in(array_keys(PlatformGstSetting::TAX_TREATMENTS))],
            'tax_applicable' => ['required', 'boolean'],
            'tax_effective_from' => ['nullable', 'date'],
            'tax_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'gstin.regex' => 'Enter a valid 15-character Indian GSTIN (e.g., 27ABCDE1234F1Z5).',
            'pin_code.regex' => 'Enter a valid 6-digit Indian PIN code.',
            'financial_year.regex' => 'Financial Year must follow YYYY-YY format (e.g., 2026-27).',
            'sac_code.regex' => 'SAC code must be 4 to 8 digits.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $stateCode = (string) $this->input('state_code', '');
            $state = (string) $this->input('state', '');
            $gstin = (string) $this->input('gstin', '');

            if ($stateCode !== '' && isset(PlatformGstSetting::INDIAN_STATES[$stateCode])) {
                $expectedState = PlatformGstSetting::INDIAN_STATES[$stateCode];
                if (strcasecmp($state, $expectedState) !== 0) {
                    $validator->errors()->add('state', "State must match state code {$stateCode} ({$expectedState}).");
                }

                if (strlen($gstin) >= 2 && substr($gstin, 0, 2) !== $stateCode) {
                    $validator->errors()->add('gstin', "The first two digits of GSTIN must match the selected state code ({$stateCode}).");
                }
            }

            if ($this->boolean('tax_applicable')) {
                $gstRate = $this->input('gst_rate');
                if ($gstRate === null || $gstRate === '') {
                    $validator->errors()->add('gst_rate', 'Applicable GST rate is required when tax applicability is enabled.');

                    return;
                }

                $gst = (float) $gstRate;
                $cgst = $this->input('cgst_rate');
                $sgst = $this->input('sgst_rate');
                $igst = $this->input('igst_rate');

                if ($cgst !== null && $cgst !== '' && $sgst !== null && $sgst !== '') {
                    if (abs(((float) $cgst + (float) $sgst) - $gst) > 0.01) {
                        $validator->errors()->add('cgst_rate', 'CGST + SGST must equal the Applicable GST Rate.');
                    }
                }

                if ($igst !== null && $igst !== '') {
                    if (abs((float) $igst - $gst) > 0.01) {
                        $validator->errors()->add('igst_rate', 'IGST percentage must equal the Applicable GST Rate.');
                    }
                }
            }
        });
    }
}

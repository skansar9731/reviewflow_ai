<x-admin-layout title="Business GST Settings">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Business GST &amp; Invoice Settings</h1>
            <p class="mt-1 text-sm text-slate-600">
                Configure supplier identity, GSTIN, invoice numbering format, and tax parameters for future billing phases.
            </p>
        </div>
        <a href="{{ route('admin.dashboard') }}"
           class="inline-flex w-full shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-xs hover:bg-slate-50 sm:w-auto">
            &larr; Back to Dashboard
        </a>
    </div>

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold">Please fix the highlighted validation errors before saving:</p>
            <p class="mt-0.5 text-xs">{{ $errors->first() }}</p>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.settings.gst.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- 1. Business Details --}}
        <section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-semibold text-slate-900">1. Business Details</h2>
                <p class="mt-0.5 text-xs text-slate-500">Registered supplier details used on future tax invoices.</p>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="legal_business_name" class="block text-xs font-medium text-slate-700">
                        Registered Legal Business Name <span class="text-rose-500">*</span>
                    </label>
                    <input id="legal_business_name" name="legal_business_name" type="text"
                           value="{{ old('legal_business_name', $setting->legal_business_name) }}" required
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('legal_business_name')" />
                </div>

                <div>
                    <label for="trade_name" class="block text-xs font-medium text-slate-700">Trade / Display Name</label>
                    <input id="trade_name" name="trade_name" type="text"
                           value="{{ old('trade_name', $setting->trade_name) }}"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('trade_name')" />
                </div>

                <div class="sm:col-span-2">
                    <label for="registered_address" class="block text-xs font-medium text-slate-700">
                        Registered Business Address <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="registered_address" name="registered_address" rows="2" required
                              class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">{{ old('registered_address', $setting->registered_address) }}</textarea>
                    <x-input-error :messages="$errors->get('registered_address')" />
                </div>

                <div>
                    <label for="business_email" class="block text-xs font-medium text-slate-700">
                        Business Email <span class="text-rose-500">*</span>
                    </label>
                    <input id="business_email" name="business_email" type="email"
                           value="{{ old('business_email', $setting->business_email) }}" required
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('business_email')" />
                </div>

                <div>
                    <label for="business_phone" class="block text-xs font-medium text-slate-700">
                        Business Contact Number <span class="text-rose-500">*</span>
                    </label>
                    <input id="business_phone" name="business_phone" type="text"
                           value="{{ old('business_phone', $setting->business_phone) }}" required
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('business_phone')" />
                </div>

                <div>
                    <label for="country" class="block text-xs font-medium text-slate-700">
                        Country <span class="text-rose-500">*</span>
                    </label>
                    <input id="country" name="country" type="text"
                           value="{{ old('country', $setting->country ?: 'India') }}" required
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('country')" />
                </div>
            </div>
        </section>

        {{-- 2. GST Details --}}
        <section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-semibold text-slate-900">2. GST Details</h2>
                <p class="mt-0.5 text-xs text-slate-500">15-character GSTIN must match the selected State Code.</p>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="gstin" class="block text-xs font-medium text-slate-700">
                        GSTIN <span class="text-rose-500">*</span>
                    </label>
                    <input id="gstin" name="gstin" type="text" maxlength="15"
                           value="{{ old('gstin', $setting->gstin) }}"
                           placeholder="15-character GSTIN" required
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm uppercase text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('gstin')" />
                </div>

                <div>
                    <label for="pin_code" class="block text-xs font-medium text-slate-700">
                        PIN Code <span class="text-rose-500">*</span>
                    </label>
                    <input id="pin_code" name="pin_code" type="text" maxlength="6"
                           value="{{ old('pin_code', $setting->pin_code) }}"
                           placeholder="6-digit PIN" required
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('pin_code')" />
                </div>

                <div>
                    <label for="state_code" class="block text-xs font-medium text-slate-700">
                        State Code <span class="text-rose-500">*</span>
                    </label>
                    <select id="state_code" name="state_code" required
                            class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                        <option value="">Select state code...</option>
                        @foreach ($states as $code => $label)
                            <option value="{{ $code }}" data-state-name="{{ $label }}" @selected(old('state_code', $setting->state_code) === $code)>
                                {{ $code }} — {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('state_code')" />
                </div>

                <div>
                    <label for="state" class="block text-xs font-medium text-slate-700">
                        State <span class="text-rose-500">*</span>
                    </label>
                    <input id="state" name="state" type="text"
                           value="{{ old('state', $setting->state) }}" required
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('state')" />
                </div>
            </div>
        </section>

        {{-- 3. Invoice Configuration --}}
        <section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">3. Invoice Configuration</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Sequential invoice numbering structure per financial year (Phase 2 ready).</p>
                </div>
                <span class="rounded-full bg-indigo-50 px-3 py-1 font-mono text-xs font-semibold text-indigo-700">
                    Sample: {{ $setting->sampleInvoiceNumber() }}
                </span>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="invoice_prefix" class="block text-xs font-medium text-slate-700">
                        Invoice Prefix <span class="text-rose-500">*</span>
                    </label>
                    <input id="invoice_prefix" name="invoice_prefix" type="text" maxlength="20"
                           value="{{ old('invoice_prefix', $setting->invoice_prefix ?: 'GSM') }}" required
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('invoice_prefix')" />
                </div>

                <div>
                    <label for="financial_year" class="block text-xs font-medium text-slate-700">
                        Financial Year (YYYY-YY) <span class="text-rose-500">*</span>
                    </label>
                    <input id="financial_year" name="financial_year" type="text" maxlength="16"
                           value="{{ old('financial_year', $setting->financial_year ?: \App\Models\PlatformGstSetting::suggestedFinancialYear()) }}" required
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('financial_year')" />
                </div>

                <div>
                    <label for="starting_sequence" class="block text-xs font-medium text-slate-700">
                        Starting Sequence <span class="text-rose-500">*</span>
                    </label>
                    <input id="starting_sequence" name="starting_sequence" type="number" min="1" max="999999"
                           value="{{ old('starting_sequence', $setting->starting_sequence ?: 1) }}" required
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('starting_sequence')" />
                </div>

                <div>
                    <label for="number_padding" class="block text-xs font-medium text-slate-700">
                        Number Padding Digits <span class="text-rose-500">*</span>
                    </label>
                    <input id="number_padding" name="number_padding" type="number" min="1" max="8"
                           value="{{ old('number_padding', $setting->number_padding ?: 4) }}" required
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('number_padding')" />
                </div>

                <div>
                    <label for="reset_policy" class="block text-xs font-medium text-slate-700">
                        Numbering Reset Policy <span class="text-rose-500">*</span>
                    </label>
                    <select id="reset_policy" name="reset_policy" required
                            class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                        @foreach ($resetPolicies as $key => $label)
                            <option value="{{ $key }}" @selected(old('reset_policy', $setting->reset_policy) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('reset_policy')" />
                </div>

                <div>
                    <label for="currency" class="block text-xs font-medium text-slate-700">
                        Currency <span class="text-rose-500">*</span>
                    </label>
                    <input id="currency" name="currency" type="text" maxlength="10"
                           value="{{ old('currency', $setting->currency ?: 'INR') }}" required
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('currency')" />
                </div>

                <div>
                    <label for="signatory_name" class="block text-xs font-medium text-slate-700">Authorized Signatory Name</label>
                    <input id="signatory_name" name="signatory_name" type="text"
                           value="{{ old('signatory_name', $setting->signatory_name) }}"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('signatory_name')" />
                </div>

                <div>
                    <label for="signatory_designation" class="block text-xs font-medium text-slate-700">Signatory Designation</label>
                    <input id="signatory_designation" name="signatory_designation" type="text"
                           value="{{ old('signatory_designation', $setting->signatory_designation) }}"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('signatory_designation')" />
                </div>

                <div>
                    <label for="default_payment_terms" class="block text-xs font-medium text-slate-700">Default Payment Terms</label>
                    <input id="default_payment_terms" name="default_payment_terms" type="text"
                           value="{{ old('default_payment_terms', $setting->default_payment_terms) }}"
                           placeholder="e.g., Due upon receipt"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('default_payment_terms')" />
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="invoice_footer_notes" class="block text-xs font-medium text-slate-700">Optional Invoice Footer / Notes</label>
                    <textarea id="invoice_footer_notes" name="invoice_footer_notes" rows="2"
                              class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">{{ old('invoice_footer_notes', $setting->invoice_footer_notes) }}</textarea>
                    <x-input-error :messages="$errors->get('invoice_footer_notes')" />
                </div>
            </div>
        </section>

        {{-- 4. Tax Configuration --}}
        <section class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-semibold text-slate-900">4. GST Tax Configuration</h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Configure SAC code, GST rates, and place-of-supply treatment after confirmation with your Chartered Accountant (CA).
                </p>
            </div>

            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                No default GST rate or CGST/SGST/IGST split is assumed. Enter verified rates only after CA confirmation. No tax invoices are issued in Phase 1.
            </div>

            <div class="mt-4">
                <label class="inline-flex items-center gap-2.5 text-sm font-medium text-slate-800">
                    <input type="hidden" name="tax_applicable" value="0">
                    <input type="checkbox" name="tax_applicable" value="1"
                           @checked(old('tax_applicable', $setting->tax_applicable))
                           class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    GST Tax Applicable on SaaS Subscription Invoices
                </label>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="sac_code" class="block text-xs font-medium text-slate-700">SAC Code</label>
                    <input id="sac_code" name="sac_code" type="text" maxlength="20"
                           value="{{ old('sac_code', $setting->sac_code) }}"
                           placeholder="e.g., 998314 (after CA review)"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('sac_code')" />
                </div>

                <div>
                    <label for="gst_rate" class="block text-xs font-medium text-slate-700">Applicable GST Rate (%)</label>
                    <input id="gst_rate" name="gst_rate" type="number" step="0.01" min="0" max="28"
                           value="{{ old('gst_rate', $setting->gst_rate) }}"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('gst_rate')" />
                </div>

                <div>
                    <label for="tax_effective_from" class="block text-xs font-medium text-slate-700">Effective Date</label>
                    <input id="tax_effective_from" name="tax_effective_from" type="date"
                           value="{{ old('tax_effective_from', $setting->tax_effective_from?->toDateString()) }}"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('tax_effective_from')" />
                </div>

                <div>
                    <label for="cgst_rate" class="block text-xs font-medium text-slate-700">CGST (%)</label>
                    <input id="cgst_rate" name="cgst_rate" type="number" step="0.01" min="0" max="14"
                           value="{{ old('cgst_rate', $setting->cgst_rate) }}"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('cgst_rate')" />
                </div>

                <div>
                    <label for="sgst_rate" class="block text-xs font-medium text-slate-700">SGST (%)</label>
                    <input id="sgst_rate" name="sgst_rate" type="number" step="0.01" min="0" max="14"
                           value="{{ old('sgst_rate', $setting->sgst_rate) }}"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('sgst_rate')" />
                </div>

                <div>
                    <label for="igst_rate" class="block text-xs font-medium text-slate-700">IGST (%)</label>
                    <input id="igst_rate" name="igst_rate" type="number" step="0.01" min="0" max="28"
                           value="{{ old('igst_rate', $setting->igst_rate) }}"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('igst_rate')" />
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="tax_treatment" class="block text-xs font-medium text-slate-700">
                        Tax Treatment / Place of Supply Policy <span class="text-rose-500">*</span>
                    </label>
                    <select id="tax_treatment" name="tax_treatment" required
                            class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                        @foreach ($taxTreatments as $key => $label)
                            <option value="{{ $key }}" @selected(old('tax_treatment', $setting->tax_treatment) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('tax_treatment')" />
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="tax_notes" class="block text-xs font-medium text-slate-700">Tax / CA Confirmation Notes</label>
                    <textarea id="tax_notes" name="tax_notes" rows="2"
                              class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">{{ old('tax_notes', $setting->tax_notes) }}</textarea>
                    <x-input-error :messages="$errors->get('tax_notes')" />
                </div>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.dashboard') }}"
               class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Cancel
            </a>
            <button type="submit"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                Save GST &amp; Invoice Settings
            </button>
        </div>
    </form>

    <script>
        document.getElementById('state_code')?.addEventListener('change', function () {
            const selected = this.options[this.selectedIndex];
            const stateName = selected?.getAttribute('data-state-name') || '';
            const stateInput = document.getElementById('state');
            if (stateInput && stateName) {
                stateInput.value = stateName;
            }
        });
    </script>
</x-admin-layout>

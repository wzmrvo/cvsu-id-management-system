<?php

namespace App\Http\Requests\Student;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;

class StoreApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStudent() ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $corSetting = Setting::getValue('cor_required', ['enabled' => false]);
        $corRequired = (bool) ($corSetting['enabled'] ?? false);

        return [
            'type' => ['required', 'in:new,replacement'],
            'student_number' => ['required', 'string', 'max:32'],
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'program' => ['required', 'string', 'max:180'],
            'year_level' => ['nullable', 'string', 'max:32'],
            'sex' => ['required', 'in:Male,Female'],
            'blood_type' => ['required', 'string', 'max:16'],
            'province' => ['required', 'string', 'max:120'],
            'city_municipality' => ['required', 'string', 'max:120'],
            'barangay' => ['required', 'string', 'max:120'],
            'street_address' => ['required', 'string', 'max:255'],
            'guardian_name' => ['required', 'string', 'max:120'],
            'guardian_contact' => ['required', 'string', 'max:32'],
            'cashier_or_number' => ['nullable', 'required_if:type,replacement', 'string', 'max:64'],
            'claiming_slot_id' => ['required', 'integer', 'exists:claiming_slots,id'],
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'enhanced_photo_data' => ['nullable', 'string'],
            'signature_file' => ['nullable', 'required_without:signature_data', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'signature_data' => ['nullable', 'required_without:signature_file', 'string'],
            'affidavit' => ['nullable', 'required_if:type,replacement', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'cor' => [$corRequired ? 'required_if:type,new' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'agree' => ['accepted'],
            'consents.id_application_processing' => ['required', 'accepted'],
            'consents.photo_and_signature_processing' => ['required', 'accepted'],
            'consents.enrollment_data_verification' => ['required', 'accepted'],
            'consents.guardian_information' => ['required', 'accepted'],
            'consents.claiming_and_printing' => ['required', 'accepted'],
            'consents.lost_id_affidavit' => ['exclude_unless:type,replacement', 'required_if:type,replacement', 'accepted'],
            'consents.photo_enhancement_external_tool' => ['nullable', 'boolean'],
            'consent_documents' => ['nullable', 'array'],
        ];
    }
}

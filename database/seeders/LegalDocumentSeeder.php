<?php

namespace Database\Seeders;

use App\Enums\LegalDocumentType;
use App\Models\LegalDocument;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LegalDocumentSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'legal.controller_name' => ['value' => 'Cavite State University'],
            'legal.office_name' => ['value' => 'Office of the University Registrar – ID Processing Desk'],
            'legal.address' => ['value' => 'Cavite State University Main Campus, Indang, Cavite 4122, Philippines'],
            'legal.dpo_name' => ['value' => 'Data Protection Officer, Cavite State University'],
            'legal.dpo_email' => ['value' => 'dpo@cvsu.edu.ph'],
            'legal.dpo_phone' => ['value' => 'registrarmain@cvsu.edu.ph'],
            'legal.retention_photos_days' => ['value' => 'Retained in accordance with University Registrar records policy'],
            'legal.retention_records_note' => ['value' => 'Retained for the duration of student enrollment and applicable University records retention schedules'],
            'legal.hosting_location' => ['value' => 'Secured digital databases managed by the University Registrar and CvSU ICT Office'],
            'legal.email_provider' => ['value' => 'Cavite State University Institutional Email (@cvsu.edu.ph)'],
            'legal.sms_provider' => ['value' => 'Not active (optional)'],
            'legal.reviewed' => ['value' => true],
            'legal.cookie_banner_mode' => ['value' => 'notice'],
            'legal.dsr_due_days' => ['value' => '15'],
            'legal.lost_id_fee_note' => ['value' => 'Standard University ID replacement fee payable at the University Cashier'],
        ];

        foreach ($settings as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $documents = [
            [
                'type' => LegalDocumentType::PrivacyPolicy,
                'version' => '1.0.0',
                'title' => 'Privacy Policy — CvSU Student ID Portal',
                'summary' => 'The short version: Cavite State University collects only the student, emergency contact, photo, and signature details needed to verify your identity, print your CvSU Student ID, and notify you about your claiming schedule.',
                'body' => $this->privacyBody(),
            ],
            [
                'type' => LegalDocumentType::Terms,
                'version' => '1.0.0',
                'title' => 'Terms and Conditions — CvSU Student ID Portal',
                'summary' => 'The short version: Provide accurate information and a genuine photo of yourself, keep your @cvsu.edu.ph account secure, and follow Office of the University Registrar verification and claiming rules.',
                'body' => $this->termsBody(),
            ],
            [
                'type' => LegalDocumentType::CookiePolicy,
                'version' => '1.0.0',
                'title' => 'Cookie Policy — CvSU Student ID Portal',
                'summary' => 'The short version: This portal uses only strictly necessary cookies to keep you signed in and protect forms; no analytics or advertising cookies are used.',
                'body' => $this->cookieBody(),
            ],
        ];

        foreach ($documents as $doc) {
            $existing = LegalDocument::query()
                ->where('type', $doc['type']->value)
                ->where('version', $doc['version'])
                ->where('locale', 'en')
                ->first();

            if ($existing !== null) {
                DB::table('legal_documents')
                    ->where('id', $existing->id)
                    ->update([
                        'title' => $doc['title'],
                        'summary' => $doc['summary'],
                        'body' => $doc['body'],
                    ]);
            } else {
                LegalDocument::query()->create([
                    'type' => $doc['type']->value,
                    'version' => $doc['version'],
                    'locale' => 'en',
                    'title' => $doc['title'],
                    'summary' => $doc['summary'],
                    'body' => $doc['body'],
                    'is_material' => false,
                    'effective_at' => now(),
                    'is_current' => true,
                ]);
            }
        }
    }

    private function privacyBody(): string
    {
        return <<<'MD'
## 1. Who We Are
This system is operated by **{{controller_name}}** through the **{{office_name}}** located at **{{address}}** ("we", "our", or "the University") in compliance with Republic Act No. 10173 (Data Privacy Act of 2012).

For questions, concerns, or requests regarding your personal data, contact our Data Protection Officer (DPO):
- **DPO Office:** {{dpo_name}}
- **DPO Email:** {{dpo_email}}
- **Registrar Contact:** {{dpo_phone}}

## 2. What Personal Data We Collect
We collect only the information needed to verify your enrollment, process your application, and issue your CvSU Student ID:
- **Account details:** full name, official `@cvsu.edu.ph` email address, student or employee number, and encrypted password.
- **Application & ID details:** student number, name, academic program, sex, blood type, home address (province, city/municipality, barangay, street/house address), and University Cashier Official Receipt (OR) number for Lost ID replacements.
- **Emergency / Guardian contact:** guardian's name and contact number (printed on the back of your ID).
- **Documents & biometrics:** 1×1 ID photo, e-signature, Certificate of Registration (when required), Affidavit of Loss (for Lost ID), and face-to-face photo/signature captured at the claiming desk.
- **System & security records:** claiming reference numbers, application status history, IP address, browser user-agent, and email delivery logs (status and timestamps only).

## 3. Where Your Information Comes From
1. Directly from you when you register, apply, or upload documents.
2. From Cavite State University's official enrollment records managed by the Office of the University Registrar.
3. From authorized Registrar / ID Personnel during verification, claiming, and card printing.

## 4. Why We Use It and Lawful Basis
- **Identity verification and ID card issuance:** processed for legitimate academic, administrative, and student-identification purposes.
- **Enrollment comparison:** checks your form entries against official Registrar enrollment records to prevent errors and impersonation.
- **Guardian emergency contact:** processed with your consent and confirmation that the named person agreed to be listed.
- **Service notifications:** transactional emails sent to your `@cvsu.edu.ph` account to inform you of approvals, corrections, and claiming schedules.
- **Security & audit logging:** protects against unauthorized access and keeps an accurate record of ID issuance.

## 5. Who Can See Your Data
- **Authorized Registrar / ID Personnel** and **System Administrators** (for verification, printing, and system security).
- **Not other students:** students can only view their own profile, application, notifications, and privacy records.

## 6. Who We Share Data With
Personal data is kept confidential and shared only as necessary for ID issuance or when permitted by law:
- **Storage & Infrastructure:** {{hosting_location}}
- **Email Delivery:** {{email_provider}} (receives your `@cvsu.edu.ph` address and non-sensitive status message only; never your address, guardian, photos, or documents).
- **SMS Provider:** {{sms_provider}}
- **Optional External AI Tool (Google Gemini):** This portal does **not** send your photo to Google Gemini automatically. If you choose to click "Open Gemini (Free)" yourself, you are sending your photo outside this system under Google's own terms. Your original photo stays inside this portal.

## 7. How Long We Keep Your Data
- **Uploaded photos, signatures, COR, and affidavits:** {{retention_photos_days}}
- **Application, claim, print, and audit records:** {{retention_records_note}}

## 8. How We Protect Your Data
- Sensitive fields (street address, guardian name, guardian contact) are encrypted in the database.
- Uploaded photos, signatures, CORs, and affidavits are stored on a private, non-public disk and served only to authorized users.
- Every review, spot edit, print job, consent, and data request is recorded in a hash-chained audit log.

## 9. Your Rights Under the Data Privacy Act
You have the right to:
- **Be informed** about how your data is used;
- **Access** your personal data and **download a copy** from your Profile ("My privacy");
- **Rectify / correct** inaccurate data;
- **Object** or **withdraw optional consent** at any time;
- **Request erasure or blocking** where allowed by law (records required for identity issuance, audit, and university duties may be retained per University policy);
- **File a complaint** with our Data Protection Officer (**{{dpo_email}}**) or with the National Privacy Commission (NPC).

## 10. Minors and Guardian Consent
For students under 18 years of age, emergency contact details and ID processing follow Cavite State University's enrollment and guardian consent policies under the Office of the University Registrar and the Data Protection Officer.

## 11. Automated Processing
The system automatically compares your entries with imported enrollment records to flag mismatches, but **a human Registrar staff member reviews and decides every application**.

## 12. Changes and Contact
Material changes to this Privacy Policy require your fresh acknowledgment at sign-in. Contact **{{dpo_email}}** for privacy questions or **{{dpo_phone}}** for Registrar inquiries.
MD;
    }

    private function termsBody(): string
    {
        return <<<'MD'
## 1. Purpose and Eligibility
This portal is for bonafide Cavite State University (CvSU) students applying for or replacing an official Student ID, and for authorized Registrar / ID Personnel and System Administrators.

## 2. Accurate Information & True Identity
You must provide accurate information and upload a recent, genuine photo of yourself. You must not impersonate another person, upload another person's photo or documents, or falsify an Affidavit of Loss or Official Receipt number.

## 3. Account Security
Keep your `@cvsu.edu.ph` account credentials confidential. You are responsible for actions taken under your signed-in account. Notify **{{office_name}}** (**{{dpo_phone}}**) immediately if you suspect unauthorized access.

## 4. How the Application & Claiming Process Works
- **Registrar review:** Submitting an application does not guarantee immediate approval; the Office of the University Registrar makes the final verification decision.
- **Provisional slot hold:** A claiming slot chosen during Step 5 is a provisional hold and is confirmed with a claiming reference number only after Registrar approval.
- **Personal claiming reference:** Your claiming reference and QR code are personal to you and valid only for your assigned date and session.
- **Missed appointments:** Missed claiming slots follow the reschedule limit configured by the Office of the University Registrar.

## 5. Acceptable Use
You agree not to scrape, probe, bypass access controls, or attempt to view another user's records. Misuse may result in account suspension and referral to University disciplinary authorities.

## 6. Staff Duties and Confidentiality
Registrar / ID Personnel and System Administrators must handle student personal data strictly for official ID processing, must not download or share records outside authorized workflows, and must accept the confidentiality acknowledgment before using staff tools.

## 7. Fees (Lost ID Replacement)
No online payment is processed inside this portal. Lost ID replacement fees (**{{lost_id_fee_note}}**) are paid directly at the University Cashier, and only the Official Receipt (OR) number is recorded here.

## 8. Intellectual Property & Availability
The Cavite State University name, seal, and logo belong exclusively to Cavite State University. Service availability is maintained by the University Registrar and ICT Office, subject to scheduled maintenance and campus operations.

## 9. Suspension, Changes, and Contact
Accounts that violate these Terms may be suspended. These Terms are governed by the laws of the Republic of the Philippines and Cavite State University policies. For assistance, contact **{{office_name}}** at **{{address}}** (**{{dpo_phone}}**) or **{{dpo_email}}**.
MD;
    }

    private function cookieBody(): string
    {
        return <<<'MD'
## 1. What Cookies Are
Cookies are small text files stored by your web browser when you visit a website. They help keep you signed in and protect forms against unauthorized submissions.

## 2. Cookies Actually Set by This Portal
The table below is generated directly from the portal's active configuration. **This portal sets only strictly necessary cookies and does not use analytics, advertising, or social tracking cookies.**

{{cookie_table}}

## 3. Browser Storage (`localStorage`)
We store only two non-sensitive UI preferences in your browser's `localStorage`:
- `cvsu-sidebar`: remembers whether your navigation sidebar is collapsed.
- `cvsu_cookie_notice_dismissed`: remembers that you dismissed the informational cookie notice.

## 4. Managing or Clearing Cookies
You can clear or block cookies in your browser settings at any time. Blocking the session or CSRF (`XSRF-TOKEN`) cookies will prevent you from signing in or submitting forms.

## 5. Contact
For questions about cookies or data privacy, contact Cavite State University's Data Protection Officer at **{{dpo_email}}**.
MD;
    }
}

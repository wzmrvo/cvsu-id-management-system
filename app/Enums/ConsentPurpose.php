<?php

namespace App\Enums;

enum ConsentPurpose: string
{
    case AccountRegistration = 'account_registration';
    case IdApplicationProcessing = 'id_application_processing';
    case PhotoAndSignatureProcessing = 'photo_and_signature_processing';
    case GuardianInformation = 'guardian_information';
    case EnrollmentDataVerification = 'enrollment_data_verification';
    case EmailNotifications = 'email_notifications';
    case SmsNotifications = 'sms_notifications';
    case PhotoEnhancementExternalTool = 'photo_enhancement_external_tool';
    case ClaimingAndPrinting = 'claiming_and_printing';
    case AcceptableUse = 'acceptable_use';
    case LostIdAffidavit = 'lost_id_affidavit';
    case IdentityDeclaration = 'identity_declaration';

    public function label(): string
    {
        return match ($this) {
            self::AccountRegistration => 'Account Registration & Terms',
            self::IdApplicationProcessing => 'ID Application Processing',
            self::PhotoAndSignatureProcessing => 'Photo, Signature & Document Processing',
            self::GuardianInformation => 'Guardian Emergency Contact',
            self::EnrollmentDataVerification => 'Enrollment Record Comparison',
            self::EmailNotifications => 'Service Email Notifications',
            self::SmsNotifications => 'SMS Claiming Reminders',
            self::PhotoEnhancementExternalTool => 'Optional External Gemini Photo Tool',
            self::ClaimingAndPrinting => 'Claiming Desk Photo, Signature & Printing',
            self::AcceptableUse => 'Staff Confidentiality & Acceptable Use',
            self::LostIdAffidavit => 'Lost ID Affidavit & Cashier OR Processing',
            self::IdentityDeclaration => 'Student Identity & Record Declaration',
        };
    }

    public function checkboxText(): string
    {
        return match ($this) {
            self::AccountRegistration => 'I have read and agree to the Privacy Policy and Terms and Conditions for creating my CvSU ID Portal account.',
            self::IdApplicationProcessing => 'I consent to the processing of my student and ID application details to verify my identity and produce my CvSU Student ID.',
            self::PhotoAndSignatureProcessing => 'I consent to the processing of my uploaded 1x1 photo, e-signature, and supporting documents for identity verification and ID card printing.',
            self::GuardianInformation => 'I confirm that the guardian I named agreed to be my emergency contact, and I consent to printing their name and contact number on my ID.',
            self::EnrollmentDataVerification => 'I consent to comparing the details I entered against the university enrollment record imported by the Registrar.',
            self::EmailNotifications => 'Send me essential service email updates about my ID application status and claiming schedule.',
            self::SmsNotifications => 'Optional: Send SMS reminders for my claiming schedule.',
            self::PhotoEnhancementExternalTool => 'Optional: I understand Google Gemini is an external service outside this system, I will review Google’s terms before uploading my photo there, and my original photo stays in this system.',
            self::ClaimingAndPrinting => 'I acknowledge that my claiming reference is personal and consent to desk verification, face-to-face photo/signature capture if needed, and ID card printing.',
            self::AcceptableUse => 'I acknowledge my duty of confidentiality and acceptable use when handling student personal data in the Registrar / Admin workspace.',
            self::LostIdAffidavit => 'I consent to the processing of my Affidavit of Loss and Cashier Official Receipt (OR) number for Lost ID replacement (payment is made at the Cashier outside this system).',
            self::IdentityDeclaration => 'I confirm that all information I entered is true and matches my CvSU records.',
        };
    }

    public function tooltipText(): string
    {
        return match ($this) {
            self::AccountRegistration => 'When you tick this box, you allow CvSU to create your portal account and process your sign-in data under the Privacy Policy and Terms.',
            self::IdApplicationProcessing => 'When you tick this box, you allow the Registrar and ID staff to review your application details and print your student ID card.',
            self::PhotoAndSignatureProcessing => 'When you tick this box, you allow your uploaded photo, signature, and documents to be stored privately and printed on your ID.',
            self::GuardianInformation => 'When you tick this box, you confirm your guardian knows they are listed as your emergency contact on the back of your ID.',
            self::EnrollmentDataVerification => 'When you tick this box, you allow the system to check your form entries against the Registrar’s official enrollment CSV.',
            self::EmailNotifications => 'When you tick this box, the system sends transactional status and claiming emails to your CvSU email address.',
            self::SmsNotifications => 'Optional: allows SMS claiming reminders if SMS is enabled by the university.',
            self::PhotoEnhancementExternalTool => 'Optional: confirms you understand opening Gemini sends your photo to Google outside this portal by your own choice.',
            self::ClaimingAndPrinting => 'When you tick this box, you allow desk verification, face-to-face capture if needed, and printing on the HID FARGO printer.',
            self::AcceptableUse => 'When you tick this box, you agree not to misuse, export without authorization, or share student personal data.',
            self::LostIdAffidavit => 'When you tick this box, you allow the Registrar to verify your Affidavit of Loss and Cashier OR number for ID replacement.',
            self::IdentityDeclaration => 'When you tick this box, you confirm your name, student number, and student classification match your official CvSU records.',
        };
    }

    public function documentType(): LegalDocumentType
    {
        return match ($this) {
            self::AccountRegistration,
            self::AcceptableUse => LegalDocumentType::Terms,
            default => LegalDocumentType::PrivacyPolicy,
        };
    }

    public function isRequiredByDefault(): bool
    {
        return ! in_array($this, [
            self::EmailNotifications,
            self::SmsNotifications,
            self::PhotoEnhancementExternalTool,
        ], true);
    }

    public function textHash(): string
    {
        return hash('sha256', $this->checkboxText());
    }
}

<?php

namespace App\Enums;

enum DocumentType: string
{
    case CertificateOfRegistration = 'certificate_of_registration';
    case AffidavitOfLoss = 'affidavit_of_loss';
    case PhotoSubmitted = 'photo_submitted';
    case PhotoEnhanced = 'photo_enhanced';
    case PhotoFaceToFace = 'photo_face_to_face';
    case Signature = 'signature';
    case SignatorySignature = 'signatory_signature';
}

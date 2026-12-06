import Alpine from 'alpinejs';
import { getBlockedReason, getClaimingBatchesForDate, getMinimumClaimingDate, getScheduleConfig, isDateBlocked } from './claiming-schedule.js';
import {
    createSquarePhotoPreview,
    getSquareCrop,
    PHOTO_OUTPUT_SIZE,
    STAFF_PHOTO_PROMPT,
} from './photo-preparation.js';
import { getSignatureFileError } from './signature-preparation.js';

window.Alpine = Alpine;
window.claimingSchedule = {
    getBlockedReason,
    getClaimingBatchesForDate,
    getMinimumClaimingDate,
    getScheduleConfig,
    isDateBlocked,
};
window.photoPreparation = {
    createSquarePhotoPreview,
    getSquareCrop,
    outputSize: PHOTO_OUTPUT_SIZE,
    staffPrompt: STAFF_PHOTO_PROMPT,
};
window.signaturePreparation = {
    getSignatureFileError,
};

Alpine.start();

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

// Ensure focused form fields scroll cleanly above soft keyboards / sticky bars on mobile
document.addEventListener('focusin', (event) => {
    const el = event.target;
    if (!el || !['INPUT', 'SELECT', 'TEXTAREA'].includes(el.tagName)) return;
    if (window.innerWidth > 768) return;
    window.setTimeout(() => {
        try {
            el.scrollIntoView({ block: 'center', behavior: 'smooth' });
        } catch (e) {}
    }, 180);
});

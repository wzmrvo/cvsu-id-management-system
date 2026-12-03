import Alpine from 'alpinejs';
import { getClaimingBatchesForDate, getMinimumClaimingDate } from './claiming-schedule.js';

window.Alpine = Alpine;
window.claimingSchedule = {
    getClaimingBatchesForDate,
    getMinimumClaimingDate,
};

Alpine.start();

const transitions = {
    Draft: ['Submitted'],
    Submitted: ['Under review', 'Missed'],
    'Under review': ['Approved', 'Returned for correction', 'Rejected', 'Missed'],
    'Returned for correction': ['Submitted', 'Missed'],
    Approved: ['Claimed', 'Missed'],
    Missed: ['Submitted', 'Approved'],
};

export function canTransition(fromStatus, toStatus) {
    return transitions[fromStatus]?.includes(toStatus) ?? false;
}

export function minimumBookingDate(now, leadDays) {
    const minimum = new Date(now);
    minimum.setHours(12, 0, 0, 0);
    minimum.setDate(minimum.getDate() + Number(leadDays));
    return [
        minimum.getFullYear(),
        String(minimum.getMonth() + 1).padStart(2, '0'),
        String(minimum.getDate()).padStart(2, '0'),
    ].join('-');
}

export function isSlotAvailable(bookedCount, capacity) {
    return Number(bookedCount) < Number(capacity);
}

export function canClaim(comparison, requiresOverride, overrideReason) {
    if (comparison !== 'match') return false;
    if (requiresOverride && !String(overrideReason || '').trim()) return false;
    return true;
}

export function canReschedule(status, reschedules, rescheduleLimit, chosenDate, today, deadlineDays) {
    if (!['Missed', 'Approved'].includes(status)) return false;
    if (reschedules >= rescheduleLimit) return false;
    const minimumAllowedDate = new Date(today);
    minimumAllowedDate.setDate(minimumAllowedDate.getDate() + deadlineDays);
    if (status === 'Approved' && new Date(chosenDate) < minimumAllowedDate) return false;
    return true;
}

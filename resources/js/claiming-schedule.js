const DAY_IN_MILLISECONDS = 24 * 60 * 60 * 1000;

const DEFAULT_CONFIG = {
    amLimit: 60,
    pmLimit: 60,
    blockWeekends: true,
    blockedDates: ['2026-12-08', '2026-12-25', '2026-12-30', '2026-12-31'],
};

export function getScheduleConfig() {
    try {
        const stored = JSON.parse(localStorage.getItem('cvsu_schedule_config') || 'null');
        if (stored && typeof stored === 'object') {
            return {
                amLimit: Number(stored.amLimit) > 0 ? Number(stored.amLimit) : 60,
                pmLimit: Number(stored.pmLimit) > 0 ? Number(stored.pmLimit) : 60,
                blockWeekends: stored.blockWeekends !== undefined ? Boolean(stored.blockWeekends) : true,
                blockedDates: Array.isArray(stored.blockedDates) ? stored.blockedDates : DEFAULT_CONFIG.blockedDates,
            };
        }
    } catch (e) {}

    return DEFAULT_CONFIG;
}

export function getMinimumClaimingDate(today = new Date()) {
    if (!(today instanceof Date) || Number.isNaN(today.getTime())) {
        throw new TypeError('A valid date is required.');
    }

    const minimumDate = new Date(today.getFullYear(), today.getMonth(), today.getDate() + 2);
    const year = minimumDate.getFullYear();
    const month = String(minimumDate.getMonth() + 1).padStart(2, '0');
    const day = String(minimumDate.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

export function isDateBlocked(date, today = new Date()) {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(date);
    if (!match) {
        return true;
    }

    const [, year, month, day] = match.map(Number);
    const selectedDate = new Date(year, month - 1, day);
    if (
        selectedDate.getFullYear() !== year ||
        selectedDate.getMonth() !== month - 1 ||
        selectedDate.getDate() !== day
    ) {
        return true;
    }

    if (date < getMinimumClaimingDate(today)) {
        return true;
    }

    const config = getScheduleConfig();
    const dow = selectedDate.getDay();
    if (config.blockWeekends && (dow === 0 || dow === 6)) {
        return true;
    }

    return config.blockedDates.includes(date);
}

export function getClaimingBatchesForDate(date, today = new Date()) {
    if (isDateBlocked(date, today)) {
        return [];
    }

    const [, year, month, day] = /^(\d{4})-(\d{2})-(\d{2})$/.exec(date).map(Number);
    const selectedDate = new Date(Date.UTC(year, month - 1, day));
    const dayNumber = Math.floor(selectedDate.getTime() / DAY_IN_MILLISECONDS);
    const config = getScheduleConfig();

    const batches = [
        { id: 'AM', label: 'AM Session', time: '8:00 AM – 12:00 PM', capacity: config.amLimit },
        { id: 'PM', label: 'PM Session', time: '1:00 PM – 5:00 PM', capacity: config.pmLimit },
    ];

    return batches.map((batch, index) => {
        const used = (dayNumber * 7 + index * 19) % Math.max(1, Math.floor(batch.capacity * 0.65));
        return {
            ...batch,
            remaining: Math.max(0, batch.capacity - used),
        };
    });
}

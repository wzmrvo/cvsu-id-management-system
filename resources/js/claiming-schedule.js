const DAY_IN_MILLISECONDS = 24 * 60 * 60 * 1000;

const CLAIMING_BATCHES = [
    { id: 'AM-01', time: '8:00–10:00 AM' },
    { id: 'AM-02', time: '10:00 AM–12:00 PM' },
    { id: 'PM-01', time: '1:00–3:00 PM' },
];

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

export function getClaimingBatchesForDate(date, today = new Date()) {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(date);

    if (!match) {
        return [];
    }

    const [, year, month, day] = match.map(Number);
    const selectedDate = new Date(Date.UTC(year, month - 1, day));

    if (
        selectedDate.getUTCFullYear() !== year ||
        selectedDate.getUTCMonth() !== month - 1 ||
        selectedDate.getUTCDate() !== day
    ) {
        return [];
    }

    if (date < getMinimumClaimingDate(today)) {
        return [];
    }

    const dayNumber = selectedDate.getTime() / DAY_IN_MILLISECONDS;

    return CLAIMING_BATCHES.map((batch, index) => ({
        ...batch,
        capacity: 40,
        remaining: (dayNumber + index * 13) % 41,
    }));
}

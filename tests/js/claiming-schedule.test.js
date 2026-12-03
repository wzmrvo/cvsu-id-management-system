import assert from 'node:assert/strict';
import test from 'node:test';
import {
    getClaimingBatchesForDate,
    getMinimumClaimingDate,
} from '../../resources/js/claiming-schedule.js';

test('sets the minimum claiming date two local calendar days ahead', () => {
    const minimumDate = getMinimumClaimingDate(new Date(2026, 11, 31, 12));

    assert.equal(minimumDate, '2027-01-02');
});

test('returns date-specific capacity and zero availability for full batches', () => {
    const today = new Date(2026, 11, 3, 12);
    const batches = getClaimingBatchesForDate('2026-12-15', today);

    assert.deepEqual(batches, [
        { id: 'AM-01', time: '8:00–10:00 AM', capacity: 40, remaining: 15 },
        { id: 'AM-02', time: '10:00 AM–12:00 PM', capacity: 40, remaining: 28 },
        { id: 'PM-01', time: '1:00–3:00 PM', capacity: 40, remaining: 0 },
    ]);
    assert.notDeepEqual(
        getClaimingBatchesForDate('2026-12-16', today).map((batch) => batch.remaining),
        batches.map((batch) => batch.remaining),
    );
});

test('does not show availability before the two-day minimum', () => {
    const batches = getClaimingBatchesForDate('2026-12-04', new Date(2026, 11, 3, 12));

    assert.deepEqual(batches, []);
});

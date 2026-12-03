import test from 'node:test';
import assert from 'node:assert/strict';
import {
    canTransition,
    minimumBookingDate,
    isSlotAvailable,
    canClaim,
    canReschedule,
} from './prototype-rules.js';

test('draft applications can only submit', () => {
    assert.equal(canTransition('Draft', 'Submitted'), true);
    assert.equal(canTransition('Draft', 'Approved'), false);
});

test('claiming requires the approved status', () => {
    assert.equal(canTransition('Approved', 'Claimed'), true);
    assert.equal(canTransition('Rejected', 'Claimed'), false);
});

test('minimum booking date respects lead time', () => {
    const minimum = minimumBookingDate(new Date('2026-12-03T12:00:00'), 2);
    assert.equal(minimum, '2026-12-05');
});

test('full slots are unavailable', () => {
    assert.equal(isSlotAvailable(15, 16), true);
    assert.equal(isSlotAvailable(16, 16), false);
});

test('claiming requires a match and valid override', () => {
    assert.equal(canClaim('match', true, 'Student left early'), true);
    assert.equal(canClaim('mismatch', true, 'Student left early'), false);
    assert.equal(canClaim('match', false, ''), true);
    assert.equal(canClaim('match', true, ''), false);
});

test('rescheduling enforces remaining count and deadline', () => {
    assert.equal(canReschedule('Missed', 1, 2, new Date('2026-12-05'), new Date('2026-12-05'), 2), true);
    assert.equal(canReschedule('Missed', 2, 2, new Date('2026-12-05'), new Date('2026-12-05'), 2), false);
    assert.equal(canReschedule('Approved', 0, 2, new Date('2026-12-03'), new Date('2026-12-05'), 1), false);
});

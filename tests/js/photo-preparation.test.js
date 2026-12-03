import assert from 'node:assert/strict';
import test from 'node:test';
import { getSquareCrop } from '../../resources/js/photo-preparation.js';

test('center-crops a portrait photo to a square', () => {
    assert.deepEqual(getSquareCrop(640, 960), { x: 0, y: 160, size: 640 });
});

test('center-crops a landscape photo to a square', () => {
    assert.deepEqual(getSquareCrop(960, 640), { x: 160, y: 0, size: 640 });
});

test('rejects photos too small for the 300-pixel output', () => {
    assert.equal(getSquareCrop(299, 500), null);
});

import assert from 'node:assert/strict';
import test from 'node:test';
import { getSignatureFileError } from '../../resources/js/signature-preparation.js';

test('accepts JPG and PNG signature images up to 2 MB', () => {
    assert.equal(getSignatureFileError({ type: 'image/jpeg', size: 2 * 1024 * 1024 }), null);
    assert.equal(getSignatureFileError({ type: 'image/png', size: 1024 }), null);
});

test('rejects signature files that are not JPG or PNG images', () => {
    assert.equal(
        getSignatureFileError({ type: 'image/gif', size: 1024 }),
        'Choose a JPG or PNG image.',
    );
});

test('rejects signature images larger than 2 MB', () => {
    assert.equal(
        getSignatureFileError({ type: 'image/png', size: 2 * 1024 * 1024 + 1 }),
        'Choose an image no larger than 2 MB.',
    );
});

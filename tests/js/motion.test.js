import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import test from 'node:test';

const root = new URL('../../', import.meta.url);

test('shared motion utilities include keyboard-safe focus and reduced-motion support', async () => {
    const css = await readFile(new URL('resources/css/app.css', root), 'utf8');
    const button = await readFile(
        new URL('resources/views/components/ui/button.blade.php', root),
        'utf8',
    );

    assert.match(css, /prefers-reduced-motion:\s*reduce/);
    assert.match(css, /scroll-behavior:\s*auto/);
    assert.match(button, /active:scale-/);
});

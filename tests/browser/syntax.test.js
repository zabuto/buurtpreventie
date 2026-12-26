// The newest engines in CI accept syntax that the oldest supported browser refuses, and there a script with one unknown
// character does not run at all. Safari 15.0 reads ES2021; the notices for a browser that runs none of it are ES5.
import assert from 'node:assert/strict';
import { readdirSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { test } from 'node:test';
import { parse } from 'acorn';

const frontend = path.resolve(import.meta.dirname, '../../frontend');
const scripts = readdirSync(frontend, { recursive: true }).filter((file) => file.endsWith('.js')).sort();

test('the frontend has scripts to check', () => {
    assert.ok(scripts.includes(path.join('js', 'main.js')));
});

test('syntax-check.js stops a browser that does not read ES2021', () => {
    const source = readFileSync(path.join(frontend, 'syntax-check.js'), 'utf8');

    assert.throws(() => parse(source, { ecmaVersion: 2020, sourceType: 'script' }), SyntaxError);
});

for (const script of scripts) {
    const isNotice = ['load-failure.js', 'unsupported.js'].includes(script);

    test(`${script} is ${isNotice ? 'ES5' : 'ES2021'}`, () => {
        const source = readFileSync(path.join(frontend, script), 'utf8');

        assert.doesNotThrow(() => parse(source, {
            ecmaVersion: isNotice ? 5 : 2021,
            sourceType: isNotice ? 'script' : 'module',
        }));
    });
}

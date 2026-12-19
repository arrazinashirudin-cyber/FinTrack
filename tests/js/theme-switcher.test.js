import test from 'node:test';
import assert from 'node:assert/strict';
import {
    resolveDarkMode,
    setThemePreference,
    themeIndexFromPosition,
} from '../../resources/js/theme-switcher.js';

test('resolves light, dark, and system theme choices', () => {
    assert.equal(resolveDarkMode('light', true), false);
    assert.equal(resolveDarkMode('dark', false), true);
    assert.equal(resolveDarkMode('system', true), true);
    assert.equal(resolveDarkMode('system', false), false);
});

test('persists the selected theme preference and applies it', () => {
    const values = new Map();
    const storage = { setItem: (key, value) => values.set(key, value) };
    const applied = [];

    assert.equal(setThemePreference('dark', storage, (preference) => applied.push(preference)), true);
    assert.equal(values.get('fintrack-theme'), 'dark');
    assert.deepEqual(applied, ['dark']);
    assert.equal(setThemePreference('invalid', storage, () => {}), false);
});

test('maps clicking or dragging across the control to the three available choices', () => {
    assert.equal(themeIndexFromPosition(0, 0, 120), 0);
    assert.equal(themeIndexFromPosition(60, 0, 120), 1);
    assert.equal(themeIndexFromPosition(120, 0, 120), 2);
    assert.equal(themeIndexFromPosition(50, 0, 0), 0);
});

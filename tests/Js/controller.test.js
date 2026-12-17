import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createOtpController } from '../../resources/assets/js/otp.js';

test('starts empty and idle', () => {
  const c = createOtpController({ length: 6 });
  assert.equal(c.value, '');
  assert.equal(c.status, 'idle');
  assert.equal(c.length, 6);
});

test('typing fills cells in order and moves the focus on', () => {
  const c = createOtpController({ length: 4 });
  assert.equal(c.input('1', 0), 1);
  assert.equal(c.input('2', 1), 2);
  assert.equal(c.value, '12');
  assert.equal(c.status, 'typing');
});

test('numeric accepts only digits and ignores the rest', () => {
  const c = createOtpController({ length: 4, type: 'numeric' });
  assert.equal(c.input('a', 0), 0);
  assert.equal(c.value, '');
  assert.equal(c.input('٣', 0), 0);
});

test('alphanumeric accepts letters and digits and upper-cases them by default (0.4)', () => {
  const c = createOtpController({ length: 4, type: 'alphanumeric' });
  c.input('a', 0);
  c.input('B', 1);
  c.input('-', 2);
  assert.equal(c.value, 'AB');
  const keep = createOtpController({ length: 4, type: 'alphanumeric', case: 'preserve' });
  keep.input('a', 0);
  keep.input('B', 1);
  assert.equal(keep.value, 'aB');
});

test('paste strips separators, truncates, replaces and reports the next cell', () => {
  const c = createOtpController({ length: 6 });
  c.input('9', 0);
  assert.equal(c.paste(' 123-456 789 '), 5);
  assert.equal(c.value, '123456');
  assert.equal(c.status, 'complete');
});

test('a partial paste leaves the focus after the last character', () => {
  const c = createOtpController({ length: 6 });
  assert.equal(c.paste('12 3'), 3);
  assert.equal(c.value, '123');
});

test('backspace clears the cell, or the previous one when empty', () => {
  const c = createOtpController({ length: 4 });
  c.paste('123');
  assert.equal(c.backspace(3), 2);
  assert.equal(c.value, '12');
  assert.equal(c.backspace(1), 1);
  assert.equal(c.value, '1');
  assert.equal(c.backspace(0), 0);
  assert.equal(c.value, '');
  assert.equal(c.backspace(0), 0);
});

test('completes exactly at the length and drops back to typing when edited', () => {
  const c = createOtpController({ length: 3 });
  c.paste('123');
  assert.equal(c.status, 'complete');
  c.backspace(2);
  assert.equal(c.status, 'typing');
  c.backspace(1); c.backspace(0);
  assert.equal(c.status, 'idle');
});

test('emits change, complete and error to subscribers and stops after unsubscribe', () => {
  const c = createOtpController({ length: 2 });
  const seen = [];
  const off = c.subscribe((event, state) => seen.push([event, state.value]));
  c.input('1', 0);
  c.input('2', 1);
  c.setStatus('error');
  off();
  c.setValue('');
  assert.deepEqual(seen, [['change', '1'], ['change', '12'], ['complete', '12'], ['error', '12']]);
});

test('setValue replaces everything and clears an error', () => {
  const c = createOtpController({ length: 4 });
  c.paste('1234');
  c.setStatus('error');
  c.setValue('55');
  assert.equal(c.value, '55');
  assert.equal(c.status, 'typing');
});

test('rejects a length that is not a positive integer or an unknown type', () => {
  assert.throws(() => createOtpController({ length: 0 }), RangeError);
  assert.throws(() => createOtpController({ length: 2.5 }), RangeError);
  assert.throws(() => createOtpController({ length: 6, type: 'emoji' }), TypeError);
});

test('submitting is a status the caller sets and typing does not leave by accident', () => {
  const c = createOtpController({ length: 2 });
  c.paste('12');
  c.setStatus('submitting');
  c.input('3', 0);
  assert.equal(c.status, 'submitting');
  assert.equal(c.value, '12');
});

test('crockford folds O to 0 and I or L to 1, drops U, and upper-cases', async () => {
  const { createOtpController } = await import('../../resources/assets/js/otp.js');
  const c = createOtpController({ length: 8, type: 'crockford' });
  c.paste('ab-1o ilu9');
  assert.equal(c.value, 'AB10119');
});

test('alpha keeps letters only; the case option converts or preserves', async () => {
  const { createOtpController } = await import('../../resources/assets/js/otp.js');
  const a = createOtpController({ length: 6, type: 'alpha' });
  a.paste('ab1cd2');
  assert.equal(a.value, 'ABCD');
  const lower = createOtpController({ length: 4, type: 'alphanumeric', case: 'lower' });
  lower.paste('AB12');
  assert.equal(lower.value, 'ab12');
  const keep = createOtpController({ length: 4, type: 'alphanumeric', case: 'preserve' });
  keep.paste('aB12');
  assert.equal(keep.value, 'aB12');
  assert.throws(() => createOtpController({ type: 'alpha', case: 'shout' }), /Unknown OTP case/);
  assert.throws(() => createOtpController({ type: 'hex' }), /numeric, alpha, alphanumeric or crockford/);
});

test('any length from 1 works, including four and nine', async () => {
  const { createOtpController } = await import('../../resources/assets/js/otp.js');
  for (const length of [1, 4, 6, 8, 9, 12]) {
    const c = createOtpController({ length, type: 'alphanumeric' });
    c.paste('abcdefghijklmnop');
    assert.equal(c.value.length, length);
    assert.equal(c.status, 'complete');
  }
  assert.throws(() => createOtpController({ length: 0 }), RangeError);
});

test('numeric keeps its case untouched and still refuses letters', async () => {
  const { createOtpController, defaultCase } = await import('../../resources/assets/js/otp.js');
  const c = createOtpController({ length: 6 });
  c.paste('12a3');
  assert.equal(c.value, '123');
  assert.equal(defaultCase('numeric'), 'preserve');
  assert.equal(defaultCase('crockford'), 'upper');
});

import { statusMessage, gateSubmit } from '../../resources/assets/js/otp.js';

test('statusMessage words each status, fills the counts and can be reworded', () => {
  const state = { cells: ['1', '2', '', ''], length: 4 };
  assert.equal(statusMessage('idle', state), 'Waiting for a code.');
  assert.equal(statusMessage('typing', state), '2 of 4 entered.');
  assert.equal(statusMessage('complete', state), 'Code complete.');
  assert.equal(statusMessage('typing', state, { typing: ':count/:length' }), '2/4');
  assert.equal(statusMessage('error', state), '');
});

test('gateSubmit enables the marked button only for a complete code', () => {
  const button = { disabled: false };
  const form = { querySelector: (sel) => (sel === '[data-otp-submit]' ? button : null) };
  gateSubmit(form, 'typing');
  assert.equal(button.disabled, true);
  gateSubmit(form, 'complete');
  assert.equal(button.disabled, false);
  assert.doesNotThrow(() => gateSubmit(null, 'complete'));
});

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

test('alphanumeric accepts letters and digits and keeps case', () => {
  const c = createOtpController({ length: 4, type: 'alphanumeric' });
  c.input('a', 0);
  c.input('B', 1);
  c.input('-', 2);
  assert.equal(c.value, 'aB');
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

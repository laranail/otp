import { test, mock } from 'node:test';
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';
import { mountOtpInput, mountOtpResend, mountOtpRecovery, mountAll } from '../../resources/assets/js/otp.js';

function page(html) {
  const dom = new JSDOM(`<!doctype html><body>${html}</body>`, { pretendToBeVisual: true, url: 'http://localhost/' });
  globalThis.window = dom.window;
  globalThis.document = dom.window.document;
  return dom.window;
}

const input = (attrs = '') => `<form><div data-otp-input data-otp-variant="segmented" data-otp-type="numeric" data-otp-length="6" ${attrs}>
  <label id="l" for="f">Code</label><input id="f" data-otp-field name="code" maxlength="6"><p data-otp-error aria-live="polite"></p></div></form>`;

function type(win, el, text) {
  el.value = text;
  el.dispatchEvent(new win.Event('input', { bubbles: true }));
}

test('segmented builds one labelled cell per character and keeps the real field in step', () => {
  const win = page(input());
  const root = win.document.querySelector('[data-otp-input]');
  const m = mountOtpInput(root);
  const cells = root.querySelectorAll('[data-otp-cell]');
  assert.equal(cells.length, 6);
  assert.equal(cells[2].getAttribute('aria-label'), 'digit 3 of 6');
  assert.equal(cells[0].getAttribute('autocomplete'), 'one-time-code');
  type(win, cells[0], '4');
  type(win, cells[1], '2');
  assert.equal(win.document.querySelector('[data-otp-field]').value, '42');
  assert.equal(win.document.activeElement, cells[2]);
  m.destroy();
});

test('alphanumeric cells are labelled characters', () => {
  const win = page(input('').replace('"numeric"', '"alphanumeric"'));
  const root = win.document.querySelector('[data-otp-input]');
  mountOtpInput(root);
  assert.equal(root.querySelector('[data-otp-cell]').getAttribute('aria-label'), 'character 1 of 6');
});

test('a whole code arriving in one cell (autofill) is spread across the cells', () => {
  const win = page(input());
  const root = win.document.querySelector('[data-otp-input]');
  mountOtpInput(root);
  const cells = root.querySelectorAll('[data-otp-cell]');
  type(win, cells[0], '123456');
  assert.equal([...cells].map((c) => c.value).join(''), '123456');
});

test('paste fills from the clipboard text, separators removed', () => {
  const win = page(input());
  const root = win.document.querySelector('[data-otp-input]');
  mountOtpInput(root);
  const cells = root.querySelectorAll('[data-otp-cell]');
  const ev = new win.Event('paste', { bubbles: true, cancelable: true });
  ev.clipboardData = { getData: () => '123 456' };
  cells[3].dispatchEvent(ev);
  assert.equal(ev.defaultPrevented, true);
  assert.equal(win.document.querySelector('[data-otp-field]').value, '123456');
});

test('backspace and arrows move between cells', () => {
  const win = page(input());
  const root = win.document.querySelector('[data-otp-input]');
  mountOtpInput(root);
  const cells = root.querySelectorAll('[data-otp-cell]');
  type(win, cells[0], '1'); type(win, cells[1], '2');
  cells[2].dispatchEvent(new win.KeyboardEvent('keydown', { key: 'Backspace', bubbles: true }));
  assert.equal(cells[1].value, '');
  assert.equal(win.document.activeElement, cells[1]);
  cells[1].dispatchEvent(new win.KeyboardEvent('keydown', { key: 'ArrowLeft', bubbles: true }));
  assert.equal(win.document.activeElement, cells[0]);
  cells[0].dispatchEvent(new win.KeyboardEvent('keydown', { key: 'End', bubbles: true }));
  assert.equal(win.document.activeElement, cells[5]);
  cells[5].dispatchEvent(new win.KeyboardEvent('keydown', { key: 'Home', bubbles: true }));
  assert.equal(win.document.activeElement, cells[0]);
});

test('fires otp:change and otp:complete on the root', () => {
  const win = page(input());
  const root = win.document.querySelector('[data-otp-input]');
  mountOtpInput(root);
  const seen = [];
  root.addEventListener('otp:change', (e) => seen.push(['change', e.detail.value]));
  root.addEventListener('otp:complete', (e) => seen.push(['complete', e.detail.value]));
  type(win, root.querySelector('[data-otp-cell]'), '123456');
  assert.deepEqual(seen.at(-1), ['complete', '123456']);
  assert.ok(seen.some(([n]) => n === 'change'));
});

test('autosubmit submits the form once the code is complete, and only once', () => {
  const win = page(input('data-otp-autosubmit'));
  const form = win.document.querySelector('form');
  let submits = 0;
  form.addEventListener('submit', (e) => { e.preventDefault(); submits += 1; });
  const root = win.document.querySelector('[data-otp-input]');
  mountOtpInput(root);
  const cells = root.querySelectorAll('[data-otp-cell]');
  type(win, cells[0], '123456');
  type(win, cells[5], '7');
  assert.equal(submits, 1);
});

test('without autosubmit a complete code is left for the user to send', () => {
  const win = page(input());
  const form = win.document.querySelector('form');
  let submits = 0;
  form.addEventListener('submit', (e) => { e.preventDefault(); submits += 1; });
  const root = win.document.querySelector('[data-otp-input]');
  mountOtpInput(root);
  type(win, root.querySelector('[data-otp-cell]'), '123456');
  assert.equal(submits, 0);
});

test('an error in the markup marks the cells invalid and returns focus to the first', () => {
  const win = page(input().replace('<p data-otp-error aria-live="polite"></p>', '<p data-otp-error aria-live="polite">Wrong code</p>'));
  const root = win.document.querySelector('[data-otp-input]');
  mountOtpInput(root);
  const cells = root.querySelectorAll('[data-otp-cell]');
  assert.equal(cells[0].getAttribute('aria-invalid'), 'true');
  type(win, cells[0], '1');
  assert.equal(cells[0].getAttribute('aria-invalid'), null);
});

test('single variant enhances the field itself and cleans what is typed', () => {
  const win = page(input().replace('"segmented"', '"single"'));
  const root = win.document.querySelector('[data-otp-input]');
  mountOtpInput(root);
  const field = root.querySelector('[data-otp-field]');
  assert.equal(root.querySelectorAll('[data-otp-cell]').length, 0);
  type(win, field, '12a 34-56789');
  assert.equal(field.value, '123456');
});

test('grouped shows the separator between groups and keeps typing working', () => {
  const win = page(input('data-otp-groups="3" data-otp-separator="-"').replace('"segmented"', '"grouped"'));
  const root = win.document.querySelector('[data-otp-input]');
  mountOtpInput(root);
  const field = root.querySelector('[data-otp-field]');
  type(win, field, '123456');
  assert.equal(field.value, '123-456');
  type(win, field, '123-4');
  assert.equal(field.value, '123-4');
});

test('WebOTP is used when the browser has it, and aborted on destroy', async () => {
  const win = page(input());
  let signal; let resolve;
  win.OTPCredential = function OTPCredential() {};
  Object.defineProperty(win.navigator, 'credentials', {
    configurable: true,
    value: { get: (opts) => { signal = opts.signal; assert.deepEqual(opts.otp.transport, ['sms']); return new Promise((r) => { resolve = r; }); } },
  });
  const root = win.document.querySelector('[data-otp-input]');
  const m = mountOtpInput(root);
  resolve({ code: '654321' });
  await new Promise((r) => setTimeout(r, 0));
  assert.equal(win.document.querySelector('[data-otp-field]').value, '654321');
  m.destroy();
  assert.equal(signal.aborted, true);
});

test('no WebOTP support is not an error', () => {
  const win = page(input());
  assert.doesNotThrow(() => mountOtpInput(win.document.querySelector('[data-otp-input]')).destroy());
});

test('destroy removes the cells and restores the field', () => {
  const win = page(input());
  const root = win.document.querySelector('[data-otp-input]');
  const m = mountOtpInput(root);
  m.destroy();
  assert.equal(root.querySelectorAll('[data-otp-cell]').length, 0);
  assert.equal(root.querySelector('[data-otp-field]').hasAttribute('hidden'), false);
});

test('mounting the same element twice returns the same instance', () => {
  const win = page(input());
  const root = win.document.querySelector('[data-otp-input]');
  assert.equal(mountOtpInput(root), mountOtpInput(root));
  assert.equal(root.querySelectorAll('[data-otp-cell]').length, 6);
});

const resend = (s) => `<form><div data-otp-resend data-otp-retry-after="${s}" data-otp-waiting="Wait :seconds seconds."><button data-otp-resend-button>Send</button><span data-otp-countdown></span></div></form>`;

test('resend disables the button and counts down to zero', () => {
  mock.timers.enable({ apis: ['setInterval'] });
  const win = page(resend(3));
  const root = win.document.querySelector('[data-otp-resend]');
  mountOtpResend(root);
  const button = root.querySelector('button');
  const text = () => root.querySelector('[data-otp-countdown]').textContent;
  assert.equal(button.disabled, true);
  assert.equal(text(), 'Wait 3 seconds.');
  mock.timers.tick(1000);
  assert.equal(text(), 'Wait 2 seconds.');
  mock.timers.tick(2000);
  assert.equal(button.disabled, false);
  assert.equal(text(), '');
  mock.timers.reset();
});

test('resend with no wait stays enabled and announces the click', () => {
  const win = page(resend(0));
  const root = win.document.querySelector('[data-otp-resend]');
  mountOtpResend(root);
  let fired = 0;
  root.addEventListener('otp:resend', () => { fired += 1; });
  root.querySelector('button').addEventListener('click', (e) => e.preventDefault());
  root.querySelector('button').click();
  assert.equal(fired, 1);
});

test('resend stops its timer on destroy', () => {
  mock.timers.enable({ apis: ['setInterval'] });
  const win = page(resend(5));
  const root = win.document.querySelector('[data-otp-resend]');
  const m = mountOtpResend(root);
  m.destroy();
  mock.timers.tick(10000);
  assert.equal(root.querySelector('[data-otp-countdown]').textContent, 'Wait 5 seconds.');
  mock.timers.reset();
});

const recovery = `<div data-otp-recovery data-otp-filename="codes.txt"><ol><li><code>aaaa-1111</code></li><li><code>bbbb-2222</code></li></ol>
  <button data-otp-copy>Copy</button><button data-otp-download>Download</button><span data-otp-recovery-status></span></div>`;

test('recovery copies every code, one per line', async () => {
  const win = page(recovery);
  let copied = '';
  Object.defineProperty(win.navigator, 'clipboard', { configurable: true, value: { writeText: async (t) => { copied = t; } } });
  const root = win.document.querySelector('[data-otp-recovery]');
  mountOtpRecovery(root);
  root.querySelector('[data-otp-copy]').click();
  await new Promise((r) => setTimeout(r, 0));
  assert.equal(copied, 'aaaa-1111\nbbbb-2222');
  assert.match(root.querySelector('[data-otp-recovery-status]').textContent, /copied/i);
});

test('recovery downloads a text file with the configured name', () => {
  const win = page(recovery);
  let blob; let name;
  win.URL.createObjectURL = (b) => { blob = b; return 'blob:x'; };
  win.URL.revokeObjectURL = () => {};
  win.HTMLAnchorElement.prototype.click = function click() { name = this.download; };
  const root = win.document.querySelector('[data-otp-recovery]');
  mountOtpRecovery(root);
  root.querySelector('[data-otp-download]').click();
  assert.equal(name, 'codes.txt');
  assert.equal(blob.type, 'text/plain');
  assert.equal(blob.size, 'aaaa-1111\nbbbb-2222\n'.length);
});

test('mountAll mounts every kind of element in a container', () => {
  const win = page(input() + resend(0) + recovery);
  const mounted = mountAll(win.document);
  assert.equal(mounted.length, 3);
});

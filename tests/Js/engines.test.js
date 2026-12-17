import { test, before } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { JSDOM } from 'jsdom';

/**
 * The same scenarios run through the vanilla module and through the Alpine plugin, against the markup
 * Blade renders (tests/fixtures, kept in step by tests/Feature/EngineTest.php). The two engines must
 * agree on every step, or one of them has drifted.
 */
const fixture = (name) => readFileSync(new URL(`../fixtures/${name}.html`, import.meta.url), 'utf8');

let dom;
let Alpine;
let vanilla;

before(async () => {
  dom = new JSDOM('<!doctype html><body></body>', { pretendToBeVisual: true, url: 'http://localhost/' });
  for (const key of ['window', 'document', 'MutationObserver', 'Element', 'HTMLElement', 'Node', 'CustomEvent', 'Event', 'KeyboardEvent', 'ShadowRoot', 'DocumentFragment', 'requestAnimationFrame', 'navigator']) {
    Object.defineProperty(globalThis, key, { value: dom.window[key] ?? dom.window, configurable: true, writable: true });
  }
  globalThis.window = dom.window;
  vanilla = await import('../../resources/assets/js/otp.js');
  const plugin = (await import('../../resources/assets/js/otp.alpine.js')).default;
  const loaded = await import('alpinejs');
  Alpine = loaded.default.default ?? loaded.default;
  window.Alpine = Alpine;
  Alpine.plugin(plugin);
  Alpine.start();
});

const tick = () => new Promise((resolve) => setTimeout(resolve, 5));

async function mount(engine, name) {
  document.body.innerHTML = fixture(`${engine}-${name}`);
  const form = document.querySelector('form');
  // A browser validates on requestSubmit: a `required` field that is still empty blocks the submit. Mimic
  // that by recording the field's value at the moment of the call and refusing when it is empty.
  form.requestSubmit = () => {
    const field = form.querySelector('[data-otp-field]');
    form.dataset.valueAtSubmit = field.value;
    if (field.value === '') { form.dataset.blocked = 'true'; return; }
    form.dataset.submitted = String(Number(form.dataset.submitted ?? 0) + 1);
  };
  const root = document.querySelector(engine === 'vanilla' ? '[data-otp-input]' : '[data-otp-alpine]');
  const events = [];
  for (const type of ['otp:change', 'otp:complete', 'otp:error']) root.addEventListener(type, (e) => events.push(type));
  if (engine === 'vanilla') vanilla.mountOtpInput(root);
  else Alpine.initTree(root);
  await tick();
  return { root, form, events, field: root.querySelector('[data-otp-field]') };
}

const cells = (root) => [...root.querySelectorAll('[data-otp-cell]')];
const fire = (el, type, init = {}) => el.dispatchEvent(new window.Event(type, { bubbles: true, ...init }));

async function typeInto(el, text) {
  el.value = text;
  fire(el, 'input');
  await tick();
}

async function paste(el, text) {
  const e = new window.Event('paste', { bubbles: true, cancelable: true });
  e.clipboardData = { getData: () => text };
  el.dispatchEvent(e);
  await tick();
}

async function key(el, name) {
  el.dispatchEvent(new window.KeyboardEvent('keydown', { key: name, bubbles: true, cancelable: true }));
  await tick();
}

const outcome = (ctx) => ({
  field: ctx.field.value,
  status: ctx.root.dataset.otpStatus,
  events: [...ctx.events],
  submitted: ctx.form.dataset.submitted ?? '0',
  blocked: ctx.form.dataset.blocked ?? 'false',
  valueAtSubmit: ctx.form.dataset.valueAtSubmit ?? '',
  cells: cells(ctx.root).map((c) => c.value),
  focus: cells(ctx.root).indexOf(document.activeElement),
});

for (const engine of ['vanilla', 'alpine']) {
  test(`${engine}: segmented renders one labelled cell per digit`, async () => {
    const { root } = await mount(engine, 'segmented');
    assert.equal(cells(root).length, 6);
    assert.equal(cells(root)[2].getAttribute('aria-label'), 'digit 3 of 6');
    assert.equal(cells(root)[0].getAttribute('autocomplete'), 'one-time-code');
  });
}

const scenarios = {
  'typing six digits completes the code': async (ctx) => {
    const c = cells(ctx.root);
    for (let i = 0; i < 6; i += 1) await typeInto(c[i], String(i + 1));
  },
  'a pasted code with a space fills every cell': async (ctx) => {
    await paste(cells(ctx.root)[0], '123 456');
  },
  'backspace on an empty cell clears the one before': async (ctx) => {
    const c = cells(ctx.root);
    await typeInto(c[0], '1');
    await typeInto(c[1], '2');
    await key(c[2], 'Backspace');
  },
  'arrow keys move focus': async (ctx) => {
    const c = cells(ctx.root);
    c[0].focus();
    await key(c[0], 'ArrowRight');
    await key(c[1], 'ArrowRight');
    await key(c[2], 'ArrowLeft');
  },
  'letters are refused in a numeric code': async (ctx) => {
    await typeInto(cells(ctx.root)[0], 'a');
  },
};

for (const [name, run] of Object.entries(scenarios)) {
  test(`both engines agree: ${name}`, async () => {
    const results = {};
    for (const engine of ['vanilla', 'alpine']) {
      const ctx = await mount(engine, 'segmented');
      await run(ctx);
      results[engine] = outcome(ctx);
    }
    assert.deepEqual(results.alpine, results.vanilla);
  });
}

test('both engines agree: a complete code in an autosubmit form submits once and then ignores typing', async () => {
  const results = {};
  for (const engine of ['vanilla', 'alpine']) {
    const ctx = await mount(engine, 'segmented-autosubmit');
    await paste(cells(ctx.root)[0], '123456');
    await typeInto(cells(ctx.root)[0], '9');
    results[engine] = outcome(ctx);
  }
  assert.equal(results.vanilla.submitted, '1');
  assert.equal(results.vanilla.blocked, 'false');
  assert.equal(results.vanilla.valueAtSubmit, '123456');
  assert.equal(results.vanilla.field, '123456');
  assert.deepEqual(results.alpine, results.vanilla);
});

test('both engines agree: grouped shows 123 456 and sends what was typed', async () => {
  const results = {};
  for (const engine of ['vanilla', 'alpine']) {
    const ctx = await mount(engine, 'grouped');
    await typeInto(ctx.field, '123 4-56');
    results[engine] = { field: ctx.field.value, status: ctx.root.dataset.otpStatus, events: ctx.events };
  }
  assert.equal(results.vanilla.field, '123 456');
  assert.deepEqual(results.alpine, results.vanilla);
});

test('both engines agree: single keeps only digits', async () => {
  const results = {};
  for (const engine of ['vanilla', 'alpine']) {
    const ctx = await mount(engine, 'single');
    await typeInto(ctx.field, '12ab34');
    results[engine] = { field: ctx.field.value, status: ctx.root.dataset.otpStatus, events: ctx.events };
  }
  assert.equal(results.vanilla.field, '1234');
  assert.deepEqual(results.alpine, results.vanilla);
});

test('alpine: the markup is a plain field before the plugin runs', () => {
  const html = fixture('alpine-segmented');
  assert.match(html, /<input[^>]*data-otp-field[^>]*name="code"|<input[^>]*name="code"[^>]*data-otp-field/);
  assert.doesNotMatch(html, /data-otp-input/);
});

const alnum = {
  'a pasted mixed-case code is upper-cased across nine cells': async (ctx) => {
    await paste(cells(ctx.root)[0], 'abc-123 xyz');
  },
  'symbols are refused and letters are upper-cased as they are typed': async (ctx) => {
    const c = cells(ctx.root);
    await typeInto(c[0], 'q');
    await typeInto(c[1], '!');
    await typeInto(c[1], 'z');
  },
  'delete clears the cell without moving': async (ctx) => {
    const c = cells(ctx.root);
    await typeInto(c[0], 'a');
    await typeInto(c[1], 'b');
    c[1].focus();
    await key(c[1], 'Delete');
  },
};

for (const [name, run] of Object.entries(alnum)) {
  test(`both engines agree on a nine-character alphanumeric code: ${name}`, async () => {
    const results = {};
    for (const engine of ['vanilla', 'alpine']) {
      const ctx = await mount(engine, 'alnum9');
      await run(ctx);
      results[engine] = { ...outcome(ctx), filled: cells(ctx.root).map((c) => c.hasAttribute('data-filled')) };
    }
    assert.deepEqual(results.alpine, results.vanilla);
  });
}

for (const engine of ['vanilla', 'alpine']) {
  test(`${engine}: nine alphanumeric cells, grouped in threes, labelled as characters`, async () => {
    const { root, field } = await mount(engine, 'alnum9');
    const c = cells(root);
    assert.equal(c.length, 9);
    assert.equal(c[0].getAttribute('aria-label'), 'character 1 of 9');
    assert.equal(c[0].getAttribute('autocapitalize'), 'characters');
    assert.deepEqual(c.map((cell) => cell.hasAttribute('data-otp-group-end')), [false, false, true, false, false, true, false, false, false]);
    await paste(c[0], 'abc123xyz');
    assert.equal(field.value, 'ABC123XYZ');
    assert.equal(root.dataset.otpStatus, 'complete');
  });
}

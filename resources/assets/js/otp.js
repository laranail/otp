/**
 * laranail/otp: the browser module. No dependencies.
 *
 * Two layers. `createOtpController` is a state machine with no DOM. `mountOtpInput`,
 * `mountOtpResend` and `mountOtpRecovery` bind it to the markup the Blade components render.
 * The markup works without this file: a real `<input>` submits as it is.
 *
 * Events on the mounted root: otp:change, otp:complete, otp:error (detail: { value, status }),
 * and otp:resend. Add `data-otp-auto` to the script tag to mount everything on load.
 */

const TYPES = {
  numeric: /[^0-9]/g,
  alpha: /[^A-Za-z]/g,
  alphanumeric: /[^A-Za-z0-9]/g,
  // Crockford's base32 drops I, L, O and U; the ambiguous three are folded below before filtering.
  crockford: /[^0-9A-HJKMNP-TV-Z]/gi,
};

const CASES = ['upper', 'lower', 'preserve'];

/**
 * What the keyboard and the screen reader need to know about a type. Both engines read it, so a
 * type added above is described in one place.
 */
export function typeTraits(type) {
  if (!(type in TYPES)) throw new TypeError(`Unknown OTP type "${type}". Use numeric, alpha, alphanumeric or crockford.`);
  const numeric = type === 'numeric';
  return {
    inputmode: numeric ? 'numeric' : 'text',
    noun: numeric ? 'digit' : type === 'alpha' ? 'letter' : 'character',
    autocapitalize: numeric ? 'off' : 'characters',
  };
}

const DEFAULT_MESSAGES = {
  idle: 'Waiting for a code.',
  typing: ':count of :length entered.',
  complete: 'Code complete.',
  submitting: 'Checking the code…',
  show: 'Show code',
  hide: 'Hide code',
};

/** The line shown under a field that has `live` on: one message per status, `:count` and `:length` filled in. */
export function statusMessage(status, state, messages = {}) {
  const all = { ...DEFAULT_MESSAGES, ...messages };
  if (status === 'error') return '';
  const text = all[status] ?? '';
  return text.replace(':count', String(state.cells.filter(Boolean).length)).replace(':length', String(state.length));
}

/**
 * A submit button marked data-otp-submit stays disabled until the code is complete, so the form cannot be
 * sent half-filled. Without JavaScript the button is simply enabled and the server validates.
 */
export function gateSubmit(form, status) {
  const button = form?.querySelector('[data-otp-submit]');
  if (button) button.disabled = status !== 'complete';
}

/** Upper-case is the default for anything with letters: the server compares upper-case. */
export function defaultCase(type) {
  return type === 'numeric' ? 'preserve' : 'upper';
}

const STATUSES = ['idle', 'typing', 'complete', 'submitting', 'error'];

export function createOtpController({ length = 6, type = 'numeric', value = '', case: caseMode = defaultCase(type) } = {}) {
  if (!Number.isInteger(length) || length < 1) {
    throw new RangeError(`OTP length must be a positive integer, got ${length}.`);
  }
  if (!(type in TYPES)) {
    throw new TypeError(`Unknown OTP type "${type}". Use numeric, alpha, alphanumeric or crockford.`);
  }
  if (!CASES.includes(caseMode)) {
    throw new TypeError(`Unknown OTP case "${caseMode}". Use upper, lower or preserve.`);
  }

  const cells = Array.from({ length }, () => '');
  const listeners = new Set();
  let status = 'idle';

  const clean = (text) => {
    let out = String(text).replace(/[\s-]+/g, '');
    if (type === 'crockford') out = out.toUpperCase().replace(/O/g, '0').replace(/[IL]/g, '1');
    out = out.replace(TYPES[type], '');
    if (caseMode === 'upper') out = out.toUpperCase();
    else if (caseMode === 'lower') out = out.toLowerCase();
    return out;
  };
  const joined = () => cells.join('');
  const last = (index) => Math.min(index, length - 1);

  const emit = (event) => {
    const state = snapshot();
    listeners.forEach((fn) => fn(event, state));
  };

  function snapshot() {
    return { value: joined(), cells: [...cells], status, length, type, case: caseMode };
  }

  function settle(before) {
    if (status !== 'submitting') {
      const filled = cells.filter(Boolean).length;
      status = filled === 0 ? 'idle' : filled === length ? 'complete' : 'typing';
    }
    if (joined() !== before) {
      emit('change');
      if (status === 'complete') emit('complete');
    }
  }

  function mutate(fn) {
    if (status === 'submitting') return null;
    const before = joined();
    const result = fn();
    settle(before);
    return result;
  }

  const api = {
    get value() { return joined(); },
    get cells() { return [...cells]; },
    get status() { return status; },
    get length() { return length; },
    get type() { return type; },
    get case() { return caseMode; },

    input(char, index) {
      const next = mutate(() => {
        const c = clean(char).slice(0, 1);
        if (c === '') return index;
        cells[index] = c;
        return last(index + 1);
      });
      return next ?? index;
    },

    paste(text, from = 0) {
      const next = mutate(() => {
        const c = clean(text);
        for (let i = from; i < length; i += 1) cells[i] = c[i - from] ?? '';
        return last(from + c.length);
      });
      return next ?? from;
    },

    clear(index) {
      mutate(() => { cells[index] = ''; });
      return index;
    },

    backspace(index) {
      const next = mutate(() => {
        if (cells[index] !== '') {
          cells[index] = '';
          return index;
        }
        if (index === 0) return 0;
        cells[index - 1] = '';
        return index - 1;
      });
      return next ?? index;
    },

    setValue(text) {
      if (status === 'submitting') return;
      if (status === 'error') status = 'idle';
      const c = clean(text).slice(0, length);
      const before = joined();
      for (let i = 0; i < length; i += 1) cells[i] = c[i] ?? '';
      settle(before);
    },

    setStatus(next) {
      if (!STATUSES.includes(next)) throw new TypeError(`Unknown OTP status "${next}".`);
      if (next === status) return;
      status = next;
      if (next === 'error') emit('error');
    },

    reset() {
      status = 'idle';
      api.setValue('');
    },

    subscribe(fn) {
      listeners.add(fn);
      return () => listeners.delete(fn);
    },

    clean,
  };

  if (value) api.setValue(value);

  return api;
}

const instances = new WeakMap();

function once(root, build) {
  if (instances.has(root)) return instances.get(root);
  const instance = build();
  instances.set(root, instance);
  return instance;
}

function listen(bag, target, type, fn, options) {
  target.addEventListener(type, fn, options);
  bag.push(() => target.removeEventListener(type, fn, options));
}

function announce(root, name, detail) {
  const win = root.ownerDocument.defaultView;
  root.dispatchEvent(new win.CustomEvent(name, { bubbles: true, detail }));
}

export function formatGroups(value, groups, separator) {
  if (!groups) return value;
  const parts = [];
  for (let i = 0; i < value.length; i += groups) parts.push(value.slice(i, i + groups));
  return parts.join(separator);
}

export function mountOtpInput(root, options = {}) {
  return once(root, () => {
    const doc = root.ownerDocument;
    const win = doc.defaultView;
    const field = root.querySelector('[data-otp-field]');
    const variant = root.dataset.otpVariant ?? 'segmented';
    const type = root.dataset.otpType ?? 'numeric';
    const length = Number(root.dataset.otpLength ?? 6);
    const groups = root.dataset.otpGroups ? Number(root.dataset.otpGroups) : 0;
    const separator = root.dataset.otpSeparator ?? ' ';
    const autosubmit = options.autosubmit ?? root.hasAttribute('data-otp-autosubmit');
    const errorText = root.querySelector('[data-otp-error]')?.textContent.trim() ?? '';
    const form = field.form;

    const caseMode = root.dataset.otpCase ?? defaultCase(type);
    const masked = variant === 'masked' || root.hasAttribute('data-otp-mask');
    const divider = variant === 'segmented' && groups > 0 && separator.trim() !== '';
    const statusLine = root.querySelector('[data-otp-status-text]');
    const messages = root.dataset.otpMessages ? JSON.parse(root.dataset.otpMessages) : {};
    const controller = createOtpController({ length, type, case: caseMode, value: field.value });
    const bag = [];
    const traits = typeTraits(type);
    const noun = traits.noun;
    let cellList = [];
    let wrap = null;

    const sync = () => {
      const state = controller.cells;
      const joined = controller.value;
      if (variant === 'segmented') {
        cellList.forEach((cell, i) => {
          cell.value = state[i];
          cell.toggleAttribute('data-filled', state[i] !== '');
          if (controller.status === 'error') cell.setAttribute('aria-invalid', 'true');
          else cell.removeAttribute('aria-invalid');
        });
        field.value = joined;
      } else {
        const shown = variant === 'grouped' ? formatGroups(joined, groups, separator) : joined;
        if (field.value !== shown) field.value = shown;
      }
      root.dataset.otpStatus = controller.status;
      if (statusLine) statusLine.textContent = statusMessage(controller.status, { cells: state, length }, messages);
      if (form && root.hasAttribute('data-otp-gate')) gateSubmit(form, controller.status);
    };

    const focusCell = (index) => {
      if (variant === 'segmented') cellList[index]?.focus();
    };

    controller.subscribe((event, state) => {
      sync();
      announce(root, `otp:${event}`, { value: state.value, status: state.status });
      if (event === 'complete' && autosubmit && form) {
        controller.setStatus('submitting');
        if (typeof form.requestSubmit === 'function') form.requestSubmit();
        else form.submit();
      }
    });

    if (variant === 'segmented') {
      field.hidden = true;
      wrap = doc.createElement('div');
      wrap.className = 'otp-cells';
      wrap.dataset.otpCells = '';
      cellList = Array.from({ length }, (_, i) => {
        const cell = doc.createElement('input');
        cell.type = masked ? 'password' : 'text';
        cell.className = 'otp-cell';
        if (field.placeholder) cell.placeholder = field.placeholder[0];
        cell.disabled = field.disabled;
        cell.readOnly = field.readOnly;
        cell.dataset.otpCell = '';
        cell.inputMode = field.inputMode || traits.inputmode;
        cell.enterKeyHint = form ? 'go' : 'done';
        // A group boundary gets a wider gap in the stylesheet (123 456 as two blocks of cells).
        if (groups && (i + 1) % groups === 0 && i + 1 < length) cell.dataset.otpGroupEnd = '';
        cell.autocomplete = i === 0 ? 'one-time-code' : 'off';
        cell.setAttribute('aria-label', `${noun} ${i + 1} of ${length}`);
        cell.setAttribute('autocapitalize', traits.autocapitalize);
        cell.spellcheck = false;
        // The slot adds no box of its own (display: contents); it only lets a divider sit beside its cell.
        const slot = doc.createElement('span');
        slot.className = 'otp-slot';
        slot.appendChild(cell);
        if (divider && cell.hasAttribute('data-otp-group-end')) {
          const mark = doc.createElement('span');
          mark.className = 'otp-separator';
          mark.setAttribute('aria-hidden', 'true');
          mark.textContent = separator.trim();
          slot.appendChild(mark);
        }
        wrap.appendChild(slot);

        listen(bag, cell, 'input', () => {
          const text = controller.clean(cell.value);
          if (text.length === 0) { controller.clear(i); sync(); return; }
          const next = text.length === 1 ? controller.input(text, i) : controller.paste(text, i);
          sync();
          focusCell(next);
        });
        listen(bag, cell, 'paste', (e) => {
          e.preventDefault();
          const text = e.clipboardData?.getData('text') ?? '';
          focusCell(controller.paste(text, 0));
        });
        listen(bag, cell, 'keydown', (e) => {
          if (e.key === 'Backspace') { e.preventDefault(); focusCell(controller.backspace(i)); sync(); }
          else if (e.key === 'Delete') { e.preventDefault(); controller.clear(i); sync(); }
          else if (e.key === 'ArrowLeft') { e.preventDefault(); focusCell(Math.max(i - 1, 0)); }
          else if (e.key === 'ArrowRight') { e.preventDefault(); focusCell(Math.min(i + 1, length - 1)); }
          else if (e.key === 'Home') { e.preventDefault(); focusCell(0); }
          else if (e.key === 'End') { e.preventDefault(); focusCell(length - 1); }
        });
        listen(bag, cell, 'focus', () => cell.select());
        return cell;
      });
      field.before(wrap);
    } else {
      if (variant === 'grouped' && groups) {
        field.maxLength = length + (Math.ceil(length / groups) - 1) * separator.length;
      }
      listen(bag, field, 'input', () => { controller.setValue(field.value); sync(); });
    }

    if (root.hasAttribute('data-otp-reveal') && masked) {
      const toggle = doc.createElement('button');
      toggle.type = 'button';
      toggle.className = 'otp-reveal';
      toggle.setAttribute('aria-pressed', 'false');
      toggle.textContent = messages.show ?? DEFAULT_MESSAGES.show;
      listen(bag, toggle, 'click', () => {
        const show = toggle.getAttribute('aria-pressed') !== 'true';
        toggle.setAttribute('aria-pressed', String(show));
        toggle.textContent = show ? (messages.hide ?? DEFAULT_MESSAGES.hide) : (messages.show ?? DEFAULT_MESSAGES.show);
        (variant === 'segmented' ? cellList : [field]).forEach((el) => { el.type = show ? 'text' : 'password'; });
      });
      (root.querySelector('[data-otp-error]') ?? field).before(toggle);
      bag.push(() => toggle.remove());
    }

    // Asking for a new code starts over: the old digits are no longer the right ones.
    if (form) listen(bag, form, 'otp:resend', () => { controller.reset(); sync(); focusCell(0); });

    if (form) listen(bag, win, 'pageshow', () => { if (controller.status === 'submitting') controller.reset(); });

    let abort = null;
    if ('OTPCredential' in win && win.navigator.credentials?.get) {
      abort = new win.AbortController();
      win.navigator.credentials
        .get({ otp: { transport: ['sms'] }, signal: abort.signal })
        .then((credential) => { if (credential?.code) controller.paste(credential.code, 0); })
        .catch(() => {});
    }

    sync();
    if (errorText) {
      controller.setStatus('error');
      sync();
      focusCell(0);
    }
    if (options.autofocus ?? field.hasAttribute('autofocus')) focusCell(0);

    return {
      controller,
      reset() { controller.reset(); sync(); },
      destroy() {
        abort?.abort();
        bag.forEach((off) => off());
        wrap?.remove();
        field.hidden = false;
        instances.delete(root);
      },
    };
  });
}

export function mountOtpResend(root) {
  return once(root, () => {
    const button = root.querySelector('[data-otp-resend-button]');
    const countdown = root.querySelector('[data-otp-countdown]');
    const template = root.dataset.otpWaiting ?? '';
    const bag = [];
    let remaining = Number(root.dataset.otpRetryAfter ?? 0);
    let timer = null;

    const show = () => {
      countdown.textContent = remaining > 0 ? template.replace(':seconds', String(remaining)) : '';
    };

    if (remaining > 0) {
      button.disabled = true;
      show();
      timer = setInterval(() => {
        remaining -= 1;
        show();
        if (remaining <= 0) {
          clearInterval(timer);
          timer = null;
          button.disabled = false;
        }
      }, 1000);
    }

    listen(bag, button, 'click', () => announce(root, 'otp:resend', {}));

    return {
      destroy() {
        if (timer) clearInterval(timer);
        bag.forEach((off) => off());
        instances.delete(root);
      },
    };
  });
}

export function mountOtpRecovery(root) {
  return once(root, () => {
    const doc = root.ownerDocument;
    const win = doc.defaultView;
    const status = root.querySelector('[data-otp-recovery-status]');
    const filename = root.dataset.otpFilename || 'recovery-codes.txt';
    const bag = [];
    const codes = () => [...root.querySelectorAll('li code')].map((el) => el.textContent.trim());
    const say = (text) => { if (status) status.textContent = text; };

    listen(bag, root.querySelector('[data-otp-copy]'), 'click', async () => {
      try {
        await win.navigator.clipboard.writeText(codes().join('\n'));
        say('Codes copied.');
      } catch {
        say('Could not copy. Select the codes and copy them by hand.');
      }
    });

    listen(bag, root.querySelector('[data-otp-download]'), 'click', () => {
      const blob = new win.Blob([`${codes().join('\n')}\n`], { type: 'text/plain' });
      const url = win.URL.createObjectURL(blob);
      const a = doc.createElement('a');
      a.href = url;
      a.download = filename;
      a.click();
      win.URL.revokeObjectURL(url);
    });

    return { destroy() { bag.forEach((off) => off()); instances.delete(root); } };
  });
}

export function mountAll(container = document) {
  return [
    ...[...container.querySelectorAll('[data-otp-input]')].map((el) => mountOtpInput(el)),
    ...[...container.querySelectorAll('[data-otp-resend]')].map((el) => mountOtpResend(el)),
    ...[...container.querySelectorAll('[data-otp-recovery]')].map((el) => mountOtpRecovery(el)),
  ];
}

if (typeof document !== 'undefined' && document.querySelector('script[data-otp-auto]')) {
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => mountAll(document));
  else mountAll(document);
}

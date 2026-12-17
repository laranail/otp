/**
 * laranail/otp: the Alpine plugin. Alpine is supplied by the application; nothing here loads it.
 *
 *     import Alpine from 'alpinejs';
 *     import otpAlpine from '/vendor/laranail/otp/js/otp.alpine.js';
 *     Alpine.plugin(otpAlpine);
 *
 * It registers `laranailOtp(options)` for the markup `<x-laranail-otp::input engine="alpine">` renders,
 * and drives the same `createOtpController` as otp.js, so paste, grouping, autosubmit and the events
 * (otp:change, otp:complete, otp:error on the component root) match the vanilla engine step for step.
 */
import { createOtpController, formatGroups, typeTraits, defaultCase, statusMessage, gateSubmit } from './otp.js';

export default function otpAlpine(Alpine) {
  Alpine.data('laranailOtp', (options = {}) => {
    const {
      length = 6,
      type = 'numeric',
      variant = 'segmented',
      groups = 0,
      separator = ' ',
      autosubmit = false,
      autofocus = false,
      error = false,
      value = '',
      case: caseMode = defaultCase(type),
      mask = false,
      messages = {},
      gate = false,
    } = options;
    const traits = typeTraits(type);

    // Kept outside the reactive object: the controller is plain state with its own subscribers.
    const controller = createOtpController({ length, type, value, case: caseMode });
    let abort = null;

    return {
      length,
      variant,
      cells: controller.cells,
      value: controller.value,
      display: variant === 'grouped' ? formatGroups(controller.value, groups, separator) : controller.value,
      status: controller.status,
      inputmode: traits.inputmode,
      noun: traits.noun,
      autocapitalize: traits.autocapitalize,
      masked: mask || variant === 'masked',
      revealed: false,
      divider: variant === 'segmented' && groups > 0 && separator.trim() !== '',
      mark: separator.trim(),
      statusText: statusMessage(controller.status, { cells: controller.cells, length }, messages),
      showLabel: messages.show ?? 'Show code',
      hideLabel: messages.hide ?? 'Hide code',
      cellType() {
        return this.masked && !this.revealed ? 'password' : 'text';
      },
      groupEnd(index) {
        return groups > 0 && (index + 1) % groups === 0 && index + 1 < length;
      },

      init() {
        const root = this.$root;
        const win = root.ownerDocument.defaultView;
        const form = root.querySelector('[data-otp-field]')?.form ?? null;

        controller.subscribe((event, state) => {
          this.sync();
          root.dispatchEvent(new win.CustomEvent(`otp:${event}`, { bubbles: true, detail: { value: state.value, status: state.status } }));
          if (event === 'complete' && autosubmit && form) {
            controller.setStatus('submitting');
            this.sync();
            // Wait for Alpine to write the code into the field first: the field is `required`, and a browser
            // refuses a submit while it is still empty, which would leave the form stuck in `submitting`.
            this.$nextTick(() => {
              if (typeof form.requestSubmit === 'function') form.requestSubmit();
              else form.submit();
            });
          }
        });

        if (form) {
          win.addEventListener('pageshow', () => {
            if (controller.status === 'submitting') this.reset();
          });
          // Asking for a new code starts over, and the first cell takes the focus back.
          form.addEventListener('otp:resend', () => { this.reset(); this.focusCell(0); });
        }
        if (gate) gateSubmit(form, controller.status);

        if ('OTPCredential' in win && win.navigator.credentials?.get) {
          abort = new win.AbortController();
          win.navigator.credentials
            .get({ otp: { transport: ['sms'] }, signal: abort.signal })
            .then((credential) => { if (credential?.code) controller.paste(credential.code, 0); })
            .catch(() => {});
        }

        if (error) {
          controller.setStatus('error');
          this.sync();
          this.focusCell(0);
        }
        if (autofocus) this.focusCell(0);
      },

      destroy() {
        abort?.abort();
      },

      sync() {
        this.cells = controller.cells;
        this.value = controller.value;
        this.display = variant === 'grouped' ? formatGroups(controller.value, groups, separator) : controller.value;
        this.status = controller.status;
        this.statusText = statusMessage(controller.status, { cells: controller.cells, length }, messages);
        if (gate) gateSubmit(this.$root.querySelector('[data-otp-field]')?.form ?? null, controller.status);
      },

      reset() {
        controller.reset();
        this.sync();
      },

      focusCell(index) {
        if (variant !== 'segmented') return;
        this.$root.querySelectorAll('[data-otp-cell]')[index]?.focus();
      },

      cellInput(index, el) {
        const text = controller.clean(el.value);
        if (text.length === 0) {
          controller.clear(index);
          this.sync();
          el.value = '';
          return;
        }
        const next = text.length === 1 ? controller.input(text, index) : controller.paste(text, index);
        this.sync();
        this.syncCells();
        this.focusCell(next);
      },

      cellPaste(event) {
        event.preventDefault();
        const text = event.clipboardData?.getData('text') ?? '';
        const next = controller.paste(text, 0);
        this.sync();
        this.syncCells();
        this.focusCell(next);
      },

      cellKey(index, event) {
        const last = length - 1;
        if (event.key === 'Backspace') {
          event.preventDefault();
          const next = controller.backspace(index);
          this.sync();
          this.syncCells();
          this.focusCell(next);
        } else if (event.key === 'Delete') {
          event.preventDefault();
          controller.clear(index);
          this.sync();
          this.syncCells();
        } else if (event.key === 'ArrowLeft') {
          event.preventDefault();
          this.focusCell(Math.max(index - 1, 0));
        } else if (event.key === 'ArrowRight') {
          event.preventDefault();
          this.focusCell(Math.min(index + 1, last));
        } else if (event.key === 'Home') {
          event.preventDefault();
          this.focusCell(0);
        } else if (event.key === 'End') {
          event.preventDefault();
          this.focusCell(last);
        }
      },

      fieldInput(el) {
        controller.setValue(el.value);
        this.sync();
      },

      // x-bind:value only writes when the bound value changed; a cell the person typed into already
      // holds the typed text, so write the controller's cells through to keep them equal.
      syncCells() {
        this.$root.querySelectorAll('[data-otp-cell]').forEach((cell, i) => {
          if (cell.value !== this.cells[i]) cell.value = this.cells[i];
        });
      },
    };
  });
}

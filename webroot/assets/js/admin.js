// @ts-check
(() => {
  'use strict';
  const forms = Array.from(document.querySelectorAll('form[data-dirty-guard], form[data-editor-action]'))
    .filter(form => form instanceof HTMLFormElement);
  if (!forms.length) return;

  /** @param {HTMLFormElement} form */
  const snapshot = form => JSON.stringify(Array.from(new FormData(form).entries()));
  const initial = new Map(forms.map(form => [form, snapshot(form)]));
  /** @type {Set<HTMLFormElement>} */
  const pending = new Set();
  let listening = false;

  /** @param {BeforeUnloadEvent} event */
  const warn = event => {
    event.preventDefault();
    event.returnValue = '';
  };
  const update = () => {
    const dirty = forms.some(form => form.hasAttribute('data-dirty-guard') && snapshot(form) !== initial.get(form));
    if (dirty && !listening) window.addEventListener('beforeunload', warn);
    if (!dirty && listening) window.removeEventListener('beforeunload', warn);
    listening = dirty;
  };

  /** @param {HTMLFormElement} form @param {string} message */
  function showError(form, message) {
    let notice = form.querySelector('[data-editor-error]');
    if (!notice) {
      notice = document.createElement('p');
      notice.className = 'notice editor-save-error';
      notice.setAttribute('data-editor-error', '');
      notice.setAttribute('role', 'alert');
      notice.setAttribute('tabindex', '-1');
      form.prepend(notice);
    }
    notice.textContent = message;
    if (notice instanceof HTMLElement) notice.focus();
  }

  /** @param {number} status */
  function errorMessage(status) {
    switch (status) {
      case 409: return 'This entry changed since you opened it. Your edits are still here; copy them before loading the current version.';
      case 422: return 'The server rejected the submitted values. Your edits have been preserved.';
      case 401:
      case 403: return 'Your session or authorization is no longer valid. Your edits are still here; sign in in another tab before retrying.';
      case 404: return 'This entry is no longer available. Your edits have been preserved.';
      case 429: return 'Too many requests. Your edits have been preserved.';
      default: return 'The save could not be confirmed. Your edits are still here. Check the current version before retrying.';
    }
  }

  for (const form of forms) {
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('submit', async event => {
      if (typeof fetch !== 'function') {
        initial.set(form, snapshot(form));
        update();
        return;
      }
      event.preventDefault();
      if (pending.has(form)) return;
      const body = new URLSearchParams();
      for (const [key, value] of new FormData(form)) {
        if (typeof value !== 'string') {
          showError(form, 'This editor only accepts text fields.');
          return;
        }
        body.append(key, value);
      }
      pending.add(form);
      form.setAttribute('aria-busy', 'true');
      form.querySelector('[data-editor-error]')?.remove();
      const buttons = Array.from(form.querySelectorAll('button[type="submit"], input[type="submit"]'))
        .filter(button => button instanceof HTMLButtonElement || button instanceof HTMLInputElement);
      const enabled = buttons.filter(button => !button.disabled);
      enabled.forEach(button => { button.disabled = true; });
      const submitted = snapshot(form);
      try {
        const response = await fetch(form.action, {
          method: 'POST', credentials: 'same-origin', redirect: 'manual', body,
          headers: {'Accept': 'text/html, text/plain'},
        });
        if (response.type === 'opaqueredirect' || response.status === 303) {
          initial.set(form, submitted);
          update();
          const target = new URL('/admin', window.location.origin);
          const current = new URLSearchParams(window.location.search);
          for (const key of ['project', 'journal_page', 'journal_search']) {
            const value = current.get(key);
            if (value) target.searchParams.set(key, value);
          }
          target.searchParams.set('saved', '1');
          window.location.assign(target.toString());
          return;
        }
        showError(form, errorMessage(response.status));
      } catch (_) {
        showError(form, errorMessage(0));
      } finally {
        pending.delete(form);
        form.removeAttribute('aria-busy');
        enabled.forEach(button => { button.disabled = false; });
      }
    });
  }
})();

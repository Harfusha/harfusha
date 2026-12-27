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
  /** @type {Set<HTMLFormElement>} */
  const confirmed = new Set();
  let listening = false;

  /** @param {BeforeUnloadEvent} event */
  const warn = event => {
    event.preventDefault();
    event.returnValue = '';
  };
  /** @type {HTMLFormElement|null} */
  let dirtyWitness = null;
  /** @param {HTMLFormElement} form */
  const isDirty = form => form.hasAttribute('data-dirty-guard') && snapshot(form) !== initial.get(form);
  /** @param {HTMLFormElement|null} [preferred] */
  const hasDirty = (preferred = null) => {
    const previous = dirtyWitness;
    if (preferred && isDirty(preferred)) { dirtyWitness = preferred; return true; }
    if (previous && previous !== preferred && isDirty(previous)) return true;
    // When no currently checked form proves the page is dirty, check all
    // other forms before removing the guard, including silent value changes.
    dirtyWitness = null;
    for (const form of forms) {
      if (form === preferred || form === previous || !isDirty(form)) continue;
      dirtyWitness = form;
      return true;
    }
    return false;
  };
  /** @param {HTMLFormElement|null} [preferred] */
  const update = (preferred = null) => {
    const dirty = hasDirty(preferred);
    if (dirty && !listening) window.addEventListener('beforeunload', warn);
    if (!dirty && listening) window.removeEventListener('beforeunload', warn);
    listening = dirty;
    return dirty;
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

  /** @param {HTMLFormElement} form */
  const submitButtons = form => Array.from(form.querySelectorAll('button[type="submit"], input[type="submit"]'))
    .filter(button => button instanceof HTMLButtonElement || button instanceof HTMLInputElement);

  /** @param {HTMLFormElement} form @param {FormData|URLSearchParams} values */
  function revisionScope(form, values) {
    const revision = values.get('revision_token');
    if (typeof revision !== 'string' || !revision) return null;
    const path = new URL(form.action, window.location.origin).pathname;
    const entity = path === '/admin/project' ? values.get('slug')
      : path === '/admin/journal/update' ? values.get('id') : null;
    return typeof entity === 'string' && entity ? JSON.stringify([path, entity, revision]) : null;
  }

  /** @param {HTMLFormElement} form @param {string} message */
  function showSaved(form, message) {
    let notice = form.querySelector('[data-editor-saved]');
    if (!notice) {
      notice = document.createElement('p');
      notice.className = 'notice';
      notice.setAttribute('data-editor-saved', '');
      notice.setAttribute('role', 'status');
      notice.setAttribute('aria-atomic', 'true');
      form.prepend(notice);
    }
    notice.textContent = message;
  }

  /** @param {HTMLFormElement} form @param {URLSearchParams} body */
  function retireConfirmedForms(form, body) {
    const scope = revisionScope(form, body);
    for (const candidate of forms) {
      if (candidate !== form && (!scope || revisionScope(candidate, new FormData(candidate)) !== scope)) continue;
      confirmed.add(candidate);
      submitButtons(candidate).forEach(button => { button.disabled = true; });
      if (candidate !== form) showSaved(candidate, 'This entry was saved through another form. Copy any unsaved edits and reload its current version before saving again.');
    }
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
    form.addEventListener('input', () => update(form));
    form.addEventListener('change', () => update(form));
    form.addEventListener('submit', async event => {
      if (confirmed.has(form)) {
        event.preventDefault();
        showSaved(form, 'Save confirmed. Copy any unsaved edits and reload the current version before saving again.');
        return;
      }
      if (typeof fetch !== 'function') {
        initial.set(form, snapshot(form));
        update(form);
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
      const submitted = JSON.stringify(Array.from(body.entries()));
      pending.add(form);
      form.setAttribute('aria-busy', 'true');
      form.querySelector('[data-editor-error]')?.remove();
      const enabled = submitButtons(form).filter(button => !button.disabled);
      enabled.forEach(button => { button.disabled = true; });
      try {
        const response = await fetch(form.action, {
          method: 'POST', credentials: 'same-origin', redirect: 'manual', body,
          headers: {'Accept': 'text/html, text/plain'},
        });
        if (response.type === 'opaqueredirect' || response.status === 303) {
          initial.set(form, submitted);
          const dirty = update(form);
          retireConfirmedForms(form, body);
          if (dirty || pending.size > 1) {
            showSaved(form, dirty
              ? 'Save confirmed. Unsaved edits are still on this page. Copy them before reloading the current version.'
              : 'Save confirmed. Another save is still in progress. This form needs the current version before saving again.');
            return;
          }
          showSaved(form, 'Save confirmed. Loading the current version…');
          const target = new URL('/admin', window.location.origin);
          const current = new URLSearchParams(window.location.search);
          for (const key of ['project', 'journal_page', 'journal_search']) {
            const value = current.get(key);
            if (value) target.searchParams.set(key, value);
          }
          target.searchParams.set('saved', '1');
          try { window.location.assign(target.toString()); }
          catch (_) { showSaved(form, 'Save confirmed. Reload the current version before saving again.'); }
          return;
        }
        showError(form, errorMessage(response.status));
      } catch (_) {
        showError(form, errorMessage(0));
      } finally {
        pending.delete(form);
        form.removeAttribute('aria-busy');
        if (!confirmed.has(form)) enabled.forEach(button => { button.disabled = false; });
      }
    });
  }
})();

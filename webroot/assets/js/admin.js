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
  /** @type {Map<string, HTMLFormElement>} */
  const pendingScopes = new Map();
  /** @type {Map<HTMLFormElement, 'confirmed'|'superseded'|'uncertain'>} */
  const retired = new Map();
  let listening = false;
  let dirtyState = false;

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
  const updateUnloadGuard = () => {
    // Even an action-only form (publish/reset) can have an unconfirmed POST.
    // Pending state is independent of dirty fields and needs no form rescan.
    const needed = dirtyState || pending.size > 0;
    if (needed && !listening) window.addEventListener('beforeunload', warn);
    if (!needed && listening) window.removeEventListener('beforeunload', warn);
    listening = needed;
  };
  /** @param {HTMLFormElement|null} [preferred] */
  const update = (preferred = null) => {
    dirtyState = hasDirty(preferred);
    updateUnloadGuard();
    return dirtyState;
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

  const siblingSavedMessage = 'This entry was saved through another form. Copy any unsaved edits and reload its current version before saving again.';

  /** @param {HTMLFormElement} form @param {string|null} scope @param {'confirmed'|'uncertain'} outcome */
  function retireForms(form, scope, outcome) {
    for (const candidate of forms) {
      if (candidate !== form && (!scope || revisionScope(candidate, new FormData(candidate)) !== scope)) continue;
      const previous = retired.get(candidate);
      if (outcome === 'uncertain' && (previous === 'confirmed' || previous === 'superseded')) continue;
      if (candidate !== form && previous === 'confirmed') continue;
      retired.set(candidate, outcome === 'confirmed' && candidate !== form ? 'superseded' : outcome);
      submitButtons(candidate).forEach(button => { button.disabled = true; });
      if (candidate !== form) showSaved(candidate, outcome === 'confirmed'
        ? siblingSavedMessage
        : 'A save through another form could not be confirmed. Copy any unsaved edits and check this entry before saving again.');
    }
  }

  const uncertainMessage = 'The save may have been applied. Your edits are still here. Copy them and check the current entry or journal before submitting again.';

  /** @param {HTMLFormElement} form @param {string|null} scope */
  function markUncertain(form, scope) {
    if (retired.get(form) === 'confirmed' || retired.get(form) === 'superseded') return;
    retireForms(form, scope, 'uncertain');
    showError(form, uncertainMessage);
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
      if (retired.has(form)) {
        event.preventDefault();
        if (retired.get(form) === 'confirmed') showSaved(form, 'Save confirmed. Copy any unsaved edits and reload the current version before saving again.');
        else if (retired.get(form) === 'superseded') showSaved(form, siblingSavedMessage);
        else showError(form, uncertainMessage);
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
      const action = form.action;
      const scope = revisionScope(form, body);
      if (scope && pendingScopes.has(scope)) return;
      // Save and reset/publish forms can share the same reviewed revision.
      // Keep that resource single-flight, without blocking edits or writes
      // belonging to another resource.
      const affected = scope
        ? forms.filter(candidate => candidate === form || revisionScope(candidate, new FormData(candidate)) === scope)
        : [form];
      pending.add(form);
      if (scope) pendingScopes.set(scope, form);
      updateUnloadGuard();
      form.setAttribute('aria-busy', 'true');
      form.querySelector('[data-editor-error]')?.remove();
      const enabled = affected.flatMap(candidate => submitButtons(candidate)
        .filter(button => !button.disabled).map(button => ({candidate, button})));
      enabled.forEach(({button}) => { button.disabled = true; });
      const pendingNotices = affected.filter(candidate => candidate !== form && !retired.has(candidate)).map(candidate => {
        const notice = document.createElement('p');
        notice.className = 'notice';
        notice.setAttribute('role', 'status');
        notice.setAttribute('data-editor-pending-scope', '');
        notice.textContent = 'Another save for this revision is in progress. Wait for its result before submitting.';
        candidate.prepend(notice);
        return notice;
      });
      try {
        const response = await fetch(action, {
          method: 'POST', credentials: 'same-origin', redirect: 'manual', body,
          headers: {'Accept': 'text/html, text/plain', 'X-Harfusha-Editorial-Response': 'receipt-v1'},
        });
        // A manual redirect is opaque: neither its status nor its destination
        // proves this exact editorial transaction committed.
        const sameResponse = response.type === 'basic' && response.redirected === false && response.url === action;
        if (sameResponse && response.status === 204 &&
            response.headers.get('X-Harfusha-Editorial-Receipt') === 'save-v1') {
          initial.set(form, submitted);
          const dirty = update(form);
          retireForms(form, scope, 'confirmed');
          if (dirty || pending.size > 1) {
            showSaved(form, dirty
              ? 'Save confirmed. Unsaved edits are still on this page. Copy them before reloading the current version.'
              : 'Save confirmed. Another save is still in progress. This form needs the current version before saving again.');
            return;
          }
          // An unrelated confirmed save does not resolve an earlier possible
          // commit. Keep its exact retired forms and review notice on this page.
          // Explicit navigation/reload remains available to the editor.
          for (const outcome of retired.values()) {
            if (outcome === 'uncertain') {
              showSaved(form, 'Save confirmed. Another save is still unconfirmed. Check its current entry before reloading this page.');
              return;
            }
          }
          showSaved(form, 'Save confirmed. Loading the current version…');
          const target = new URL('/admin', window.location.origin);
          const current = new URLSearchParams(window.location.search);
          for (const key of ['project', 'journal_page', 'journal_search']) {
            const value = current.get(key);
            if (value) target.searchParams.set(key, value);
          }
          target.searchParams.set('saved', '1');
          if (new URL(action, window.location.origin).pathname === '/admin/journal/update') {
            target.hash = 'manage-notes';
          }
          // This exact save is confirmed, no other write is pending, and the
          // dirty witness is clean. Do not prompt on our own confirmed reload.
          pending.delete(form);
          updateUnloadGuard();
          try { window.location.assign(target.toString()); }
          catch (_) { showSaved(form, 'Save confirmed. Reload the current version before saving again.'); }
          return;
        }
        if (sameResponse && [401, 403, 404, 409, 422, 429].includes(response.status)) {
          // A sibling may have already retired this same revision while the
          // response was in flight. Its authority must not be re-enabled.
          if (!retired.has(form)) showError(form, errorMessage(response.status));
        } else {
          markUncertain(form, scope);
        }
      } catch (_) {
        markUncertain(form, scope);
      } finally {
        pending.delete(form);
        if (scope && pendingScopes.get(scope) === form) pendingScopes.delete(scope);
        updateUnloadGuard();
        form.removeAttribute('aria-busy');
        pendingNotices.forEach(notice => notice.remove());
        enabled.forEach(({candidate, button}) => {
          if (!retired.has(candidate)) button.disabled = false;
        });
      }
    });
  }
})();

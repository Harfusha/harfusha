(() => {
  'use strict';
  /** @param {string} selector @param {ParentNode} [parent] @returns {HTMLElement|null} */
  const $ = (selector, parent = document) => /** @type {HTMLElement|null} */ (parent.querySelector(selector));
  /** @param {string} selector @param {ParentNode} [parent] @returns {HTMLElement[]} */
  const $$ = (selector, parent = document) => Array.from(parent.querySelectorAll(selector)).filter((item) => item instanceof HTMLElement);
  const language = document.body.dataset.language === 'en' ? 'en' : 'cs';
  /** @param {string} cs @param {string} en */
  const local = (cs, en) => language === 'en' ? en : cs;

  /** Only existing, stable panel IDs participate in shared links.
   * @param {HTMLElement[]} panels
   */
  const panelFromHash = panels => {
    const hash = typeof window !== 'undefined' ? window.location?.hash : '';
    return panels.find(panel => panel.id && hash === '#' + panel.id) || null;
  };
  /** @param {HTMLElement} panel */
  const rememberPanel = panel => {
    if (!panel.id || !/^[a-z0-9-]+$/.test(panel.id) || typeof window === 'undefined') return;
    const hash = '#' + panel.id;
    if (window.location.hash === hash) return;
    try {
      window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search + hash);
      window.dispatchEvent(new Event('portfolio:locationchange'));
    } catch {
      // The selected lab remains usable when history changes are unavailable.
    }
  };
  /** @param {() => void} listener */
  const watchPanelHash = listener => {
    if (typeof window !== 'undefined') window.addEventListener?.('hashchange', listener);
  };

  function initLifecycleLab() {
    const root = $('[data-lifecycle-lab]');
    if (!root) return;
    const interactive = $('[data-lifecycle-interactive]', root);
    const fallback = $('[data-lifecycle-fallback]', root);
    const tabs = $$('[data-lifecycle-tab]', root);
    const panels = $$('[data-lifecycle-panel]', root);
    const ids = tabs.map(tab => tab.dataset.lifecycleTab);
    if (!interactive || !fallback || !ids.length || ids.some(id => !id)
      || new Set(ids).size !== ids.length || panels.length !== ids.length
      || !ids.every(id => panels.filter(panel => panel.dataset.lifecyclePanel === id).length === 1)) return;
    const active = tabs.filter(tab => tab.classList.contains('active'));
    if (active.length !== 1 || panels.filter(panel => !panel.hidden).length !== 1
      || !panels.some(panel => panel.dataset.lifecyclePanel === active[0].dataset.lifecycleTab && !panel.hidden)) return;
    const selectScenario = (targetId, updateHash = false) => {
      const targetPanel = panels.find(p => p.dataset.lifecyclePanel === targetId);
      const targetTab = tabs.find(t => t.dataset.lifecycleTab === targetId);
      if (!targetPanel || !targetTab) return;
      const restoreFocus = panels.some(p => p !== targetPanel && p.contains?.(document.activeElement));
      tabs.forEach(t => {
        const active = t === targetTab;
        t.classList.toggle('active', active);
        t.setAttribute('aria-pressed', String(active));
      });
      panels.forEach(p => {
        const active = p === targetPanel;
        p.classList.toggle('active', active);
        p.hidden = !active;
      });
      if (restoreFocus) targetTab.focus();
      if (updateHash) rememberPanel(targetPanel);
    };
    tabs.forEach(tab => tab.addEventListener('click', () => selectScenario(tab.dataset.lifecycleTab, true)));
    const selectHash = () => {
      const panel = panelFromHash(panels);
      if (panel) selectScenario(panel.dataset.lifecyclePanel);
    };
    selectHash();
    watchPanelHash(selectHash);
    interactive.hidden = false;
    fallback.hidden = true;
  }
  initLifecycleLab();

  function initConcurrencyLab() {
    const root = $('[data-concurrency-lab]');
    const dataEl = $('#concurrency-lab-data');
    if (!root || !dataEl) return;
    let scenarios;
    try { scenarios = JSON.parse(dataEl.textContent || '[]'); } catch { return; }
    if (!Array.isArray(scenarios) || !scenarios.length) return;
    const localized = value => value && typeof value.cs === 'string' && typeof value.en === 'string';
    if (!scenarios.every(s => s && typeof s.id === 'string' && /^[a-z0-9-]+$/.test(s.id)
      && Array.isArray(s.steps) && s.steps.length > 0
      && s.steps.every((step, index) => step && step.step_number === index + 1
        && localized(step.actor) && localized(step.action)
        && ['client_a_state', 'db_state', 'client_b_state', 'status', 'sql'].every(key => typeof step[key] === 'string')))) return;
    const ids = scenarios.map(s => s.id);
    if (new Set(ids).size !== ids.length) return;

    const interactive = $('[data-concurrency-interactive]', root);
    const fallback = $('[data-concurrency-fallback]', root);
    const tabs = $$('[data-concurrency-tab]', root);
    const panels = $$('[data-concurrency-panel]', root);
    const prevBtn = /** @type {HTMLButtonElement|null} */ ($('[data-concurrency-step-prev]', root));
    const nextBtn = /** @type {HTMLButtonElement|null} */ ($('[data-concurrency-step-next]', root));
    const resetBtn = $('[data-concurrency-reset]', root);
    const announcement = $('[data-concurrency-announcement]', root);
    if (!interactive || !fallback || !prevBtn || !nextBtn || !resetBtn || !announcement
      || tabs.length !== ids.length || panels.length !== ids.length
      || !ids.every(id => tabs.filter(tab => tab.dataset.concurrencyTab === id).length === 1
        && panels.filter(panel => panel.dataset.concurrencyPanel === id).length === 1)) return;
    const active = tabs.filter(tab => tab.classList.contains('active'));
    if (active.length !== 1 || panels.filter(panel => !panel.hidden).length !== 1
      || !panels.some(panel => panel.dataset.concurrencyPanel === active[0].dataset.concurrencyTab && !panel.hidden)) return;
    if (!scenarios.every(s => {
      const panel = panels.find(p => p.dataset.concurrencyPanel === s.id);
      if (!panel) return false;
      const action = $('[data-action-text]', panel);
      const markers = $$('.marker-item', panel);
      return ['[data-current-step-num]', '[data-actor-a-state]', '[data-db-state]', '[data-actor-b-state]',
        '[data-sql-status]', '[data-sql-code]'].every(selector => Boolean($(selector, panel)))
        && action && $('strong', action) && $('span', action)
        && markers.length === s.steps.length
        && markers.every((marker, index) => $('[data-step-jump]', marker)?.dataset.stepJump === String(index));
    })) return;

    let activeScenarioId = active[0].dataset.concurrencyTab || scenarios[0].id;
    let currentStepIdx = 0;

    const renderStep = (announce = true) => {
      const scenario = scenarios.find(s => s.id === activeScenarioId);
      if (!scenario) return;
      const panel = $(`[data-concurrency-panel="${activeScenarioId}"]`, root);
      if (!panel) return;
      const steps = scenario.steps || [];
      if (!steps.length) return;
      if (currentStepIdx >= steps.length) currentStepIdx = steps.length - 1;
      if (currentStepIdx < 0) currentStepIdx = 0;

      const step = steps[currentStepIdx];
      const stepNum = $('[data-current-step-num]', panel);
      const actorA = $('[data-actor-a-state]', panel);
      const dbBox = $('[data-db-state]', panel);
      const actorB = $('[data-actor-b-state]', panel);
      const actionText = $('[data-action-text]', panel);
      const sqlStatus = $('[data-sql-status]', panel);
      const sqlCode = $('[data-sql-code]', panel);
      const markers = $$('.marker-item', panel);

      if (stepNum) stepNum.textContent = String(step.step_number);
      if (actorA) actorA.textContent = step.client_a_state;
      if (dbBox) dbBox.textContent = step.db_state;
      if (actorB) actorB.textContent = step.client_b_state;
      if (actionText) {
        const strong = $('strong', actionText);
        const span = $('span', actionText);
        if (strong) strong.textContent = (step.actor[language] || step.actor.cs) + ': ';
        if (span) span.textContent = step.action[language] || step.action['cs'];
      }
      if (sqlStatus) sqlStatus.textContent = step.status;
      if (sqlCode) sqlCode.textContent = step.sql;

      markers.forEach((m, idx) => {
        m.classList.toggle('current', idx === currentStepIdx);
        m.classList.toggle('passed', idx < currentStepIdx);
        const markerButton = $('[data-step-jump]', m);
        if (idx === currentStepIdx) markerButton?.setAttribute('aria-current', 'step');
        else markerButton?.removeAttribute('aria-current');
      });
      if (announce && announcement) {
        const actor = step.actor[language] || step.actor.cs;
        const action = step.action[language] || step.action.cs;
        announcement.textContent = `${local('Krok', 'Step')} ${step.step_number} ${local('z', 'of')} ${steps.length}. ${actor}: ${action}`;
      }

      // Disabling the focused direction can drop keyboard focus to the page.
      const focused = document.activeElement;
      if (prevBtn) prevBtn.disabled = currentStepIdx === 0;
      if (nextBtn) nextBtn.disabled = currentStepIdx >= steps.length - 1;
      if ((focused === prevBtn && prevBtn?.disabled) || (focused === nextBtn && nextBtn?.disabled)) {
        const opposite = focused === prevBtn ? nextBtn : prevBtn;
        if (opposite && !opposite.disabled) opposite.focus();
        else if (markers[currentStepIdx]) $('[data-step-jump]', markers[currentStepIdx])?.focus();
      }
    };

    const selectScenario = (targetId, updateHash = false, announce = true) => {
      const targetPanel = panels.find(p => p.dataset.concurrencyPanel === targetId);
      const targetTab = tabs.find(t => t.dataset.concurrencyTab === targetId);
      if (!targetPanel || !targetTab || !targetId) return;
      const restoreFocus = panels.some(p => p !== targetPanel && p.contains?.(document.activeElement));
      activeScenarioId = targetId;
      currentStepIdx = 0;
      tabs.forEach(t => {
        const active = t === targetTab;
        t.classList.toggle('active', active);
        t.setAttribute('aria-pressed', String(active));
      });
      panels.forEach(p => {
        const active = p === targetPanel;
        p.classList.toggle('active', active);
        p.hidden = !active;
        if (!active) $$('[data-step-jump]', p).forEach(marker => marker.removeAttribute('aria-current'));
      });
      renderStep(announce);
      if (restoreFocus) targetTab.focus();
      if (updateHash) rememberPanel(targetPanel);
    };
    tabs.forEach(tab => tab.addEventListener('click', () => selectScenario(tab.dataset.concurrencyTab, true)));

    panels.forEach(panel => {
      $$('[data-step-jump]', panel).forEach(btn => {
        btn.addEventListener('click', () => {
          const idx = parseInt(btn.dataset.stepJump || '0', 10);
          if (!isNaN(idx)) {
            currentStepIdx = idx;
            renderStep();
          }
        });
      });
    });

    prevBtn?.addEventListener('click', () => {
      if (currentStepIdx > 0) {
        currentStepIdx--;
        renderStep();
      }
    });

    nextBtn?.addEventListener('click', () => {
      const scenario = scenarios.find(s => s.id === activeScenarioId);
      if (scenario && currentStepIdx < (scenario.steps || []).length - 1) {
        currentStepIdx++;
        renderStep();
      }
    });

    resetBtn?.addEventListener('click', () => {
      currentStepIdx = 0;
      renderStep();
    });

    const initialPanel = panelFromHash(panels);
    if (initialPanel) selectScenario(initialPanel.dataset.concurrencyPanel, false, false);
    else renderStep(false);
    watchPanelHash(() => {
      const panel = panelFromHash(panels);
      if (panel) selectScenario(panel.dataset.concurrencyPanel);
    });
    interactive.hidden = false;
    fallback.hidden = true;
  }
  initConcurrencyLab();

  function initTypeSafetyLab() {
    const root = $('[data-type-safety-lab]');
    if (!root) return;
    const controls = $('[data-ts-controls]', root);
    if (!controls) return;
    const tabs = $$('[data-ts-tab]', controls);
    const panels = $$('[data-ts-panel]', root);
    const modes = ['before', 'after'];
    if (tabs.length !== modes.length || panels.length !== modes.length || !modes.every(mode => {
      const matchTabs = tabs.filter(t => t.dataset.tsTab === mode);
      const matchPanels = panels.filter(p => p.dataset.tsPanel === mode);
      return matchTabs.length === 1 && matchPanels.length === 1 &&
        !!matchPanels[0].id && matchTabs[0].getAttribute('aria-controls') === matchPanels[0].id;
    })) return;
    const selectMode = (mode, updateHash = false) => {
      const targetPanel = panels.find(p => p.dataset.tsPanel === mode);
      const targetTab = tabs.find(t => t.dataset.tsTab === mode);
      if (!targetPanel || !targetTab) return;
      const restoreFocus = panels.some(p => p !== targetPanel && p.contains?.(document.activeElement));
      tabs.forEach(t => {
        const active = t === targetTab;
        t.classList.toggle('active', active);
        t.setAttribute('aria-pressed', String(active));
      });
      panels.forEach(p => {
        const active = p === targetPanel;
        p.classList.toggle('active', active);
        p.hidden = !active;
      });
      if (restoreFocus) targetTab.focus();
      if (updateHash) rememberPanel(targetPanel);
    };
    try {
      tabs.forEach(tab => tab.addEventListener('click', () => selectMode(tab.dataset.tsTab, true)));
      selectMode(panelFromHash(panels)?.dataset.tsPanel || 'before');
      watchPanelHash(() => {
        const panel = panelFromHash(panels);
        if (panel) selectMode(panel.dataset.tsPanel);
      });
      controls.hidden = false;
    } catch {
      // The server-rendered comparison remains readable if enhancement fails.
      panels.forEach(panel => { panel.hidden = false; });
      controls.hidden = true;
    }
  }
  initTypeSafetyLab();

  function initContextLab() {
    const root = $('[data-context-lab]');
    if (!root) return;
    /** @type {Record<string, {query:string,result:string,files:Array<{path:string,code:string}>}>} */
    const scenarios = {
      'symbol-def': {
        query: local('Najdi definici LoginLimiter', 'Find the LoginLimiter definition'),
        result: local('1 přesná definice', '1 exact definition'),
        files: [{
          path: 'tests/fixtures/context-demo/src/Auth/LoginLimiter.php:6-12',
          code: `final class LoginLimiter
{
    public function allows(string $address): bool
    {
        return $address !== '';
    }
}`,
        }],
      },
      'multi-ref': {
        query: local('Kde se LoginLimiter používá?', 'Where is LoginLimiter used?'),
        result: local('3 související místa', '3 related locations'),
        files: [
          {
            path: 'tests/fixtures/context-demo/src/Auth/LoginLimiter.php:6-12',
            code: `final class LoginLimiter
{
    public function allows(string $address): bool
    {
        return $address !== '';
    }
}`,
          },
          {
            path: 'tests/fixtures/context-demo/src/Http/RateLimitMiddleware.php:6-18',
            code: `use Demo\\Auth\\LoginLimiter;

final class RateLimitMiddleware
{
    public function __construct(private LoginLimiter $limiter)
    {
    }

    public function allows(string $address): bool
    {
        return $this->limiter->allows($address);
    }
}`,
          },
          {
            path: 'tests/fixtures/context-demo/tests/Auth/LoginLimiterTest.php:6-15',
            code: `use Demo\\Auth\\LoginLimiter;
use PHPUnit\\Framework\\TestCase;

final class LoginLimiterTest extends TestCase
{
    public function testAllowsNonEmptyAddress(): void
    {
        self::assertTrue((new LoginLimiter())->allows('127.0.0.1'));
    }
}`,
          },
        ],
      },
      'ambiguous': {
        query: local('Najdi symbol RequestBudget', 'Find the RequestBudget symbol'),
        result: local('Žádná shoda', 'No matches'),
        files: [],
      },
    };

    const interactive = $('[data-context-interactive]', root);
    const fallback = $('[data-context-fallback]', root);
    const query = $('[data-context-query]', root);
    const result = $('[data-context-result]', root);
    const results = $('[data-context-results]', root);
    const tabs = $$('[data-context-scenario]', root);
    const ids = tabs.map(tab => tab.dataset.contextScenario);
    const active = tabs.filter(tab => tab.classList.contains('active'));
    if (!interactive || !fallback || !query || !result || !results || active.length !== 1
      || ids.length !== Object.keys(scenarios).length || new Set(ids).size !== ids.length
      || !ids.every(id => id && Object.hasOwn(scenarios, id))) return;
    /** @param {{query:string,result:string,files:Array<{path:string,code:string}>}} data */
    const render = data => {
      query.textContent = data.query;
      result.textContent = data.result;
      results.replaceChildren(...data.files.map(file => {
        const article = document.createElement('article');
        article.className = 'context-fixture-result';
        const path = document.createElement('p');
        path.className = 'provenance-path';
        path.textContent = file.path;
        const pre = document.createElement('pre');
        pre.className = 'code-content';
        pre.setAttribute('role', 'region');
        pre.setAttribute('tabindex', '0');
        pre.setAttribute('aria-label', file.path);
        const code = document.createElement('code');
        code.dataset.provenanceCode = '';
        code.textContent = file.code;
        pre.append(code);
        article.append(path, pre);
        return article;
      }));
      if (data.files.length === 0) {
        const empty = document.createElement('p');
        empty.textContent = local('Ve fixture repozitáři nebyl nalezen žádný odpovídající symbol.', 'No matching symbol was found in the fixture repository.');
        results.append(empty);
      }
    };
    const selectScenario = (scenarioKey, updateHash = false) => {
      const target = tabs.find(tab => tab.dataset.contextScenario === scenarioKey);
      if (!target || !scenarioKey || !Object.hasOwn(scenarios, scenarioKey)) return;
      const data = scenarios[scenarioKey];
      const restoreFocus = results.contains?.(document.activeElement);
      tabs.forEach(t => {
        const active = t === target;
        t.classList.toggle('active', active);
        t.setAttribute('aria-pressed', String(active));
      });
      render(data);
      if (restoreFocus) target.focus();
      if (updateHash && target.id === 'context-lab-' + scenarioKey) rememberPanel(target);
    };
    try {
      const initial = panelFromHash(tabs);
      selectScenario(initial && initial.id === 'context-lab-' + initial.dataset.contextScenario
        ? initial.dataset.contextScenario : active[0].dataset.contextScenario);
      tabs.forEach(tab => tab.addEventListener('click', () => selectScenario(tab.dataset.contextScenario, true)));
      watchPanelHash(() => {
        const tab = panelFromHash(tabs);
        if (tab && tab.id === 'context-lab-' + tab.dataset.contextScenario) selectScenario(tab.dataset.contextScenario);
      });
      interactive.hidden = false;
      fallback.hidden = true;
    } catch {
      interactive.hidden = true;
      fallback.hidden = false;
    }
  }
  initContextLab();

  function initMesh2CadLab() {
    const root = $('[data-mesh2cad-lab]');
    if (!root) return;
    /** @type {Record<string, {format:string,entities:string,accuracy:string,editability:string,desc:string}>} */
    const stages = {
      'raw-scan': {
        format: 'STL / OBJ (Mesh)',
        entities: local('42 800 trojúhelníků', '42,800 triangles'),
        accuracy: local('Neměřeno', 'Not measured'),
        editability: local('Needitovatelné (pouze polygonální síť)', 'Non-editable (raw triangles only)'),
        desc: local('Surový výstup ze skeneru obsahuje tisíce aproximačních plošek. Nelze v něm měnit průměry otvorů, tloušťky stěn ani exportovat do výrobního formátu STEP.', 'Raw scanner output consists of thousands of triangulated facets. Wall thicknesses, hole diameters, and chamfers cannot be parametrically edited or exported as manufacturing STEP solids.'),
      },
      'segmented': {
        format: local('Segmentovaná síť (RANSAC)', 'Segmented Mesh (RANSAC)'),
        entities: local('14 rovinných + 4 válcové oblasti', '14 planar + 4 cylindrical regions'),
        accuracy: local('Neměřeno', 'Not measured'),
        editability: local('Označené oblasti (detekce hranic prvků)', 'Region-tagged (feature boundary detection)'),
        desc: local('Algoritmy detekují geometrická primitiva (roviny, válce, kužely) segmentací normál povrchu a shlukováním bodů.', 'Algorithms detect geometric primitives (planes, cylinders, cones) by segmenting surface normals and clustering point cloud clusters.'),
      },
      'analytical-cad': {
        format: 'STEP / IGES B-Rep (CAD Solid)',
        entities: local('6 analytických ploch, 2 otvory', '6 analytical faces, 2 hole features'),
        accuracy: local('Neměřeno', 'Not measured'),
        editability: local('Koncepční ilustrace', 'Conceptual illustration'),
        desc: local('Ilustrační fáze převodu. Skutečný STEP export ani jeho editovatelnost nejsou doloženy.', 'Illustrative conversion stage. No real STEP export or editability has been verified.'),
      },
    };

    const interactive = $('[data-cad-interactive]', root);
    const fallback = $('[data-cad-fallback]', root);
    const tabs = $$('[data-cad-stage]', root);
    const layers = Array.from(root.querySelectorAll('[data-layer]'));
    const ids = tabs.map(tab => tab.dataset.cadStage);
    const layerIds = layers.map(layer => layer.getAttribute('data-layer'));
    const active = tabs.filter(tab => tab.classList.contains('active'));
    const visibleLayers = layers.filter(layer => !layer.classList.contains('hidden'));
    const formatEl = $('[data-cad-format]', root);
    const entitiesEl = $('[data-cad-entities]', root);
    const accuracyEl = $('[data-cad-accuracy]', root);
    const editabilityEl = $('[data-cad-editability]', root);
    const descEl = $('[data-cad-desc]', root);
    if (!interactive || !fallback || !formatEl || !entitiesEl || !accuracyEl || !editabilityEl || !descEl
      || active.length !== 1 || visibleLayers.length !== 1
      || visibleLayers[0].getAttribute('data-layer') !== active[0].dataset.cadStage
      || ids.length !== Object.keys(stages).length || new Set(ids).size !== ids.length
      || layerIds.length !== ids.length || new Set(layerIds).size !== layerIds.length
      || !ids.every(id => id && Object.hasOwn(stages, id) && layerIds.includes(id))) return;
    const selectStage = (stageKey, updateHash = false) => {
      const target = tabs.find(tab => tab.dataset.cadStage === stageKey);
      if (!target || !stageKey || !Object.hasOwn(stages, stageKey)) return;
      const data = stages[stageKey];
      tabs.forEach(t => {
        const active = t === target;
        t.classList.toggle('active', active);
        t.setAttribute('aria-pressed', String(active));
      });
      layers.forEach(layer => {
        layer.classList.toggle('hidden', layer.getAttribute('data-layer') !== stageKey);
      });
      formatEl.textContent = data.format;
      entitiesEl.textContent = data.entities;
      accuracyEl.textContent = data.accuracy;
      editabilityEl.textContent = data.editability;
      descEl.textContent = data.desc;
      if (updateHash && target.id === 'mesh2cad-stage-' + stageKey) rememberPanel(target);
    };
    try {
      const initial = panelFromHash(tabs);
      selectStage(initial && initial.id === 'mesh2cad-stage-' + initial.dataset.cadStage
        ? initial.dataset.cadStage : active[0].dataset.cadStage);
      tabs.forEach(tab => tab.addEventListener('click', () => selectStage(tab.dataset.cadStage, true)));
      watchPanelHash(() => {
        const tab = panelFromHash(tabs);
        if (tab && tab.id === 'mesh2cad-stage-' + tab.dataset.cadStage) selectStage(tab.dataset.cadStage);
      });
      interactive.hidden = false;
      fallback.hidden = true;
    } catch {
      interactive.hidden = true;
      fallback.hidden = false;
    }
  }
  initMesh2CadLab();
})();

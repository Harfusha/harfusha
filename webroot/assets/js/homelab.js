(() => {
  'use strict';
  /** @param {string} selector @param {ParentNode} [parent] @returns {HTMLElement|null} */
  const $ = (selector, parent = document) => /** @type {HTMLElement|null} */ (parent.querySelector(selector));
  /** @param {string} selector @param {ParentNode} [parent] @returns {HTMLElement[]} */
  const $$ = (selector, parent = document) => Array.from(parent.querySelectorAll(selector)).filter((item) => item instanceof HTMLElement);
  const language = document.body.dataset.language === 'en' ? 'en' : 'cs';
  /** @param {string} cs @param {string} en */
  const local = (cs, en) => language === 'en' ? en : cs;
  /** @typedef {{id:string,name:string,x:number,y:number,kind:string,depends?:string[],services?:string[],tech?:string[],description_cs?:string,description_en?:string}} LabNode */
  /** @typedef {{id:string,path:string[],title_cs:string,title_en:string,description_cs:string,description_en:string,steps_cs:string[],steps_en:string[]}} LabFlow */
  /** @typedef {{available:boolean,firstFailed:string|null,steps:Array<{id:string,available:boolean}>}} FlowStatus */
  /** @type {{affectedNodes:(nodes:LabNode[],failedIds:string[])=>string[],traceFlow:(nodes:LabNode[],flow:LabFlow,failedIds:string[])=>FlowStatus}|undefined} */
  const core = /** @type {Window & {HarfushaLabCore?: {affectedNodes:(nodes:LabNode[],failedIds:string[])=>string[],traceFlow:(nodes:LabNode[],flow:LabFlow,failedIds:string[])=>FlowStatus}}} */ (window).HarfushaLabCore;

  function initHomelab() {
    const root = $('[data-homelab]'), fallback = $('[data-homelab-fallback]');
    const json = $('#topology-data'), flowsJson = $('#topology-flows');
    if (!root || !json || !flowsJson || !core
      || typeof core.affectedNodes !== 'function' || typeof core.traceFlow !== 'function') return;
    /** @type {LabNode[]} */
    let nodes;
    /** @type {LabFlow[]} */
    let flows;
    try { nodes = JSON.parse(json.textContent || 'null'); flows = JSON.parse(flowsJson.textContent || 'null'); } catch { return; }
    if (!Array.isArray(nodes) || nodes.length < 2 || !Array.isArray(flows) || !flows.length) return;
    const devices = $('[data-lab-devices]', root), modeButtons = $$('[data-lab-view]', root), failureMode = /** @type {HTMLInputElement|null} */ ($('[data-failure-mode]', root));
    const inspectorName = $('[data-lab-name]', root), description = $('[data-lab-description]', root), tech = $('[data-lab-tech]', root), services = $('[data-lab-services]', root), note = $('[data-lab-note]', root), index = $('[data-lab-index]', root);
    const flowToolbar = $('[data-flow-toolbar]', root), flowSelect = /** @type {HTMLSelectElement|null} */ ($('[data-flow-select]', root));
    const flowInspector = $('[data-flow-inspector]', root), flowTitle = $('[data-flow-title]', root);
    const flowDescription = $('[data-flow-description]', root), flowSteps = $('[data-flow-steps]', root), flowResult = $('[data-flow-result]', root);
    /** @param {string} id */
    const hasView = id => modeButtons.some(button => button.dataset.labView === id);
    if (!devices || !hasView('services') || !hasView('flows') || !failureMode || !inspectorName || !description || !tech || !services || !note || !index || !flowToolbar || !flowSelect || !flowInspector || !flowTitle || !flowDescription || !flowSteps || !flowResult) return;
    let currentFlow = flows[0];
    let selected = 'pi', view = 'services';
    const knockedOut = new Set();
    const nodeMap = new Map(nodes.map(n => [n.id, n]));
    const initialLabHash = window.location.hash.replace(/^#node-/, '').replace(/^#/, '');
    if (initialLabHash && nodeMap.has(initialLabHash)) {
      selected = initialLabHash;
    }
    if (!nodeMap.has(selected)) return;
    const edgeSvg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    edgeSvg.classList.add('lab-topology-edges');
    edgeSvg.setAttribute('viewBox', '0 0 1000 600');
    edgeSvg.setAttribute('preserveAspectRatio', 'none');
    edgeSvg.setAttribute('aria-hidden', 'true');
    /** @type {Array<{line:SVGLineElement,parentId:string,nodeId:string}>} */
    const edges = [];
    nodes.forEach(node => (node.depends || []).forEach(parentId => {
      const parent = nodeMap.get(parentId);
      if (!parent) return;
      const line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
      line.setAttribute('x1', String(parent.x));
      line.setAttribute('y1', String(parent.y));
      line.setAttribute('x2', String(node.x));
      line.setAttribute('y2', String(node.y));
      edgeSvg.append(line);
      edges.push({ line, parentId, nodeId: node.id });
    }));
    /** @param {number} count @param {string[]} cs @param {string[]} en */
    const countLabel = (count, cs, en) => language === 'en'
      ? `${count} ${count === 1 ? en[0] : en[1]}`
      : `${count} ${count === 1 ? cs[0] : count < 5 && count > 1 ? cs[1] : cs[2]}`;
    const unavailable = () => new Set(core.affectedNodes(nodes, [...knockedOut]));
    const render = () => {
      const down = unavailable();
      /** @param {string} id */
      const up = id => !down.has(id);
      const selectedNode = nodeMap.get(selected);
      if (!selectedNode) return false;
      edges.forEach(({line, parentId, nodeId}) => {
        const onFlow = view === 'flows' && currentFlow.path.includes(parentId) && currentFlow.path.includes(nodeId);
        const related = view === 'dependencies' && (selected === parentId || selected === nodeId);
        line.classList.toggle('is-in-path', onFlow || related);
        line.classList.toggle('is-down', !up(parentId) || !up(nodeId));
      });
      flowToolbar.classList.toggle('hidden', view !== 'flows');
      flowInspector.classList.toggle('hidden', view !== 'flows');
      devices.replaceChildren(edgeSvg, ...nodes.map(node => {
        const active = node.id === selected;
        const alive = up(node.id);
        const inPath = view === 'flows' && currentFlow.path.includes(node.id);
        const upstream = (selectedNode.depends || []).includes(node.id);
        const downstream = (node.depends || []).includes(selected);
        const related = view === 'dependencies' && (upstream || downstream);
        const detail = view === 'services'
          ? countLabel((node.services || []).length, ['služba', 'služby', 'služeb'], ['service', 'services'])
          : view === 'dependencies'
            ? active
              ? local('Vybraný uzel', 'Selected node')
              : upstream
                ? local('Vyžadováno uzlem', 'Required by node')
                : downstream
                  ? local('Závisí na uzlu', 'Depends on node')
                : countLabel((node.depends || []).length, ['závislost', 'závislosti', 'závislostí'], ['dependency', 'dependencies'])
            : inPath ? local('Na trase', 'On the route') : (node.tech || []).slice(0, 2).join(' · ') || node.kind;

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'lab-device';
        button.id = 'node-' + node.id;
        button.style.left = `${node.x / 10}%`;
        button.style.top = `${node.y / 6}%`;
        button.classList.toggle('is-selected', active);
        button.classList.toggle('is-in-path', inPath || related);
        button.classList.toggle('is-down', !alive);
        button.dataset.labNodeId = node.id;
        button.setAttribute('aria-pressed', String(active));
        button.setAttribute('aria-label', node.name + ' ' + detail + (alive ? '' : local(' · nedostupné v simulaci', ' · unavailable in simulation')));

        const name = document.createElement('strong');
        name.textContent = node.name;
        const sub = document.createElement('span');
        sub.textContent = detail;
        const availability = document.createElement('span');
        availability.className = 'lab-device-state';
        availability.textContent = alive ? local('Dostupné', 'Available') : local('Nedostupné', 'Unavailable');
        button.append(name, sub, availability);

        button.addEventListener('click', () => {
          if (failureMode.checked && node.id !== 'internet') {
            if (knockedOut.has(node.id)) knockedOut.delete(node.id);
            else knockedOut.add(node.id);
          }
          selectNode(node.id);
        });
        return button;
      }));
      const node = nodeMap.get(selected);
      if (!node) return false;
      inspectorName.textContent = node.name;
      description.textContent = (language === 'en' ? node.description_en : node.description_cs) || '';
      index.textContent = String(nodes.indexOf(node)+1).padStart(2,'0');
      tech.replaceChildren(...(node.tech||[]).map(label => { const e=document.createElement('span');e.textContent=label;return e; }));
      if (view === 'dependencies') {
        const depItems = [];
        const upstreamNodes = nodes.filter(n => (node.depends || []).includes(n.id));
        const downstreamNodes = nodes.filter(n => (n.depends || []).includes(node.id));

        const upHeader = document.createElement('li');
        upHeader.className = 'dependency-header';
        upHeader.innerHTML = `<strong>${local('Vyžaduje (upstream):', 'Requires (upstream):')}</strong>`;
        depItems.push(upHeader);

        if (upstreamNodes.length === 0) {
          const none = document.createElement('li');
          none.className = 'dependency-item-muted';
          none.textContent = local('— žádné další závislosti v modelu', '— no further dependencies in model');
          depItems.push(none);
        } else {
          upstreamNodes.forEach(un => {
            const li = document.createElement('li');
            li.className = 'dependency-item';
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'inline-dep-btn';
            btn.textContent = `→ ${un.name}`;
            btn.title = local(`Přepnout na ${un.name}`, `Switch to ${un.name}`);
            btn.addEventListener('click', () => {
              selectNode(un.id);
            });
            li.append(btn);
            depItems.push(li);
          });
        }

        const downHeader = document.createElement('li');
        downHeader.className = 'dependency-header';
        downHeader.innerHTML = `<strong>${local('Závislá zařízení (downstream):', 'Depended on by (downstream):')}</strong>`;
        depItems.push(downHeader);

        if (downstreamNodes.length === 0) {
          const none = document.createElement('li');
          none.className = 'dependency-item-muted';
          none.textContent = local('— žádná závislá zařízení', '— no dependent devices');
          depItems.push(none);
        } else {
          downstreamNodes.forEach(dn => {
            const li = document.createElement('li');
            li.className = 'dependency-item';
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'inline-dep-btn';
            btn.textContent = `← ${dn.name}`;
            btn.title = local(`Přepnout na ${dn.name}`, `Switch to ${dn.name}`);
            btn.addEventListener('click', () => {
              selectNode(dn.id);
            });
            li.append(btn);
            depItems.push(li);
          });
        }

        const srvHeader = document.createElement('li');
        srvHeader.className = 'dependency-header';
        srvHeader.innerHTML = `<strong>${local('Běžící služby na uzlu:', 'Hosted services on node:')}</strong>`;
        depItems.push(srvHeader);
        (node.services || []).forEach(label => {
          const e = document.createElement('li');
          e.textContent = label;
          e.className = up(node.id) ? '' : 'down';
          depItems.push(e);
        });

        services.replaceChildren(...depItems);
      } else {
        services.replaceChildren(...(node.services||[]).map(label => {const e=document.createElement('li');e.textContent=label;e.className=up(node.id)?'':'down';return e;}));
      }
      const failed = nodes.filter(n=>down.has(n.id)).map(n=>n.name);
      note.textContent = failed.length ? local(`Nedostupné v simulaci: ${failed.join(', ')}.`, `Unavailable in simulation: ${failed.join(', ')}.`) : local('V simulaci jsou všechny uzly dostupné.', 'All nodes are available in the simulation.');
      if (view === 'flows') {
        const flowStatus = core.traceFlow(nodes, currentFlow, [...knockedOut]);
        flowTitle.textContent = language === 'en' ? currentFlow.title_en : currentFlow.title_cs;
        flowDescription.textContent = language === 'en' ? currentFlow.description_en : currentFlow.description_cs;
        flowSteps.replaceChildren();
        flowStatus.steps.forEach((step, i) => {
          const li = document.createElement('li');
          li.className = step.available ? 'available' : 'unavailable';
          const name = nodeMap.get(step.id)?.name || step.id;
          const description = language === 'en' ? currentFlow.steps_en[i] : currentFlow.steps_cs[i];
          const state = step.available ? local('dostupný','available') : local('nedostupný','unavailable');
          li.textContent = `${name}: ${description} (${state})`;
          flowSteps.append(li);
        });
        flowResult.textContent = flowStatus.available
          ? local('Modelová cesta je dostupná.','Modeled path is available.')
          : local(`Cesta přerušena: ${nodeMap.get(flowStatus.firstFailed || '')?.name || ''}.`, `Path interrupted: ${nodeMap.get(flowStatus.firstFailed || '')?.name || ''}.`);
        flowResult.classList.toggle('blocked', !flowStatus.available);
      }
      modeButtons.forEach(b=>{const active=b.dataset.labView===view;b.classList.toggle('active',active);b.setAttribute('aria-pressed',String(active));});
      return true;
    };
    /** @param {string} id @param {boolean} [focusNode] */
    const selectNode = (id, focusNode = true) => {
      if (!nodeMap.has(id)) return;
      selected = id;
      const hash = '#node-' + id;
      if (window.location.hash !== hash) {
        try {
          window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search + hash);
          window.dispatchEvent(new Event('portfolio:locationchange'));
        } catch {
          // A denied history update must not prevent the chosen model from rendering.
        }
      }
      render();
      if (focusNode) {
        /** @type {HTMLElement|null} */ (devices.querySelector(`[data-lab-node-id="${id}"]`))?.focus();
      }
    };
    // Keep the text paths available until the initial interactive model can actually render.
    if (!render()) return;
    modeButtons.forEach(btn=>btn.addEventListener('click',()=>{view=btn.dataset.labView || 'services';render();}));
    flowSelect.addEventListener('change', () => {currentFlow=flows.find(flow=>flow.id===flowSelect.value) || flows[0];render();});
    const scenarioGroup = $('[data-lab-scenarios]', root);
    if (scenarioGroup) {
      $$('[data-lab-scenario]', scenarioGroup).forEach(button => button.addEventListener('click', () => {
        const flow = flows.find(item => item.id === button.dataset.labScenario);
        const failedNodesStr = button.dataset.failNodes || button.dataset.failNode || '';
        const failedNodes = failedNodesStr.split(',').map(s => s.trim()).filter(Boolean);
        if (!flow || failedNodes.length === 0 || failedNodes.some(n => !nodeMap.has(n))) return;
        knockedOut.clear();
        failedNodes.forEach(n => knockedOut.add(n));
        currentFlow = flow;
        view = 'flows';
        flowSelect.value = flow.id;
        failureMode.checked = true;
        selectNode(failedNodes[0] || '', false);
        flowResult.focus();
      }));
    }
    $('[data-lab-reset]', root)?.addEventListener('click', () => {
      knockedOut.clear();
      failureMode.checked = false;
      render();
    });
    failureMode.addEventListener('change',render);
    window.addEventListener('hashchange', () => {
      const h = window.location.hash.replace(/^#node-/, '').replace(/^#/, '');
      if (h && nodeMap.has(h) && selected !== h) {
        const active = document.activeElement;
        selectNode(h, devices.contains(active) || services.contains(active));
      }
    });
    if (scenarioGroup) scenarioGroup.hidden = false;
    root.hidden = false;
    if (fallback) fallback.hidden = true;
  }
  try {
    initHomelab();
  } catch {
    // The server-rendered text paths remain visible if enhancement cannot initialize.
  }
})();

(() => {
  const pageController = new AbortController();
  const {
    barData,
    releaseVersions,
    collectionTimes,
    collections,
    allVersions,
    tableRows,
    defaultRange,
  } = JSON.parse(document.getElementById('statistics-data').textContent);

  const state = {
    range: defaultRange,
    versions: new Set(),
    times: new Set(),
    page: 1,
  };
  const focusedVersion = () => (state.versions.size === 1 ? [...state.versions][0] : null);

  const palette = ['#5fd068', '#4c8dff', '#f5a524', '#e5534b', '#a371f7', '#2fc6c6', '#ff7ab6', '#c9a227', '#7f8ea3', '#56d364'];
  const colorOf = v => palette[Math.max(0, releaseVersions.indexOf(v)) % palette.length];
  const hasColor = v => releaseVersions.includes(v);
  const PER_PAGE = 25;

  const cssVar = name => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
  const fade = (color, pct) => `color-mix(in srgb, ${color} ${pct}%, transparent)`;
  const escapeHtml = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const rangeName = r => r === 'all' ? 'all time' : r === 'custom' ? 'the selected dates (UTC)' : `the last ${r} days`;

  function shortNum(n) {
    const sign = n < 0 ? '-' : '', a = Math.abs(n);
    if (a >= 1e9) return sign + +(a / 1e9).toFixed(1) + 'B';
    if (a >= 1e6) return sign + +(a / 1e6).toFixed(1) + 'M';
    if (a >= 1e3) return sign + +(a / 1e3).toFixed(1) + 'K';
    return String(n);
  }

  function rangeStart() {
    if (state.range === 'custom') return dateBounds()[0];
    if (state.range === 'all' || !collectionTimes.length) return -Infinity;
    return collectionTimes[collectionTimes.length - 1] - Number(state.range) * 86400;
  }

  const fromInput = document.getElementById('range-from');
  const toInput = document.getElementById('range-to');
  if (collectionTimes.length) {
    fromInput.value = new Date(collectionTimes[0] * 1000).toISOString().slice(0, 10);
    toInput.value = new Date(collectionTimes[collectionTimes.length - 1] * 1000).toISOString().slice(0, 10);
  }
  function dateBounds() {
    if (!fromInput.value || !toInput.value || fromInput.value > toInput.value) return [Infinity, -Infinity];
    return [Date.parse(`${fromInput.value}T00:00:00Z`) / 1000, Date.parse(`${toInput.value}T00:00:00Z`) / 1000 + 86400];
  }
  function inRange(ts) {
    return ts >= rangeStart() && (state.range !== 'custom' || ts < dateBounds()[1]);
  }
  function customBarData() {
    const times = collectionTimes.filter(inRange);
    if (times.length < 2) return null;
    const first = times[0], last = times[times.length - 1];
    const base = new Map(tableRows.filter(r => r[2] === first).map(r => [r[0], Number(r[1])]));
    const rows = tableRows.filter(r => r[2] === last && /^\d+(\.\d+){1,2}$/.test(r[0]))
      .map(r => [r[0], Number(r[1]) - (base.get(r[0]) ?? 0)])
      .filter(r => r[1] > 0).sort((a, b) => b[1] - a[1]);
    return {
      labels: rows.slice(0, 12).map(r => r[0]),
      values: rows.slice(0, 12).map(r => r[1]),
      total: rows.reduce((sum, r) => sum + r[1], 0),
      note: `Mod downloads between ${timeLabels.get(first)} and ${timeLabels.get(last)}`,
    };
  }

  function createMultiSelect(root, { getOptions, getSelected, onChange, labelFor = v => v, colorFor = () => null }) {
    const placeholder = root.dataset.placeholder || 'All';
    root.innerHTML = `
    <button type="button" class="ms-toggle" aria-haspopup="listbox" aria-expanded="false">
      <span class="ms-label"></span>
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </button>
    <div class="ms-panel hidden">
      ${root.dataset.search ? '<input type="search" class="ms-search" placeholder="Search..." aria-label="Search">' : ''}
      <div class="ms-options" role="listbox" aria-multiselectable="true"></div>
      <div class="ms-footer">
        <span class="ms-count"></span>
        <button type="button" class="ms-clear">Clear</button>
      </div>
    </div>`;

    const toggle = root.querySelector('.ms-toggle');
    const panel = root.querySelector('.ms-panel');
    const optionsEl = root.querySelector('.ms-options');
    const search = root.querySelector('.ms-search');

    function renderOptions() {
      const selected = getSelected();
      const q = search ? search.value.trim().toLowerCase() : '';
      const options = getOptions().filter(v => !q || String(labelFor(v)).toLowerCase().includes(q));
      optionsEl.innerHTML = options.length
        ? options.map(v => {
          const color = colorFor(v);
          return `<label class="ms-option">
            <input type="checkbox" value="${escapeHtml(v)}"${selected.has(v) ? ' checked' : ''}>
            ${color ? `<span class="ms-dot" style="background:${color}"></span>` : ''}
            <span>${escapeHtml(labelFor(v))}</span>
          </label>`;
        }).join('')
        : '<p class="ms-empty">No matches</p>';
      root.querySelector('.ms-count').textContent = selected.size ? `${selected.size} selected` : '';
    }

    function renderLabel() {
      const selected = [...getSelected()];
      root.querySelector('.ms-label').textContent =
        !selected.length ? placeholder
          : selected.length === 1 ? labelFor(selected[0])
            : `${selected.length} selected`;
      root.classList.toggle('has-value', selected.length > 0);
    }

    function open(on) {
      panel.classList.toggle('hidden', !on);
      toggle.setAttribute('aria-expanded', String(on));
      if (on) { renderOptions(); search && search.focus(); }
    }

    toggle.addEventListener('click', () => open(panel.classList.contains('hidden')));
    document.addEventListener('click', e => { if (!root.contains(e.target)) open(false); }, { signal: pageController.signal });
    root.addEventListener('keydown', e => { if (e.key === 'Escape') { open(false); toggle.focus(); } });
    search && search.addEventListener('input', renderOptions);

    optionsEl.addEventListener('change', e => {
      const raw = e.target.value;
      const value = getOptions().find(v => String(v) === raw);
      const next = new Set(getSelected());
      e.target.checked ? next.add(value) : next.delete(value);
      onChange(next);
    });
    root.querySelector('.ms-clear').addEventListener('click', () => onChange(new Set()));

    return {
      render() { renderLabel(); if (!panel.classList.contains('hidden')) renderOptions(); },
    };
  }

  const versionFilter = createMultiSelect(document.getElementById('version-filter'), {
    getOptions: () => allVersions,
    getSelected: () => state.versions,
    onChange: next => { state.versions = next; state.page = 1; renderAll(); },
    colorFor: v => (hasColor(v) ? colorOf(v) : null),
  });

  const timeLabels = new Map(collections);
  const timeFilter = createMultiSelect(document.getElementById('time-filter'), {
    getOptions: () => collections.map(c => c[0]).filter(inRange),
    getSelected: () => state.times,
    onChange: next => { state.times = next; state.page = 1; renderAll(); },
    labelFor: ts => timeLabels.get(ts) || ts,
  });

  let barChart = null;
  function renderBar() {
    const data = state.range === 'custom' ? customBarData() : barData[state.range];
    document.getElementById('bar-note').textContent = data ? data.note : state.range === 'custom' ? 'Select a valid date range containing at least two collections.' : 'No data yet';
    document.getElementById('range-total').textContent = data
      ? `Downloads by version · ${Number(data.total).toLocaleString()} total`
      : 'Downloads by version';
    if (barChart) { barChart.destroy(); barChart = null; }
    if (!data || typeof Chart === 'undefined') return;

    const green = cssVar('--green');
    const colors = data.labels.map(v =>
      !state.versions.size ? green : state.versions.has(v) ? colorOf(v) : fade(green, 30));

    barChart = new Chart(document.getElementById('bar-chart'), {
      type: 'bar',
      data: {
        labels: data.labels,
        datasets: [{ data: data.values, backgroundColor: colors, hoverBackgroundColor: cssVar('--green-dark'), borderRadius: 8, maxBarThickness: 46 }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        onClick: (e, els) => { if (els.length) setFocus(data.labels[els[0].index]); },
        onHover: (e, els) => { e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
        plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => ' ' + shortNum(ctx.parsed.y) + ' mod downloads' } } },
        scales: {
          x: { grid: { display: false }, ticks: { color: cssVar('--text'), font: { family: 'Inter', weight: '600' } } },
          y: { beginAtZero: true, grid: { color: cssVar('--input') }, border: { display: false }, ticks: { color: cssVar('--muted'), callback: v => shortNum(v), font: { family: 'Inter' } } },
        },
      },
    });
  }

  function filteredRows() {
    return tableRows.filter(r =>
      (!state.versions.size || state.versions.has(r[0])) &&
      (state.times.size ? state.times.has(r[2]) : inRange(r[2])));
  }

  function renderTable() {
    const rows = filteredRows();
    const pages = Math.max(1, Math.ceil(rows.length / PER_PAGE));
    state.page = Math.min(state.page, pages);
    const pageRows = rows.slice((state.page - 1) * PER_PAGE, state.page * PER_PAGE);

    document.getElementById('table-body').innerHTML = pageRows.length
      ? pageRows.map(r => {
        const selected = state.versions.has(r[0]) && hasColor(r[0]);
        return `<tr class="${state.versions.has(r[0]) ? 'focused' : ''}">
          <td><button type="button" class="version-link" data-version="${escapeHtml(r[0])}"${selected ? ` style="color:${colorOf(r[0])}"` : ''}>${escapeHtml(r[0])}</button></td>
          <td class="num">${Number(r[1]).toLocaleString()}</td>
          <td class="muted">${escapeHtml(r[3])}</td>
        </tr>`;
      }).join('')
      : '<tr><td colspan="3" class="empty">No statistics found.</td></tr>';

    const versionText = state.versions.size === 1 ? ` for ${[...state.versions][0]}`
      : state.versions.size > 1 ? ` for ${state.versions.size} versions` : '';
    const timeText = state.times.size ? `${state.times.size} collection${state.times.size > 1 ? 's' : ''}`
      : state.range === 'all' ? 'all collections' : rangeName(state.range);
    document.getElementById('table-note').textContent = `${rows.length.toLocaleString()} rows${versionText} · ${timeText}`;
    document.getElementById('page-info').textContent = `Page ${state.page} of ${pages}`;
    document.getElementById('prev-page').disabled = state.page <= 1;
    document.getElementById('next-page').disabled = state.page >= pages;
  }

  document.getElementById('table-body').addEventListener('click', e => {
    const btn = e.target.closest('.version-link');
    if (btn) setFocus(btn.dataset.version);
  });
  document.getElementById('prev-page').addEventListener('click', () => { state.page--; renderTable(); });
  document.getElementById('next-page').addEventListener('click', () => { state.page++; renderTable(); });

  const rangeTabs = document.querySelector('.range-tab')?.parentElement;
  function updateRangeSlider() {
    const active = rangeTabs?.querySelector('.range-tab.active');
    if (!active) {
      rangeTabs?.classList.remove('has-slider');
      return;
    }
    rangeTabs.style.setProperty('--slider-left', `${active.offsetLeft}px`);
    rangeTabs.style.setProperty('--slider-width', `${active.offsetWidth}px`);
    rangeTabs.classList.add('has-slider');
  }
  if (rangeTabs) {
    window.addEventListener('resize', updateRangeSlider, { signal: pageController.signal });
    if (document.fonts) document.fonts.ready.then(updateRangeSlider);
  }

  function renderToolbar() {
    document.querySelectorAll('.range-tab').forEach(t => t.classList.toggle('active', t.dataset.range === state.range));
    updateRangeSlider();
    document.getElementById('custom-range').classList.toggle('hidden', state.range !== 'custom');
    const f = focusedVersion();
    const chip = document.getElementById('focus-chip');
    const name = document.getElementById('focus-name');
    chip.classList.toggle('hidden', !state.versions.size);
    document.getElementById('focus-hint').classList.toggle('hidden', state.versions.size > 0);
    chip.firstChild.textContent = f ? 'Focused: ' : 'Selected: ';
    name.textContent = f || `${state.versions.size} versions`;
    name.style.color = f && hasColor(f) ? colorOf(f) : '';
  }

  document.querySelectorAll('.range-tab').forEach(tab => {
    tab.addEventListener('click', () => {
      state.range = tab.dataset.range;
      // Drop selected collection times that are outside the new range
      state.times = new Set([...state.times].filter(inRange));
      state.page = 1;
      renderAll();
    });
  });
  [fromInput, toInput].forEach(input => input.addEventListener('change', () => {
    state.times = new Set([...state.times].filter(inRange));
    state.page = 1;
    renderAll();
  }));
  document.getElementById('focus-chip').addEventListener('click', () => setFocus(null, true));

  function setFocus(version, exact = false) {
    if (exact) state.versions = version ? new Set([version]) : new Set();
    else state.versions = focusedVersion() === version ? new Set() : new Set([version]);
    state.page = 1;
    renderAll();
  }

  function renderAll() {
    renderToolbar();
    renderBar();
    renderTable();
    versionFilter.render();
    timeFilter.render();
  }

  const themeObserver = new MutationObserver(() => { renderBar(); });
  themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
  document.addEventListener('statrinth:leave', () => {
    pageController.abort();
    themeObserver.disconnect();
    if (barChart) barChart.destroy();
  }, { once: true });

  renderAll();

})();

(() => {
  const scriptUrl = new URL(document.currentScript.src);
  const siteBase = new URL('../../', scriptUrl);
  let base = document.querySelector('base');
  if (!base) {
    base = document.createElement('base');
    document.head.prepend(base);
  }
  base.href = siteBase.href;
  let navigationId = 0;
  let chartPromise;
  const loading = document.getElementById('page-loading');

  function loadChart() {
    if (window.Chart) return Promise.resolve();
    if (!chartPromise) chartPromise = new Promise((resolve, reject) => {
      const script = document.createElement('script');
      script.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js';
      script.onload = resolve;
      script.onerror = reject;
      document.head.appendChild(script);
    });
    return chartPromise;
  }

  function runScript(src) {
    return new Promise((resolve, reject) => {
      const script = document.createElement('script');
      script.src = new URL(src, siteBase).href;
      script.onload = () => { script.remove(); resolve(); };
      script.onerror = reject;
      document.body.appendChild(script);
    });
  }

  async function navigate(url, push) {
    const id = ++navigationId;
    if (loading) loading.hidden = false;
    document.querySelector('body > main')?.setAttribute('aria-busy', 'true');
    try {
      const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      if (!response.ok && response.status !== 404) throw new Error('Page unavailable');
      const page = new DOMParser().parseFromString(await response.text(), 'text/html');
      const nextMain = page.querySelector('body > main');
      const currentMain = document.querySelector('body > main');
      if (!nextMain || !currentMain || !page.querySelector('.navbar')) throw new Error('Unsupported page');
      const pageScript = page.querySelector('script[src$="/statistics.js"], script[src$="/tables.js"]');
      if (page.querySelector('#statistics-data')) await loadChart();
      if (id !== navigationId) return;
      currentMain.classList.add('page-transition');
      if (!matchMedia('(prefers-reduced-motion: reduce)').matches) await new Promise(resolve => setTimeout(resolve, 180));
      if (id !== navigationId) return;
      document.dispatchEvent(new Event('statrinth:leave'));
      document.querySelectorAll('#statistics-data, #version-data').forEach(node => node.remove());
      const data = page.querySelector('#statistics-data, #version-data');
      if (data) document.body.appendChild(document.importNode(data, true));
      const replacement = document.importNode(nextMain, true);
      replacement.classList.add('page-transition');
      currentMain.replaceWith(replacement);
      if (window.lucide) lucide.createIcons();
      document.title = page.title;
      if (push) history.pushState({}, '', response.url);
      window.scrollTo(0, 0);
      if (pageScript) await runScript(pageScript.getAttribute('src'));
      requestAnimationFrame(() => requestAnimationFrame(() => replacement.classList.remove('page-transition')));
    } catch (error) {
      if (id === navigationId) window.location.assign(url);
    } finally {
      if (id === navigationId) {
        if (loading) loading.hidden = true;
        document.querySelector('body > main')?.removeAttribute('aria-busy');
      }
    }
  }

  document.addEventListener('click', event => {
    const link = event.target.closest('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
    const url = new URL(link.href);
    if (url.origin !== location.origin || !url.pathname.startsWith(siteBase.pathname) || (url.pathname === location.pathname && url.search === location.search)) return;
    event.preventDefault();
    navigate(url.href, true);
  });
  window.addEventListener('popstate', () => navigate(location.href, false));
})();

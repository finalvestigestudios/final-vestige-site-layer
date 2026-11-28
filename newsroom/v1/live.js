(() => {
  'use strict';
  const node = document.getElementById('fvn-live');
  if (!node || !window.fetch || !window.AbortController) return;
  const button = node.querySelector('button');
  const initial = node.dataset.revision;
  let url;
  try { url = new URL(node.dataset.url, location.href); } catch (_) { return; }
  if (!button || !/^[a-f0-9]{64}$/.test(initial) || url.origin !== location.origin) return;
  let timer = null, inFlight = false, failures = 0, changed = false;
  const schedule = () => {
    clearTimeout(timer);
    if (document.hidden || changed) return;
    timer = setTimeout(check, Math.min(300000, 60000 * 2 ** Math.min(3, failures)));
  };
  const check = async () => {
    if (document.hidden || changed || inFlight) return;
    inFlight = true;
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 10000);
    try {
      const response = await fetch(url, { cache: 'no-store', credentials: 'omit', signal: controller.signal });
      if (!response.ok) throw new Error('Refresh unavailable');
      const result = await response.json();
      if (!result || typeof result.revision !== 'string' || !/^[a-f0-9]{64}$/.test(result.revision)) throw new Error('Invalid revision');
      failures = 0;
      if (result.revision !== initial) {
        changed = true;
        node.hidden = false;
      }
    } catch (_) {
      failures++;
    } finally {
      clearTimeout(timeout);
      inFlight = false;
      schedule();
    }
  };
  button.addEventListener('click', () => location.reload());
  document.addEventListener('visibilitychange', () => {
    clearTimeout(timer);
    if (!document.hidden && !changed) check();
  });
  schedule();
})();
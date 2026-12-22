(() => {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];

  const menu = $('.menu-btn'), nav = $('#nav');
  menu?.addEventListener('click', () => menu.setAttribute('aria-expanded', nav.classList.toggle('open')));

  if (location.hash === '#search') $('#search input')?.focus();
  $('.top a[href="/shop#search"]')?.addEventListener('click', (e) => {
    const box = $('#search input');
    if (box) { e.preventDefault(); box.scrollIntoView({ block: 'center' }); box.focus(); }
  });

  $$('[data-autosubmit]').forEach((f) => f.addEventListener('change', () => f.requestSubmit()));

  $$('.qty').forEach((q) => q.addEventListener('click', (e) => {
    const step = +e.target.dataset.step;
    if (!step) return;
    const input = $('input', q);
    const next = Math.min(+input.max || 20, Math.max(1, (+input.value || 1) + step));
    if (next !== +input.value) { input.value = next; input.dispatchEvent(new Event('change', { bubbles: true })); }
  }));

  // Photo gallery: swipe, thumbnails, and jumping to the photo of a chosen colour.
  const slides = $('[data-slides]'), thumbs = $$('[data-thumbs] button');
  const go = (i) => slides.scrollTo({ left: slides.clientWidth * i, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  if (slides) {
    thumbs.forEach((b) => b.addEventListener('click', () => go(+b.dataset.go)));
    slides.addEventListener('scroll', () => {
      const now = Math.round(slides.scrollLeft / slides.clientWidth);
      thumbs.forEach((b, i) => (i === now ? b.setAttribute('aria-current', 'true') : b.removeAttribute('aria-current')));
    }, { passive: true });
    $$('.options input').forEach((o) => o.addEventListener('change', () => {
      if (o.dataset.photo) go(+o.dataset.photo);
      $('[data-price]:not(input)').textContent = o.dataset.price;
      o.closest('.options').classList.remove('missing');
    }));
    $$('.options input').forEach((o) => o.addEventListener('invalid', () => o.closest('.options').classList.add('missing')));
  }

  let timer;
  const toast = (text, link) => {
    const t = $('[data-toast]');
    t.textContent = text;
    if (link) { const a = document.createElement('a'); a.href = '/bag'; a.textContent = 'View bag'; t.append(a); }
    t.hidden = false;
    clearTimeout(timer);
    timer = setTimeout(() => (t.hidden = true), 6000);
  };

  // Add to bag without leaving the page. "Buy now" submits normally.
  $('[data-add]')?.addEventListener('submit', async (e) => {
    if (e.submitter?.name === 'then') return;
    e.preventDefault();
    const form = e.target, btn = e.submitter ?? $('.btn', form);
    btn.disabled = true;
    try {
      const r = await fetch('/bag', { method: 'POST', body: new FormData(form), headers: { 'X-Fetch': '1' } });
      const d = await r.json();
      if (d.error) return toast(d.error);
      const c = $('[data-bag-count]');
      c.textContent = d.count; c.hidden = false;
      toast(d.message, true);
    } catch {
      form.submit();
    } finally {
      btn.disabled = false;
    }
  });

  // Stop a double tap from placing two orders.
  $$('[data-once]').forEach((f) => f.addEventListener('submit', () => setTimeout(() => $$('button', f).forEach((b) => (b.disabled = true)))));
  addEventListener('pageshow', () => $$('[data-once] button').forEach((b) => (b.disabled = false)));
})();

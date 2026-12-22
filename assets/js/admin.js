(() => {
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  $$('[data-confirm]').forEach((f) => f.addEventListener('submit', (e) => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));

  // Warn before leaving with unsaved changes.
  let dirty = false;
  $$('[data-dirty]').forEach((f) => { f.addEventListener('input', () => (dirty = true)); });
  addEventListener('submit', () => (dirty = false));
  addEventListener('beforeunload', (e) => { if (dirty) e.preventDefault(); });

  document.querySelector('[data-copy]')?.addEventListener('click', async (e) => {
    const btn = e.currentTarget;
    await navigator.clipboard.writeText(document.querySelector('[data-copy-text]').innerText);
    btn.textContent = 'Copied';
    setTimeout(() => (btn.textContent = 'Copy address'), 2000);
  });

  const photos = document.querySelector('[data-photos]');
  photos?.addEventListener('click', (e) => {
    const step = +e.target.dataset.move;
    if (!step) return;
    const li = e.target.closest('li');
    const other = step < 0 ? li.previousElementSibling : li.nextElementSibling;
    if (!other) return;
    step < 0 ? other.before(li) : other.after(li);
    dirty = true;
    e.target.focus();
  });

  const box = document.querySelector('[data-variants]');
  let n = box ? box.children.length : 0;
  document.querySelector('[data-add-variant]')?.addEventListener('click', () => {
    const html = document.querySelector('[data-variant-template]').innerHTML.replaceAll('__N__', n++);
    box.insertAdjacentHTML('beforeend', html);
    box.lastElementChild.querySelector('input:not([type=hidden])').focus();
  });
  box?.addEventListener('click', (e) => { if (e.target.matches('[data-remove-variant]')) { e.target.closest('[data-variant]').remove(); dirty = true; } });

  // Shrink big phone photos before uploading, so saving is quick on mobile data.
  const shrink = async (file) => {
    if (file.size < 900_000) return file;
    try {
      const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
      const k = Math.min(1, 1800 / Math.min(bmp.width, bmp.height));
      const c = document.createElement('canvas');
      c.width = Math.round(bmp.width * k); c.height = Math.round(bmp.height * k);
      const ctx = c.getContext('2d');
      ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
      ctx.drawImage(bmp, 0, 0, c.width, c.height);
      const blob = await new Promise((r) => c.toBlob(r, 'image/jpeg', 0.9));
      return blob && blob.size < file.size ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file;
    } catch { return file; }
  };
  $$('[data-files]').forEach((input) => input.addEventListener('change', async () => {
    const buttons = $$('.savebar .btn');
    buttons.forEach((b) => (b.disabled = true));
    const dt = new DataTransfer();
    for (const f of input.files) dt.items.add(await shrink(f));
    input.files = dt.files;
    buttons.forEach((b) => (b.disabled = false));
    const list = document.querySelector('[data-previews]');
    if (!list || !input.multiple) return;
    list.replaceChildren(...[...input.files].map((f) => {
      const li = document.createElement('li'), img = new Image(120, 160), b = document.createElement('b');
      img.src = URL.createObjectURL(f); img.alt = ''; b.textContent = 'New, not saved yet';
      li.append(img, b);
      return li;
    }));
  }));
})();

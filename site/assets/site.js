{
  const ray = document.querySelector('.ray'), dg = [...document.querySelectorAll('.nokta button')];
  if (ray && dg.length) {
    let i = 0, dur = matchMedia('(prefers-reduced-motion:reduce)').matches;
    const git = n => { i = (n + dg.length) % dg.length; ray.scrollTo({ left: i * ray.clientWidth }); };
    dg.forEach((b, n) => b.addEventListener('click', () => { dur = true; git(n); }));
    ray.addEventListener('scroll', () => { const n = Math.round(ray.scrollLeft / ray.clientWidth); if (dg[n]) { i = n; dg.forEach((b, k) => k === n ? b.setAttribute('aria-current', 'true') : b.removeAttribute('aria-current')); } }, { passive: true });
    ray.addEventListener('keydown', e => { if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { e.preventDefault(); dur = true; git(i + (e.key === 'ArrowRight' ? 1 : -1)); } });
    for (const x of ['pointerdown', 'mouseenter', 'focusin']) ray.addEventListener(x, () => { dur = true; });
    setInterval(() => { if (!dur && !document.hidden) git(i + 1); }, 6000);
  }
  const k = document.getElementById('kopya');
  k?.addEventListener('click', async () => { try { await navigator.clipboard.writeText(k.dataset.u); k.textContent = 'Kopyalandı'; } catch { k.textContent = k.dataset.u; } });
  const c = document.getElementById('canli');
  if (c && !window.ONIZLEME) fetch('/canli.json').then(r => r.json()).then(a => { if (a.length) { c.textContent = a.join('   '); c.hidden = false; c.previousElementSibling?.classList.add('mobgiz'); } }).catch(() => {});
  const tr = document.getElementById('trson');
  if (tr && !window.ONIZLEME) fetch('/turkiye.json').then(r => r.json()).then(j => { if (!j.l?.length) return; tr.querySelector('p').textContent = 'Başlıklar ' + j.k + ' sitesinden gelir, haberler orada açılır.'; tr.querySelector('ul').append(...j.l.map(x => { const li = document.createElement('li'), a = document.createElement('a'); a.href = x.u; a.target = '_blank'; a.rel = 'noopener'; a.textContent = x.t; li.append(a); return li; })); tr.hidden = false; }).catch(() => {});
}
// Düz HTML sürümünde arama tarayıcıda yapılır (sunuculu sürümde ara.json yoktur, sonuç zaten sayfadadır)
{
  const q = new URLSearchParams(location.search).get('q')?.trim(), kutu = document.querySelector('.izgara');
  if (/^\/ara\/?$/.test(location.pathname) && q && document.documentElement.dataset.statik) {
    document.getElementById('q').value = q;
    const sade = s => s.replace(/[İIı]/g, 'i').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f'’]/g, '').replace(/[^a-z0-9]+/g, ' ').trim();
    fetch('/ara.json').then(r => r.json()).then(l => {
      const a = sade(q), s = a ? l.filter(x => x.m.includes(a)) : [], h = document.querySelector('.bas'), ul = document.createElement('div');
      h.textContent = '“' + q + '” için ' + (s.length ? s.length + ' sonuç' : 'sonuç yok'); document.querySelector('.bos')?.remove(); ul.className = 'sonuclar';
      for (const x of s) { const b = document.createElement('a'), t = document.createElement('h3'), p = document.createElement('p'); b.href = x.u; t.textContent = x.b; p.textContent = x.o; b.append(t, p); ul.append(b); }
      kutu.replaceWith(ul);
    });
  }
}
document.getElementById('epostaform')?.addEventListener('submit', e => {
  e.preventDefault(); const f = e.target, ad = f.querySelector('#ad').value.trim();
  location.href = 'mailto:' + f.dataset.e + '?subject=' + encodeURIComponent('Siteden haber') + '&body=' + encodeURIComponent(f.querySelector('#metin').value.trim().replace(/\n/g, '\r\n') + (ad ? '\r\n\r\n' + ad : ''));
});

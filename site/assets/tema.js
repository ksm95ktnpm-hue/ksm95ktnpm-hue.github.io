// Görünüm: otomatik (telefonun ayarı), açık veya koyu. Sayfa çizilmeden çalışır ki beyaz parlama olmasın.
{
  const k = document.documentElement, mq = matchMedia('(prefers-color-scheme: dark)'), ad = { oto: 'Otomatik', acik: 'Açık', koyu: 'Koyu' };
  let s = 'oto'; try { s = localStorage.getItem('tema') || 'oto'; } catch {}
  if (!ad[s]) s = 'oto';
  const uy = () => { k.classList.toggle('koyu', s === 'koyu' || (s === 'oto' && mq.matches)); document.querySelectorAll('.tema').forEach(b => { b.textContent = 'Görünüm: ' + ad[s]; }); };
  uy(); mq.addEventListener('change', uy); document.addEventListener('DOMContentLoaded', uy);
  document.addEventListener('click', e => { if (!e.target.closest?.('.tema')) return; const l = Object.keys(ad); s = l[(l.indexOf(s) + 1) % 3]; try { localStorage.setItem('tema', s); } catch {} uy(); });
}

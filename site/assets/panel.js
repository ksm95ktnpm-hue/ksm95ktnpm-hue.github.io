{
  const f = document.getElementById('foto'), o = document.getElementById('onizle');
  f?.addEventListener('change', () => { if (f.files[0]) { o.src = URL.createObjectURL(f.files[0]); o.hidden = false; document.querySelectorAll('[name=arsiv]:checked').forEach(x => { x.checked = false; }); } });
  document.querySelectorAll('[name=arsiv]').forEach(x => x.addEventListener('change', () => { f.value = ''; o.src = '/' + x.value; o.hidden = false; }));
  let d = false; document.querySelector('.yaz')?.addEventListener('input', () => { d = true; });
  document.querySelector('.yaz')?.addEventListener('submit', () => { d = false; });
  addEventListener('beforeunload', e => { if (d) e.preventDefault(); });
}

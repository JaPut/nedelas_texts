async function loadAuthors() {
  try {
    const res = await fetch('php/api/authors.php', { cache: 'no-store' });
    if (!res.ok) return;
    const data = await res.json();
    const dl = document.getElementById('authors');
    if (!dl) return;
    dl.innerHTML = '';
    data
      .filter(a => a && a.name)
      .forEach(a => {
        const opt = document.createElement('option');
        opt.value = a.name;
        dl.appendChild(opt);
      });
  } catch (_) {}
}

function padWeekInput() {
  const week = document.querySelector('input[name="iso_week"]');
  if (!week) return;
  week.addEventListener('blur', () => {
    const v = parseInt(week.value, 10);
    if (!isNaN(v)) week.value = String(v);
  });
}

loadAuthors();
padWeekInput();

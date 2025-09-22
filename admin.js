// admin.js
document.addEventListener('DOMContentLoaded', () => {
  // Mobile sidebar toggle
  document.getElementById('sidebarToggle')
    ?.addEventListener('click', () =>
      document.getElementById('sidebar')?.classList.toggle('hidden')
    );

  // Fade‑in KPI animation
  document.querySelectorAll('.kpi-card')
    .forEach(el => el.classList.add('opacity-0', 'translate-y-2'));

  setTimeout(() => {
    document.querySelectorAll('.kpi-card')
      .forEach(el => el.classList.remove('opacity-0','translate-y-2'));
  }, 50);
});

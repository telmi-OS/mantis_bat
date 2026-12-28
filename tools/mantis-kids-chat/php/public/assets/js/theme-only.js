/* Themes are presentation-only. Language is selected by the parent page. */
(() => {
  try {
    const theme = localStorage.getItem('mantis-theme');
    if (['mantis', 'ocean'].includes(theme)) document.documentElement.dataset.theme = theme;
  } catch (_) { /* Use the default theme. */ }
})();

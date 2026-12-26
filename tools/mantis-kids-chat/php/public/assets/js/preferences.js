/* Non-secret preferences only. Executed before paint; themes are a fixed local allowlist. */
(() => {
  'use strict';
  const themes = ['mantis', 'ocean'];
  const prefix = 'mantis-kids-chat:' + new URL('./', location.href).href + ':';
  try {
    const theme = localStorage.getItem(prefix + 'theme');
    document.documentElement.dataset.theme = themes.includes(theme) ? theme : 'mantis';
    const language = localStorage.getItem(prefix + 'language');
    document.documentElement.lang = ['en', 'de'].includes(language) ? language : (navigator.language.startsWith('de') ? 'de' : 'en');
  } catch (_) { document.documentElement.lang = navigator.language.startsWith('de') ? 'de' : 'en'; }
})();

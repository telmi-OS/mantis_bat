(() => {
  'use strict';
  const target = document.getElementById('invite-setup-qr');
  if (!target || !target.dataset.url || typeof qrcode !== 'function') return;
  try {
    const qr = qrcode(0, 'M');
    qr.addData(target.dataset.url);
    qr.make();
    target.innerHTML = qr.createSvgTag(3, 12);
    const svg = target.querySelector('svg');
    if (svg) { svg.style.maxWidth = '100%'; svg.style.height = 'auto'; }
  } catch (_) { /* The setup link remains available. */ }
})();

<?php if (!isset($name)) exit; ?>
<svg viewBox="0 0 24 24" fill="currentColor" width="24" height="24">
<?php switch ($name):
case 'X': ?>
<path d="M2 2h6.2l5.2 7.1L19.6 2h2.1l-7.3 8.4L22.8 22h-6.2l-5.7-7.8L4.1 22H2l8-9.2zm3.1 1.6 12.3 16.8h2.3L7.4 3.6z" fill-rule="evenodd"/>
<?php break; case 'LinkedIn': ?>
<circle cx="4.3" cy="4" r="2.4"/><path d="M2.2 8h4.2v14H2.2zm7 0h4v1.9C16 6 22 7 22 13.4V22h-4.2v-7.6c0-4-4.4-3.8-4.4 0V22H9.2z"/>
<?php break; case 'Reddit': ?>
<g stroke="currentColor" stroke-width="1.6" fill="none"><path d="m12 9 2-6 5 1"/><circle cx="20" cy="4" r="1.5"/></g>
<circle cx="3" cy="12" r="2.5"/><circle cx="21" cy="12" r="2.5"/><ellipse cx="12" cy="14.5" rx="10" ry="7"/>
<g fill="#e64b19"><circle cx="8" cy="14" r="1.5"/><circle cx="16" cy="14" r="1.5"/></g><path d="M8.5 17q3.5 3 7 0" fill="none" stroke="#e64b19" stroke-width="1.3"/>
<?php break; case 'Instagram': ?>
<g fill="none" stroke="currentColor" stroke-width="2.1"><rect x="2" y="2" width="20" height="20" rx="6"/><circle cx="12" cy="12" r="4.7"/></g><circle cx="18" cy="6" r="1.35"/>
<?php break; case 'TikTok': ?>
<path d="M13 2h4q.6 5 5.2 5.3v4a10 10 0 0 1-5.2-1.6V16a7 7 0 1 1-8-7v4a3 3 0 1 0 4 3z"/>
<?php break; case 'YouTube': ?>
<path fill-rule="evenodd" d="M3 5Q12 3.6 21 5Q24 5.5 24 12T21 19Q12 20.4 3 19Q0 18.5 0 12T3 5M10 8.5v7l6-3.5z"/>
<?php break; case 'Facebook': ?>
<path d="M14.4 24V13.4H18l.6-4.2h-4.2V6.6c0-1.2.4-2.2 2.2-2.2H19V.6C12.8-.6 9.7 1.5 9.7 6.4v2.8H6v4.2h3.7V24z"/>
<?php endswitch ?>
</svg>

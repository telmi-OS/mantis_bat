<?php
declare(strict_types=1);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'wasm-unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; media-src 'self' blob:; connect-src 'self'; worker-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
?><!doctype html>
<html lang="en" data-theme="mantis">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#6030c8">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-title" content="Mantis Kids Chat">
  <title>Mantis Kids Chat</title>
  <link rel="manifest" href="manifest.webmanifest">
  <link rel="icon" href="assets/icons/favicon.png" type="image/png">
  <link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png">
  <link rel="stylesheet" href="assets/css/tokens.css?v=5">
  <link rel="stylesheet" href="assets/themes/mantis.css?v=5">
  <link rel="stylesheet" href="assets/themes/ocean.css?v=5">
  <link rel="stylesheet" href="assets/css/app.css?v=7">
  <script src="assets/js/preferences.js?v=6"></script>
  <script src="assets/vendor/sodium.js?v=5" defer></script>
  <script src="assets/vendor/qrcode.js?v=5" defer></script>
  <script src="assets/js/app.js?v=8" defer></script>
</head>
<body>
  <div id="toast" class="toast" role="status" aria-live="polite" hidden></div>
  <section id="welcome" class="welcome">
    <header class="welcome-top"><a class="wordmark" href="./"><img src="assets/icons/icon-192.png" width="44" height="44" alt=""><span>Mantis <strong>Kids Chat</strong></span></a><button type="button" class="quiet language-toggle" data-i18n="languageToggle">Deutsch</button></header>
    <main class="welcome-content">
      <div class="welcome-story"><div class="hero-art"><div class="hero-orbit"></div><img src="assets/icons/mascot.png" width="660" height="440" alt="Mantis" class="hero-mascot"><span class="hero-star star-one" aria-hidden="true">✦</span><span class="hero-star star-two" aria-hidden="true">✧</span><span class="hero-note" data-i18n="heroNote">Little chats. Big friendships.</span></div><div class="welcome-story-copy"><span class="eyebrow" data-i18n="welcomeEyebrow">YOUR FRIENDS. YOUR SPACE.</span><h1 data-i18n="welcomeTitle">Hey, let's chat!</h1><p class="lead" data-i18n="welcomeLead">A little place for your favourite people. Messages, emojis and voice notes, just between friends.</p></div></div>
      <div class="welcome-card">
        <div id="loading" class="notice" data-i18n="loading">Getting your space ready…</div>
        <form id="unlock-form" hidden>
          <label for="unlock-pass" data-i18n="unlockLabel">Your device passphrase</label>
          <input id="unlock-pass" type="password" autocomplete="current-password" required minlength="10" maxlength="200">
          <p class="field-help" data-i18n="unlockHelp">This unlocks the chats saved on this device.</p>
          <button type="submit" class="primary wide" data-i18n="unlock">Unlock my chats</button>
          <p class="field-help" data-i18n="forgotWarning">Forgot it? Your parent can reconnect the account, but cannot recover the chats or keys on this device.</p>
          <button type="button" class="quiet danger" data-reset-local data-i18n="deleteLocal">Delete local profile</button>
        </form>
        <div id="install-guide" class="notice" hidden><strong data-i18n="installTitle">Make Mantis your app</strong><p data-i18n="installFirst">Install Mantis before connecting your device, then open it from your home screen.</p><button id="welcome-install" type="button" class="secondary" hidden data-i18n="install">Install app</button><p data-i18n="installHelp">On iPhone: Share → Add to Home Screen.</p></div>
        <details class="notice"><summary data-i18n="shareChat">Open Mantis on another device</summary><p data-i18n="scanChat">Scan to open this chat on another device.</p><div id="chat-qr" aria-label="QR code"></div></details>
        <form id="enroll-form" hidden>
          <p class="notice" data-i18n="enrollIntro">Your parent has invited you. Let's make this device your chat home.</p>
          <label for="setup-code" data-i18n="setupCode">Parent approval code</label>
          <input id="setup-code" type="text" autocomplete="one-time-code" autocapitalize="characters" spellcheck="false" maxlength="19" required>
          <label for="new-pass" data-i18n="newPassLabel">Choose a device passphrase</label>
          <input id="new-pass" type="password" autocomplete="new-password" required minlength="10" maxlength="200">
          <label for="confirm-pass" data-i18n="confirmPass">One more time</label>
          <input id="confirm-pass" type="password" autocomplete="new-password" required minlength="10" maxlength="200">
          <p class="field-help" data-i18n="passHelp">Use at least 10 characters. Ask your parent to help you keep it safe. It protects chats stored on this device.</p>
          <button type="submit" class="primary wide" data-i18n="start">Make myself at home</button>
          <a class="quiet-link" href="parent.php" data-i18n="parentStart">Parents: get started</a>
        </form>
        <div id="no-enrollment" hidden><p class="notice" data-i18n="askParent">First time here? Ask your parent to create your profile and open your personal device link.</p><a class="button primary wide" href="parent.php" data-i18n="parentStart">Parents: get started</a></div>
        <div id="startup-error" class="notice danger" role="alert" hidden></div><button id="setup-retry" type="button" class="secondary wide" hidden>Retry / Erneut versuchen</button>
        <div class="trust-row"><span aria-hidden="true">♡</span><span data-i18n="trust">Parent-approved friends · Chats stay on your device</span></div>
      </div>
    </main>
    <section class="welcome-intro" aria-labelledby="intro-heading">
      <div class="intro-heading"><span class="eyebrow" data-i18n="introEyebrow">SMALL CHATS, THOUGHTFUL DETAILS</span><h2 id="intro-heading" data-i18n="introTitle">Made for their world.</h2><p data-i18n="introLead">A little more peace of mind, with plenty of room to be themselves.</p></div>
      <div class="intro-features">
        <article><span aria-hidden="true">♡</span><h3 data-i18n="introFriendsTitle">Friends, with a grown-up’s OK</h3><p data-i18n="introFriends">Parents approve contacts and can remove them whenever needed.</p></article>
        <article><span aria-hidden="true">✧</span><h3 data-i18n="introPrivateTitle">Conversations between friends</h3><p data-i18n="introPrivate">Messages are encrypted on the device before they travel. Chat history stays on the child’s device.</p></article>
        <article><span aria-hidden="true">☺</span><h3 data-i18n="introProfileTitle">A little bit of them</h3><p data-i18n="introProfile">A name and picture make it feel like theirs. They are shared with approved contacts.</p></article>
      </div>
      <div class="intro-parent"><div><span class="eyebrow" data-i18n="introParentEyebrow">GROWN-UPS, THIS PART IS FOR YOU</span><h2 data-i18n="introParentTitle">Let’s make room for a little hello.</h2><p data-i18n="introParent">Sign in with your email, create a child’s profile, and get their device ready together.</p></div><a class="button primary" href="parent.php" data-i18n="parentStart">Parents: get started</a></div>
    </section>
    <footer class="welcome-footer"><span>teleport AI Solutions Ltd</span><a href="https://teleport-ai.com" target="_blank" rel="noopener noreferrer">Powered by telmi OS</a><a href="https://teleport-ai.com" target="_blank" rel="noopener noreferrer" data-i18n="legal">Legal & privacy</a></footer>
  </section>

  <div id="chat-app" class="app" hidden>
    <aside class="sidebar" id="sidebar">
      <header class="sidebar-header"><a class="wordmark" href="./"><img src="assets/icons/icon-192.png" width="44" height="44" alt=""><span>Mantis <strong>Kids Chat</strong></span></a><button id="settings-button" class="icon-button" type="button" data-title="settings" aria-label="Settings">⚙</button></header>
      <div class="sidebar-title"><h1 data-i18n="chats">Your chats</h1><a href="parent.php" class="quiet-link" data-i18n="addFriend">+ Add a friend</a></div>
      <label class="search"><span aria-hidden="true">⌕</span><input id="contact-search" type="search" data-placeholder="searchFriends" placeholder="Find a friend" autocomplete="off"></label>
      <div id="connection-status" class="connection" role="status" aria-live="polite"></div>
      <div id="contacts" class="contacts" aria-label="Conversations"></div>
      <div id="empty-contacts" class="empty-contacts" hidden><span class="empty-icon" aria-hidden="true">♡</span><p data-i18n="noFriends">Your friends will appear here after your parents pair you.</p><a href="parent.php" data-i18n="askParentLink">Ask your parent</a></div>
      <footer class="sidebar-footer"><div class="my-profile"><span id="my-avatar" class="avatar small"></span><div><strong id="my-name"></strong><span data-i18n="yourSpace">Your own little space</span></div></div><a href="https://teleport-ai.com" target="_blank" rel="noopener noreferrer">Powered by telmi OS</a></footer>
    </aside>
    <main class="chat-main">
      <section id="chat-empty" class="chat-empty"><div class="empty-art"><img src="assets/icons/mascot.png" width="480" height="320" alt="Mantis"></div><span class="eyebrow" data-i18n="helloAgain">A HELLO GOES A LONG WAY</span><h2 data-i18n="pickFriend">Pick a friend. Make their day.</h2><p data-i18n="pickFriendHelp">Your conversations live here, just on this device.</p><button id="show-chats" class="primary mobile-only" type="button" data-i18n="chats">Your chats</button></section>
      <section id="conversation" class="conversation" hidden>
        <header class="conversation-header"><button id="back-button" class="icon-button back-button" type="button" data-title="back" aria-label="Back">‹</button><span id="peer-avatar" class="avatar"></span><div class="peer-title"><h2 id="peer-name"></h2><span id="peer-status"></span></div><button id="verify-button" class="icon-button" type="button" data-title="verify" aria-label="Verify contact">♧</button></header>
        <div id="contact-warning" class="notice danger" hidden></div>
        <div id="messages" class="messages" role="log" aria-live="polite" aria-relevant="additions"></div>
        <div id="voice-tray" class="voice-tray" hidden><span id="recording-status" role="status"></span><audio id="voice-preview" controls hidden></audio><button id="stop-recording" class="secondary" type="button" data-i18n="stop">Stop</button><button id="discard-voice" class="quiet" type="button" data-i18n="discard">Discard</button><button id="send-voice" class="primary" type="button" data-i18n="send" hidden>Send</button></div>
        <div id="emoji-picker" class="emoji-picker" hidden aria-label="Emojis"></div>
        <form id="composer" class="composer"><button id="emoji-button" class="icon-button" type="button" data-title="emojis" aria-label="Emojis">☺</button><label class="sr-only" for="message-input" data-i18n="message">Message</label><textarea id="message-input" rows="1" maxlength="8000" data-placeholder="messagePlaceholder" placeholder="Say something nice…"></textarea><button id="record-button" class="icon-button" type="button" data-title="record" aria-label="Record voice message"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10v2a7 7 0 0 0 14 0v-2M12 19v3M8 22h8"/></svg></button><button id="send-button" class="primary send-button" type="submit" data-title="send" aria-label="Send"><span aria-hidden="true">➤</span></button></form>
        <p class="transport-note" data-i18n="transportNote">Encrypted between friends. Server copies disappear after receipt.</p>
      </section>
    </main>
  </div>

  <dialog id="settings-dialog"><form method="dialog" class="dialog-header"><h2 data-i18n="settings">Your space</h2><button class="icon-button" aria-label="Close">×</button></form><div class="dialog-body"><label for="profile-name" data-i18n="displayName">Your display name</label><input id="profile-name" maxlength="50" autocomplete="nickname"><label for="profile-photo" data-i18n="profilePhoto">Your picture</label><input id="profile-photo" type="file" accept="image/jpeg,image/png,image/webp"><p class="field-help" data-i18n="profilePrivacy">Only paired friends can see your name and picture.</p><button id="save-profile" class="primary" type="button" data-i18n="saveProfile">Save profile</button><hr><label for="language-select" data-i18n="language">Language</label><select id="language-select"><option value="en">English</option><option value="de">Deutsch</option></select><label for="theme-select" data-i18n="theme">Look & feel</label><select id="theme-select"><option value="mantis">Mantis</option><option value="ocean">Ocean</option></select><button id="install-button" class="secondary wide" type="button" data-i18n="install" hidden>Install app</button><p class="field-help" data-i18n="installHelp">On iPhone: Share → Add to Home Screen. Keep the app open to receive messages; it catches up when you return.</p><p class="field-help" data-i18n="storageWarning">Clearing browser data or removing this app can erase your chats. Parent account recovery cannot bring them back.</p><a href="parent.php" data-i18n="parentControls">Parent controls</a><hr><button type="button" class="quiet danger" data-reset-local data-i18n="deleteLocal">Delete local profile</button><p class="legal">Mantis Kids Chat · teleport AI Solutions Ltd<br><a href="https://teleport-ai.com" target="_blank" rel="noopener noreferrer">Powered by telmi OS · <span data-i18n="legal">Legal & privacy</span></a></p></div></dialog>
  <dialog id="verify-dialog"><form method="dialog" class="dialog-header"><h2 data-i18n="verify">Verify contact</h2><button class="icon-button" aria-label="Close">×</button></form><div class="dialog-body"><p data-i18n="verifyHelp">Compare this code with your friend's device in person or through your parents. Both devices must show the same code.</p><code id="safety-code" class="safety-code"></code><p class="field-help" data-i18n="verifyNote">The code checks the keys used for this friendship. A changed key needs a new parent-approved pairing.</p><button id="mark-verified" class="primary wide" type="button" data-i18n="markVerified">We compared the code</button></div></dialog>
  <dialog id="reset-local-dialog" aria-labelledby="reset-local-title">
    <div class="dialog-body">
      <h2 id="reset-local-title" data-i18n="deleteLocal">Delete local profile</h2>
      <p data-i18n="deleteLocalHelp">This erases your profile and saved chats from this browser. You’ll need a parent approval code to set up chat again.</p>
      <p id="reset-local-status" class="field-help" role="status" hidden></p>
      <form method="dialog">
        <button id="reset-local-cancel" class="secondary" autofocus data-i18n="cancelDeleteLocal">Cancel</button>
        <button id="reset-local-confirm" type="button" class="quiet danger" data-i18n="confirmDeleteLocal">Delete profile and chats</button>
      </form>
    </div>
  </dialog>
</body>
</html>

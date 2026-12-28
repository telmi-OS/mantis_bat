<?php
declare(strict_types=1);
require __DIR__.'/_common.php';
mkSession();
if (isset($_GET['lang']) && in_array($_GET['lang'], ['de','en'], true)) $_SESSION['lang']=$_GET['lang'];
$lang=$_SESSION['lang']??(str_starts_with(strtolower($_SERVER['HTTP_ACCEPT_LANGUAGE']??''),'de')?'de':'en');
$t=static fn(string $en,string $de):string => $lang==='de'?$de:$en;
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'wasm-unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; media-src 'self' blob:; connect-src 'self'; worker-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
?><!doctype html>
<html lang="<?=mkh($lang)?>" data-welcome-lang="<?=mkh($lang)?>" data-theme="mantis">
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
  <link rel="stylesheet" href="assets/css/app.css?v=11">
  <link rel="stylesheet" href="assets/css/welcome.css?v=1">
  <link rel="stylesheet" href="assets/css/enroll.css?v=1">
  <script src="assets/js/preferences.js?v=7"></script>
  <script src="assets/vendor/sodium.js?v=5" defer></script>
  <script src="assets/vendor/qrcode.js?v=5" defer></script>
  <script src="assets/js/app.js?v=15" defer></script>
</head>
<body<?= isset($_GET['enroll']) ? ' class="setup-flow"' : '' ?>>
  <div id="toast" class="toast" role="status" aria-live="polite" hidden></div>
  <section id="welcome" class="welcome">
<header class="site-header"><a class="brand" href="./"><img src="assets/icons/icon-192.png" width="48" height="48" alt=""><span>Mantis <b>Kids Chat</b></span></a><nav aria-label="<?=mkh($t('Language and chat','Sprache und Chat'))?>"><button type="button" class="language-toggle setup-language" data-i18n="languageToggle">Deutsch</button><a class="lang" href="?lang=<?= $lang==='en'?'de':'en' ?>" lang="<?= $lang==='en'?'de':'en' ?>"><?= $lang==='en'?'Deutsch':'English' ?></a><a class="header-chat" href="#chat-setup"><?=mkh($t('Open my chat','Meinen Chat öffnen'))?> <span aria-hidden="true">↗</span></a></nav></header>
<main><section class="hero"><div class="hero-copy"><span class="eyebrow"><?=mkh($t('A LITTLE SPACE FOR BIG FRIENDSHIPS','EIN KLEINER ORT FÜR GROSSE FREUNDSCHAFTEN'))?></span><h1><?=mkh($t('A little hello goes a long way.','Ein kleines Hallo macht große Freude.'))?></h1><p class="lead"><?=mkh($t('A friendly place for kids to share messages, emojis and voice notes with friends their parents have approved.','Ein freundlicher Ort für Kinder: Nachrichten, Emojis und Sprachnachrichten mit Freunden teilen, die ihre Eltern bestätigt haben.'))?></p><a class="button primary" href="#get-started"><?=mkh($t('Get started together','Gemeinsam loslegen'))?> <span aria-hidden="true">→</span></a><a class="text-link" href="#chat-setup"><?=mkh($t('Already set up? Open your chat','Schon eingerichtet? Chat öffnen'))?></a></div><div class="hero-art"><div class="orbit"></div><span class="spark s1" aria-hidden="true">✦</span><span class="spark s2" aria-hidden="true">✳</span><img src="assets/icons/mascot.png" width="660" height="440" alt="Mantis"><div class="hello-bubble" aria-hidden="true"><?=mkh($t('Hello, friend!','Hallo, Freund!'))?> <span>✦</span></div></div></section>
<section class="features"><div class="section-heading"><span class="eyebrow"><?=mkh($t('SMALL CHATS, THOUGHTFUL DETAILS','KLEINE CHATS, LIEBEVOLL GEMACHT'))?></span><h2><?=mkh($t('Made for their world.','Für ihre Welt gemacht.'))?></h2><p><?=mkh($t('A little more peace of mind, with plenty of room to be themselves.','Ein gutes Gefühl für Eltern und viel Platz für Kinder, sie selbst zu sein.'))?></p></div><div class="feature-grid">
<article><div class="feature-icon" aria-hidden="true">♡</div><h3><?=mkh($t('Friends, with a grown-up’s OK','Freunde mit dem OK der Eltern'))?></h3><p><?=mkh($t('Parents invite and approve each contact by email. They can remove a contact whenever needed.','Eltern laden Kontakte per E-Mail ein und bestätigen sie. Sie können Kontakte jederzeit wieder entfernen.'))?></p></article>
<article><div class="feature-icon" aria-hidden="true">✧</div><h3><?=mkh($t('Conversations between friends','Gespräche unter Freunden'))?></h3><p><?=mkh($t('Messages are encrypted on the device before they travel. Chat history stays on the child’s device, not in the parent area.','Nachrichten werden vor dem Senden auf dem Gerät verschlüsselt. Der Verlauf bleibt auf dem Gerät des Kindes, nicht im Elternbereich.'))?></p></article>
<article><div class="feature-icon" aria-hidden="true">☺</div><h3><?=mkh($t('A little bit of them','Ein kleines Stück von ihnen'))?></h3><p><?=mkh($t('A name and picture make it feel like theirs. They are shared with approved contacts.','Mit Namen und Bild wird der Chat persönlich. Beides wird mit bestätigten Kontakten geteilt.'))?></p></article>
</div><p class="privacy-note"><?=mkh($t('The service handles account and delivery information needed to connect devices. Protect the device and its unlock passphrase: lost local chats cannot be recovered by email.','Der Dienst verarbeitet Konto- und Zustellinformationen, um Geräte zu verbinden. Schütze das Gerät und seine Passphrase: Verlorene lokale Chats lassen sich nicht per E-Mail wiederherstellen.'))?></p></section>
<section id="get-started" class="start"><div class="start-copy"><span class="eyebrow"><?=mkh($t('GROWN-UPS, THIS PART IS FOR YOU','LIEBE ELTERN, DIESER TEIL IST FÜR EUCH'))?></span><h2><?=mkh($t('Let’s make room for a little hello.','Machen wir Platz für ein kleines Hallo.'))?></h2><p><?=mkh($t('Start with your email. We’ll send you a sign-in link so you can create a child’s profile, set up their device and invite a friend.','Starte mit deiner E-Mail-Adresse. Wir schicken dir einen Anmeldelink. Danach kannst du ein Kinderprofil erstellen, das Gerät einrichten und Freunde einladen.'))?></p><ol><li><?=mkh($t('Confirm your email','E-Mail bestätigen'))?></li><li><?=mkh($t('Set up your child’s device','Gerät des Kindes einrichten'))?></li><li><?=mkh($t('Approve friends together','Gemeinsam Freunde bestätigen'))?></li></ol></div><div class="start-card"><span class="card-heart" aria-hidden="true">✦</span><h3><?=mkh($t('Hello, grown-up!','Hallo, liebe Eltern!'))?></h3><p><?=mkh($t('We’ll send a private sign-in link to your inbox.','Wir schicken einen privaten Anmeldelink an dein Postfach.'))?></p><form action="parent.php" method="post"><?=mkForm()?><input type="hidden" name="action" value="login"><label for="parent-email"><?=mkh($t('Your email address','Deine E-Mail-Adresse'))?></label><input id="parent-email" name="email" type="email" autocomplete="email" maxlength="254" required placeholder="<?=mkh($t('you@example.com','du@beispiel.de'))?>"><button class="button primary" type="submit"><?=mkh($t('Send my sign-in link','Anmeldelink senden'))?> <span aria-hidden="true">→</span></button></form><p class="fine"><?=mkh($t('Already have a parent account? Use the same email to sign in.','Du hast schon ein Elternkonto? Melde dich mit derselben E-Mail-Adresse an.'))?></p><a href="parent.php"><?=mkh($t('Open parent controls','Zum Elternbereich'))?></a></div></section><section class="features qr-section"><div class="section-heading"><span class="eyebrow"><?=mkh($t('OPEN MANTIS TOGETHER','MANTIS GEMEINSAM ÖFFNEN'))?></span><h2><?=mkh($t('A little hello, anywhere.','Ein kleines Hallo, überall.'))?></h2><p><?=mkh($t('Scan this code to open Mantis on another device.','Scanne diesen Code, um Mantis auf einem anderen Gerät zu öffnen.'))?></p><div id="chat-qr" aria-label="QR code"></div></div></section><section id="chat-setup" class="start"><div class="start-copy"><div class="setup-copy"><span class="eyebrow" data-i18n="setupPageEyebrow"><?=mkh($t('YOUR LITTLE CHAT HOME','DEIN KLEINES CHAT-ZUHAUSE'))?></span><h2 data-i18n="setupPageTitle"><?=mkh($t('Let’s get you ready.','Mach es dir gemütlich.'))?></h2><p data-i18n="setupPageLead"><?=mkh($t('Your parent has approved your friendship. Choose a device passphrase together to protect the chats saved here.','Deine Eltern haben deine Freundschaft bestätigt. Wählt gemeinsam eine Geräte-Passphrase, um deine Chats auf diesem Gerät zu schützen.'))?></p></div><div class="regular-copy"><span class="eyebrow"><?=mkh($t('YOUR FRIENDS. YOUR SPACE.','DEINE FREUNDE. DEIN PLATZ.'))?></span><h2><?=mkh($t('Make yourself at home.','Mach es dir gemütlich.'))?></h2><p><?=mkh($t('Ask your parent for your setup code and get this device ready for your chats.','Frag deine Eltern nach deinem Einrichtungscode und mach dieses Gerät für deine Chats bereit.'))?></p></div></div><div class="start-card">        <div id="loading" class="notice" data-i18n="loading">Getting your space ready…</div>
        <form id="unlock-form" hidden>
          <label for="unlock-pass" data-i18n="unlockLabel">Your device passphrase</label>
          <input id="unlock-pass" type="password" autocomplete="current-password" required minlength="10" maxlength="200">
          <p class="field-help" data-i18n="unlockHelp">This unlocks the chats saved on this device.</p>
          <button type="submit" class="primary wide" data-i18n="unlock">Unlock my chats</button>
          <p class="field-help" data-i18n="forgotWarning">Forgot it? Your parent can reconnect the account, but cannot recover the chats or keys on this device.</p>
          <button type="button" class="quiet danger" data-reset-local data-i18n="deleteLocal">Delete local profile</button>
        </form>
        <div id="install-guide" class="notice" hidden><strong data-i18n="installTitle">Make Mantis your app</strong><p data-i18n="installFirst">Install Mantis before connecting your device, then open it from your home screen.</p><button id="welcome-install" type="button" class="secondary" hidden data-i18n="install">Install app</button><p data-i18n="installHelp">On iPhone: Share → Add to Home Screen.</p></div>

        <form id="enroll-form" hidden>
          <p class="notice" data-i18n="enrollIntro">Your parent has invited you. Let's make this device your chat home.</p>
          <div class="approval-code"><label for="setup-code" data-i18n="setupCode">Parent approval code</label>
          <input id="setup-code" type="text" autocomplete="one-time-code" autocapitalize="characters" spellcheck="false" maxlength="19" required></div>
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
</div></section></main>
<footer class="site-footer"><div><strong>Mantis Kids Chat</strong><span>teleport AI Solutions Ltd</span></div><div><a href="https://teleport-ai.com" rel="noreferrer">Powered by telmi OS</a><a href="https://teleport-ai.com" rel="noreferrer"><?=mkh($t('Legal & privacy','Rechtliches & Datenschutz'))?></a></div></footer>

  </section>

  <div id="chat-app" class="app" hidden>
    <aside class="sidebar" id="sidebar">
      <header class="sidebar-header"><a class="wordmark" href="./"><img src="assets/icons/icon-192.png" width="44" height="44" alt=""><span>Mantis <strong>Kids Chat</strong></span></a><button id="settings-button" class="icon-button" type="button" data-title="settings" aria-label="Settings">⚙</button></header>
      <div class="sidebar-title"><h1 data-i18n="chats">Your chats</h1><button id="invite-friend" type="button" class="quiet-link" data-i18n="addFriend">+ Add a friend</button></div>
      <label class="search"><span aria-hidden="true">⌕</span><input id="contact-search" type="search" data-placeholder="searchFriends" placeholder="Find a friend" autocomplete="off"></label>
      <div id="connection-status" class="connection" role="status" aria-live="polite"></div>
      <div id="push-prompt" class="push-prompt" hidden><strong data-i18n="pushTitle">A little hello from your friends</strong><p data-i18n="pushHelp">Get a little hello when a friend sends you a message.</p><p id="push-prompt-status" role="status"></p><button id="push-enable" type="button" class="primary" data-i18n="pushEnable">Turn on notifications</button><button id="push-later" type="button" class="quiet" data-i18n="pushLater">Maybe later</button></div>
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
        <div id="voice-tray" class="voice-tray" hidden><span id="recording-status" role="status"></span><audio id="voice-preview" hidden></audio><button id="voice-preview-play" class="voice-play" type="button" hidden aria-label="Play voice message">▶</button><button id="stop-recording" class="secondary" type="button" data-i18n="stop">Stop</button><button id="discard-voice" class="quiet" type="button" data-i18n="discard">Discard</button><button id="send-voice" class="primary" type="button" data-i18n="send" hidden>Send</button></div>
        <div id="emoji-picker" class="emoji-picker" hidden aria-label="Emojis"></div>
        <form id="composer" class="composer"><button id="emoji-button" class="icon-button" type="button" data-title="emojis" aria-label="Emojis">☺</button><label class="sr-only" for="message-input" data-i18n="message">Message</label><textarea id="message-input" rows="1" maxlength="8000" data-placeholder="messagePlaceholder" placeholder="Say something nice…"></textarea><button id="record-button" class="icon-button" type="button" data-title="record" aria-label="Record voice message"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10v2a7 7 0 0 0 14 0v-2M12 19v3M8 22h8"/></svg></button><button id="send-button" class="primary send-button" type="submit" data-title="send" aria-label="Send"><span aria-hidden="true">➤</span></button></form>
        <p class="transport-note" data-i18n="transportNote">Encrypted between friends. Server copies disappear after receipt.</p>
      </section>
    </main>
  </div>

  <dialog id="settings-dialog"><form method="dialog" class="dialog-header"><h2 data-i18n="settings">Your space</h2><button class="icon-button" aria-label="Close">×</button></form><div class="dialog-body"><label for="profile-name" data-i18n="displayName">Your display name</label><input id="profile-name" maxlength="50" autocomplete="nickname"><label for="profile-photo" data-i18n="profilePhoto">Your picture</label><input id="profile-photo" type="file" accept="image/jpeg,image/png,image/webp"><p class="field-help" data-i18n="profilePrivacy">Only paired friends can see your name and picture.</p><button id="save-profile" class="primary" type="button" data-i18n="saveProfile">Save profile</button><hr><label for="language-select" data-i18n="language">Language</label><select id="language-select"><option value="en">English</option><option value="de">Deutsch</option></select><label for="theme-select" data-i18n="theme">Look & feel</label><select id="theme-select"><option value="mantis">Mantis</option><option value="ocean">Ocean</option></select><hr><h3 data-i18n="pushSettings">Notifications</h3><p class="field-help" data-i18n="pushHelp">Get a little hello when a friend sends you a message.</p><p id="push-settings-status" class="field-help" role="status"></p><button id="push-settings-enable" class="secondary wide" type="button" data-i18n="pushEnable">Turn on notifications</button><button id="push-disable" class="quiet" type="button" data-i18n="pushDisable" hidden>Turn off notifications</button><hr><button id="install-button" class="secondary wide" type="button" data-i18n="install" hidden>Install app</button><p class="field-help" data-i18n="installHelp">On iPhone: Share → Add to Home Screen.</p><p class="field-help" data-i18n="storageWarning">Clearing browser data or removing this app can erase your chats. Parent account recovery cannot bring them back.</p><a href="parent.php" data-i18n="parentControls">Parent controls</a><hr><button type="button" class="quiet danger" data-reset-local data-i18n="deleteLocal">Delete local profile</button><p class="legal">Mantis Kids Chat · teleport AI Solutions Ltd<br><a href="https://teleport-ai.com" target="_blank" rel="noopener noreferrer">Powered by telmi OS · <span data-i18n="legal">Legal & privacy</span></a></p></div></dialog>
  <dialog id="verify-dialog"><form method="dialog" class="dialog-header"><h2 data-i18n="verify">Verify contact</h2><button class="icon-button" aria-label="Close">×</button></form><div class="dialog-body"><p data-i18n="verifyHelp">Compare this code with your friend's device in person or through your parents. Both devices must show the same code.</p><code id="safety-code" class="safety-code"></code><p class="field-help" data-i18n="verifyNote">The code checks the keys used for this friendship. A changed key needs a new parent-approved pairing.</p><button id="mark-verified" class="primary wide" type="button" data-i18n="markVerified">We compared the code</button></div></dialog>
  <dialog id="invite-dialog" aria-labelledby="invite-title">
    <div class="dialog-body">
      <h2 id="invite-title" data-i18n="inviteTitle">Invite a friend</h2>
      <p data-i18n="inviteHelp">Enter your friend's parent’s email. Your parent will approve the invitation first.</p>
      <form id="invite-form">
        <label for="invite-email" data-i18n="inviteEmail">Friend’s parent’s email</label>
        <input id="invite-email" type="email" autocomplete="email" maxlength="254" required>
        <p id="invite-status" class="field-help" role="status" aria-live="polite"></p>
        <button type="submit" class="primary" data-i18n="inviteSend">Ask to invite</button>
        <button type="button" id="invite-cancel" class="quiet" data-i18n="inviteCancel">Cancel</button>
      </form>
    </div>
  </dialog>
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
  <dialog id="photo-dialog" class="photo-dialog" aria-labelledby="photo-title">
    <form method="dialog" class="dialog-header"><strong id="photo-title"></strong><button class="icon-button" type="submit" data-title="closePhoto" aria-label="Close">×</button></form>
    <img id="photo-full" class="photo-full" alt="">
  </dialog>
</body>
</html>

/* Mantis Kids Chat. Local-only dependencies, encrypted IndexedDB, no content telemetry. */
(() => {
  'use strict';
  const $ = id => document.getElementById(id);
  const WORDS = {
    en: {
      setupCode:'Parent approval code',installTitle:'Make Mantis your app',installFirst:'Install Mantis before connecting your device, then open it from your home screen.',shareChat:'Open Mantis on another device',scanChat:'Scan to open this chat on another device.',languageToggle:'Deutsch',welcomeEyebrow:'YOUR FRIENDS. YOUR SPACE.',welcomeTitle:"Hey, let's chat!",welcomeLead:'A little place for your favourite people. Messages, emojis and voice notes, just between friends.',heroNote:'Little chats. Big friendships.',loading:'Getting your space ready…',unlockLabel:'Your device passphrase',unlockHelp:'This unlocks the chats saved on this device.',unlock:'Unlock my chats',forgotWarning:'Forgot it? Your parent can create a new profile, but cannot recover the chats or keys on this device.',enrollIntro:"Your parent has invited you. Let's make this device your chat home.",newPassLabel:'Choose a device passphrase',confirmPass:'One more time',passHelp:'Use at least 10 characters. You enter this once on this device.',start:'Make myself at home',askParent:'First time here? Ask your parent to create your profile and open your personal device link.',parentStart:'Parents: get started',trust:'Parent-approved friends · Chats stay on your device',legal:'Legal & privacy',settings:'Your space',chats:'Your chats',addFriend:'+ Add a friend',searchFriends:'Find a friend',noFriends:'Your friends will appear here after your parents pair you.',askParentLink:'Ask your parent',yourSpace:'Your own little space',lock:'Lock chats',helloAgain:'A HELLO GOES A LONG WAY',pickFriend:'Pick a friend. Make their day.',pickFriendHelp:'Your conversations live here, just on this device.',back:'Back',verify:'Verify contact',stop:'Stop',discard:'Discard',send:'Send',emojis:'Emojis',message:'Message',messagePlaceholder:'Say something nice…',record:'Record voice message',transportNote:'Encrypted between friends. Server copies disappear after receipt.',displayName:'Your display name',profilePhoto:'Your picture',profilePrivacy:'Only paired friends can see your name and picture.',saveProfile:'Save profile',language:'Language',theme:'Look & feel',install:'Install app',installHelp:'On iPhone: Share → Add to Home Screen. Keep the app open to receive messages; it catches up when you return.',storageWarning:'Clearing browser data or removing this app can erase your chats. Parent account recovery cannot bring them back.',parentControls:'Parent controls',verifyHelp:"Compare this code with your friend's device in person or through your parents. Both devices must show the same code.",verifyNote:'The code checks the keys used for this friendship. A changed key needs a new parent-approved pairing.',markVerified:'We compared the code',wrongPass:'That did not unlock your chats. Check your passphrase.',passMismatch:'The passphrases do not match.',passShort:'Please use at least 10 characters.',busy:'One moment…',secureRequired:'This app needs HTTPS (or localhost for development) and a modern browser with secure storage.',storageFailed:'Could not save your chats on this device. Nothing was acknowledged. Free some space and try again.',offline:'Offline · Your messages wait safely on this device.',connecting:'Connecting…',connected:'Ready for a little hello',syncError:'Could not connect. We will try again.',friend:'Friend',formerFriend:'Former contact',revoked:'Contact removed',revokedHelp:'This friendship has been removed. Your saved chats stay here, but new messages are disabled.',keyChanged:'Contact keys changed',keyChangedHelp:'These keys differ from the ones saved on this device. Sending and receiving are stopped. Ask your parents to check the pairing.',paired:'Parent-approved friend',verified:'Code compared',startChat:'Send a little hello to get things started.',voiceNote:'Voice message',queued:'Waiting to send',accepted:'On the way',delivered:'Delivered',expired:'Expired after 7 days',failed:'Could not send',today:'Today',you:'You',profileSaved:'Profile saved. Your paired friends will receive the update.',profileInvalid:'Choose a JPG, PNG or WebP picture.',nameRequired:'Please enter a display name.',recording:'Recording',recordingHelp:'Tap stop when you are done.',voiceReady:'Ready to send',voiceUnsupported:'Voice recording is not supported in this browser.',micDenied:'Could not open your microphone. Check the browser permission.',voiceTooLarge:'That recording is too large. Try a shorter voice message.',voiceEmpty:'No audio was recorded. Try again.',invalidMessage:'A message could not be verified and was not acknowledged. Ask your parent to check the contact.',identityMismatch:'This device link belongs to a different account. Use a separate browser profile or device; saved chats have not been replaced.',enrollRetry:'Device setup needs to finish online. Reopen your device link after unlocking.',enrollFailed:'Could not finish setup. Check the code or connection and try again.',noContact:'Choose an active friend first.',storagePersistent:'Device storage requested. Keep a safe copy of your passphrase.',installDone:'You can now open Mantis from your home screen.',newMessage:'New message',newVoice:'A new voice message',saveError:'Could not save. Please try again.',notificationPrivacy:'Open Mantis to read your message.'
    },
    de: {
      setupCode:'Freigabecode deiner Eltern',installTitle:'Mantis als App nutzen',installFirst:'Installiere Mantis zuerst und öffne die App vom Home-Bildschirm.',shareChat:'Mantis auf einem anderen Gerät öffnen',scanChat:'Scanne den Code, um diesen Chat auf einem anderen Gerät zu öffnen.',languageToggle:'English',welcomeEyebrow:'DEINE FREUNDE. DEIN PLATZ.',welcomeTitle:'Hey, lass uns chatten!',welcomeLead:'Ein kleiner Ort für deine Lieblingsmenschen. Nachrichten, Emojis und Sprachnachrichten – einfach unter Freunden.',heroNote:'Kleine Chats. Große Freundschaften.',loading:'Dein Platz wird vorbereitet…',unlockLabel:'Deine Geräte-Passphrase',unlockHelp:'Damit öffnest du die Chats auf diesem Gerät.',unlock:'Meine Chats öffnen',forgotWarning:'Vergessen? Deine Eltern können ein neues Profil erstellen, aber die Chats und Schlüssel auf diesem Gerät nicht wiederherstellen.',enrollIntro:'Deine Eltern haben dich eingeladen. Mach dieses Gerät zu deinem Chat-Zuhause.',newPassLabel:'Wähle eine Geräte-Passphrase',confirmPass:'Noch einmal',passHelp:'Mindestens 10 Zeichen. Du gibst sie auf diesem Gerät einmal ein.',start:'Hier bin ich zu Hause',askParent:'Zum ersten Mal hier? Bitte deine Eltern, dein Profil anzulegen und deinen persönlichen Geräte-Link zu öffnen.',parentStart:'Für Eltern: loslegen',trust:'Von Eltern bestätigte Freunde · Chats bleiben auf deinem Gerät',legal:'Rechtliches & Datenschutz',settings:'Dein Platz',chats:'Deine Chats',addFriend:'+ Freund hinzufügen',searchFriends:'Freund finden',noFriends:'Deine Freunde erscheinen hier, sobald eure Eltern euch verbunden haben.',askParentLink:'Frag deine Eltern',yourSpace:'Dein eigener kleiner Platz',lock:'Chats sperren',helloAgain:'EIN HALLO MACHT FREUDE',pickFriend:'Wähl einen Freund. Schenk ein Lächeln.',pickFriendHelp:'Deine Gespräche sind hier zu Hause – nur auf diesem Gerät.',back:'Zurück',verify:'Kontakt prüfen',stop:'Stopp',discard:'Verwerfen',send:'Senden',emojis:'Emojis',message:'Nachricht',messagePlaceholder:'Schreib etwas Nettes…',record:'Sprachnachricht aufnehmen',transportNote:'Unter Freunden verschlüsselt. Serverkopien verschwinden nach dem Empfang.',displayName:'Dein Anzeigename',profilePhoto:'Dein Bild',profilePrivacy:'Nur bestätigte Freunde sehen deinen Namen und dein Bild.',saveProfile:'Profil speichern',language:'Sprache',theme:'Aussehen',install:'App installieren',installHelp:'Auf dem iPhone: Teilen → Zum Home-Bildschirm. Lass die App zum Empfangen geöffnet. Beim Zurückkehren holt sie Nachrichten ab.',storageWarning:'Wenn du Browserdaten löschst oder die App entfernst, können deine Chats verloren gehen. Deine Eltern können sie nicht wiederherstellen.',parentControls:'Elternbereich',verifyHelp:'Vergleicht diesen Code persönlich oder über eure Eltern auf beiden Geräten. Er muss auf beiden Geräten gleich sein.',verifyNote:'Der Code prüft die Schlüssel dieser Freundschaft. Bei geänderten Schlüsseln müssen eure Eltern euch neu verbinden.',markVerified:'Wir haben den Code verglichen',wrongPass:'Die Chats konnten nicht geöffnet werden. Prüfe deine Passphrase.',passMismatch:'Die Passphrasen stimmen nicht überein.',passShort:'Bitte verwende mindestens 10 Zeichen.',busy:'Einen Moment…',secureRequired:'Diese App braucht HTTPS (oder localhost zur Entwicklung) und einen aktuellen Browser mit sicherem Speicher.',storageFailed:'Deine Chats konnten nicht gespeichert werden. Es wurde kein Empfang bestätigt. Schaffe Platz und versuche es erneut.',offline:'Offline · Deine Nachrichten warten sicher auf diesem Gerät.',connecting:'Verbindung wird aufgebaut…',connected:'Bereit für ein kleines Hallo',syncError:'Keine Verbindung. Wir versuchen es gleich wieder.',friend:'Freund',formerFriend:'Früherer Kontakt',revoked:'Kontakt entfernt',revokedHelp:'Diese Freundschaft wurde entfernt. Gespeicherte Chats bleiben hier, neue Nachrichten sind deaktiviert.',keyChanged:'Kontaktschlüssel geändert',keyChangedHelp:'Die Schlüssel stimmen nicht mit denen auf diesem Gerät überein. Senden und Empfangen sind gestoppt. Bitte deine Eltern, die Verbindung zu prüfen.',paired:'Von Eltern bestätigter Freund',verified:'Code verglichen',startChat:'Ein kleines Hallo ist ein guter Anfang.',voiceNote:'Sprachnachricht',queued:'Wartet aufs Senden',accepted:'Unterwegs',delivered:'Zugestellt',expired:'Nach 7 Tagen abgelaufen',failed:'Senden fehlgeschlagen',today:'Heute',you:'Du',profileSaved:'Profil gespeichert. Deine bestätigten Freunde bekommen die Aktualisierung.',profileInvalid:'Wähle ein JPG-, PNG- oder WebP-Bild.',nameRequired:'Bitte gib einen Anzeigenamen ein.',recording:'Aufnahme',recordingHelp:'Tippe auf Stopp, wenn du fertig bist.',voiceReady:'Bereit zum Senden',voiceUnsupported:'Dieser Browser unterstützt keine Sprachaufnahmen.',micDenied:'Das Mikrofon konnte nicht geöffnet werden. Prüfe die Browser-Berechtigung.',voiceTooLarge:'Die Aufnahme ist zu groß. Versuche eine kürzere Sprachnachricht.',voiceEmpty:'Es wurde kein Ton aufgenommen. Versuche es erneut.',invalidMessage:'Eine Nachricht konnte nicht geprüft werden. Ihr Empfang wurde nicht bestätigt. Bitte deine Eltern, den Kontakt zu prüfen.',identityMismatch:'Dieser Geräte-Link gehört zu einem anderen Konto. Nutze ein anderes Browserprofil oder Gerät. Deine Chats wurden nicht ersetzt.',enrollRetry:'Die Geräteeinrichtung braucht eine Verbindung. Öffne deinen Geräte-Link nach dem Entsperren erneut.',enrollFailed:'Die Einrichtung hat nicht geklappt. Prüfe den Code und die Verbindung und versuche es erneut.',noContact:'Wähle zuerst einen aktiven Freund.',storagePersistent:'Gerätespeicher angefragt. Bewahre deine Passphrase sicher auf.',installDone:'Du kannst Mantis jetzt über den Home-Bildschirm öffnen.',newMessage:'Neue Nachricht',newVoice:'Eine neue Sprachnachricht',saveError:'Speichern fehlgeschlagen. Bitte versuche es erneut.',notificationPrivacy:'Öffne Mantis, um deine Nachricht zu lesen.'
    }
  };
  const MAX_AUDIO = 750000;
  const MAX_CIPHER = 1536 * 1024;
  const WEEK = 604800;
  const chatScope = new URL('./', location.href);
  const databaseName = 'mantis-kids-chat:' + chatScope.origin + chatScope.pathname;
  const preferencePrefix = databaseName + ':';
  const utf8 = new TextEncoder();
  const decoder = new TextDecoder('utf-8', { fatal: true });
  let lang = document.documentElement.lang;
  let db, sodium, localKey, vault, unlocked = false, syncBusy = false, writeChain = Promise.resolve();
  let selected = null, messages = new Map(), outbox = new Map(), sessionEpoch = 0, hiddenAt = 0;
  Object.assign(WORDS.en, {introEyebrow:'SMALL CHATS, THOUGHTFUL DETAILS',introTitle:'Made for their world.',introLead:'A little more peace of mind, with plenty of room to be themselves.',introFriendsTitle:'Friends, with a grown-up’s OK',introFriends:'Parents approve contacts and can remove them whenever needed.',introPrivateTitle:'Conversations between friends',introPrivate:'Messages are encrypted on the device before they travel. Chat history stays on the child’s device.',introProfileTitle:'A little bit of them',introProfile:'A name and picture make it feel like theirs. They are shared with approved contacts.',introParentEyebrow:'GROWN-UPS, THIS PART IS FOR YOU',introParentTitle:'Let’s make room for a little hello.',introParent:'Sign in with your email, create a child’s profile, and get their device ready together.'});
  Object.assign(WORDS.de, {introEyebrow:'KLEINE CHATS, LIEBEVOLL GEMACHT',introTitle:'Für ihre Welt gemacht.',introLead:'Ein gutes Gefühl für Eltern und viel Platz für Kinder, sie selbst zu sein.',introFriendsTitle:'Freunde mit dem OK der Eltern',introFriends:'Eltern bestätigen Kontakte und können sie jederzeit wieder entfernen.',introPrivateTitle:'Gespräche unter Freunden',introPrivate:'Nachrichten werden vor dem Senden auf dem Gerät verschlüsselt. Der Verlauf bleibt auf dem Gerät des Kindes.',introProfileTitle:'Ein kleines Stück von ihnen',introProfile:'Mit Namen und Bild wird der Chat persönlich. Beides wird mit bestätigten Kontakten geteilt.',introParentEyebrow:'LIEBE ELTERN, DIESER TEIL IST FÜR EUCH',introParentTitle:'Machen wir Platz für ein kleines Hallo.',introParent:'Melde dich mit deiner E-Mail-Adresse an, erstelle ein Kinderprofil und richtet das Gerät gemeinsam ein.'});
  WORDS.en.voicePlaybackError='Could not play this voice message.';
  WORDS.de.voicePlaybackError='Die Sprachnachricht konnte nicht abgespielt werden.';
  Object.assign(WORDS.en,{closePhoto:'Close enlarged picture',viewPhoto:'View picture'});
  Object.assign(WORDS.de,{closePhoto:'Bild schließen',viewPhoto:'Bild vergrößern'});
  const enrollmentStorageKey=databaseName+':pending-enrollment';
  let pendingEnrollment = new URL(location.href).searchParams.get('enroll');
  // Keep the one-time link in this tab while removing it from the address bar.
  // This also allows a reload or language change during setup.
  try{
    if(pendingEnrollment)sessionStorage.setItem(enrollmentStorageKey,pendingEnrollment);
    else pendingEnrollment=sessionStorage.getItem(enrollmentStorageKey);
  }catch(_){/* Setup can continue in memory if session storage is unavailable. */}
  function clearPendingEnrollment(){pendingEnrollment=null;try{sessionStorage.removeItem(enrollmentStorageKey);}catch(_){}}
  let resettingLocal = false;
  Object.assign(WORDS.en, {
    deleteLocal: 'Delete local profile',
    deleteLocalHelp: 'This erases your profile and saved chats from this browser. You’ll need a parent approval code to set up chat again.',
    cancelDeleteLocal: 'Cancel',
    confirmDeleteLocal: 'Delete profile and chats',
    resetBusy: 'Deleting this profile…',
    resetBlocked: 'Close Mantis in any other tabs or app windows. Deletion will continue automatically.',
    resetFailed: 'Could not delete the local profile. Please try again.'
  });
  Object.assign(WORDS.de, {
    deleteLocal: 'Lokales Profil löschen',
    deleteLocalHelp: 'Dadurch werden dein Profil und deine gespeicherten Chats aus diesem Browser gelöscht. Zur erneuten Einrichtung brauchst du einen Freigabecode deiner Eltern.',
    cancelDeleteLocal: 'Abbrechen',
    confirmDeleteLocal: 'Profil und Chats löschen',
    resetBusy: 'Das Profil wird gelöscht …',
    resetBlocked: 'Schließe Mantis in anderen Tabs oder App-Fenstern. Das Löschen wird automatisch fortgesetzt.',
    resetFailed: 'Das lokale Profil konnte nicht gelöscht werden. Bitte versuche es erneut.'
  });
  Object.assign(WORDS.en,{inviteTitle:'Invite a friend',inviteHelp:'Enter your friend’s parent’s email. Your parent will approve the invitation first.',inviteEmail:'Friend’s parent’s email',inviteSend:'Ask to invite',inviteCancel:'Cancel',inviteSent:'Your parent will receive an email to approve the invitation.',inviteError:'Could not send the request. Please try again.'});
  Object.assign(WORDS.de,{inviteTitle:'Freund einladen',inviteHelp:'Gib die E-Mail-Adresse der Eltern deines Freundes ein. Deine Eltern bestätigen die Einladung zuerst.',inviteEmail:'E-Mail der Eltern deines Freundes',inviteSend:'Einladung anfragen',inviteCancel:'Abbrechen',inviteSent:'Deine Eltern erhalten eine E-Mail, um die Einladung zu bestätigen.',inviteError:'Die Anfrage konnte nicht gesendet werden. Bitte versuche es erneut.'});
  Object.assign(WORDS.en,{setupPageEyebrow:'YOUR CHAT HOME',setupPageTitle:'Let’s get you ready!',setupPageLead:'Choose a passphrase to protect the chats stored on this device. Your private keys are created here automatically.',passHelp:'Use at least 10 characters. Your device remembers it, so you only enter it during setup.'});
  Object.assign(WORDS.de,{setupPageEyebrow:'DEIN CHAT-ZUHAUSE',setupPageTitle:'Los geht’s!',setupPageLead:'Wähle eine Passphrase für die Chats auf diesem Gerät. Deine privaten Schlüssel werden hier automatisch erstellt.',passHelp:'Mindestens 10 Zeichen. Dein Gerät merkt sich die Passphrase, du gibst sie nur bei der Einrichtung ein.'});
  Object.assign(WORDS.en,{pushTitle:'A little hello from your friends',pushHelp:'Get a little hello when a friend sends you a message.',pushSettings:'Notifications',pushEnable:'Turn on notifications',pushDisable:'Turn off notifications',pushLater:'Maybe later',pushOn:'Notifications are on.',pushDenied:'Notifications are blocked. You can allow them in your device settings.',pushIos:'On iPhone, first tap Share → Add to Home Screen. Open Mantis from there to turn on notifications.',pushUnsupported:'Notifications are not available in this browser.',pushError:'Could not set up notifications. Please try again.',installHelp:'On iPhone: Share → Add to Home Screen.'});
  Object.assign(WORDS.de,{pushTitle:'Ein kleines Hallo von deinen Freunden',pushHelp:'Erhalte eine Nachricht, wenn ein Freund dir schreibt.',pushSettings:'Benachrichtigungen',pushEnable:'Benachrichtigungen einschalten',pushDisable:'Benachrichtigungen ausschalten',pushLater:'Vielleicht später',pushOn:'Benachrichtigungen sind eingeschaltet.',pushDenied:'Benachrichtigungen sind blockiert. Du kannst sie in den Geräteeinstellungen erlauben.',pushIos:'Tippe auf dem iPhone zuerst auf Teilen → Zum Home-Bildschirm. Öffne Mantis dort, um Benachrichtigungen einzuschalten.',pushUnsupported:'Benachrichtigungen sind in diesem Browser nicht verfügbar.',pushError:'Benachrichtigungen konnten nicht eingerichtet werden. Bitte versuche es erneut.',installHelp:'Auf dem iPhone: Teilen → Zum Home-Bildschirm.'});
  let toastTimer, pollTimer, installPrompt, recorder, recordingStream, recordingTimer, voiceBlob, voiceUrl;
  const voicePlayers = new Map();
  const t = key => WORDS[lang]?.[key] || WORDS.en[key] || key;
  const now = () => Math.floor(Date.now() / 1000);
  const b64 = value => sodium.to_base64(value, sodium.base64_variants.ORIGINAL);
  const unb64 = value => sodium.from_base64(value, sodium.base64_variants.ORIGINAL);
  function arrayBase64(bytes) { let text = ''; for (let i=0;i<bytes.length;i+=8192) text += String.fromCharCode(...bytes.subarray(i,i+8192)); return btoa(text); }
  function fromBase64(text) { const raw=atob(text); return Uint8Array.from(raw, c=>c.charCodeAt(0)); }
  function cleanEnrollmentUrl() { const url=new URL(location.href); url.searchParams.delete('enroll'); history.replaceState(null,'',url.pathname+url.search+url.hash); }
  // Read once, remove before any app-origin API call or service-worker registration.
  if (pendingEnrollment){document.body.classList.add('setup-flow');cleanEnrollmentUrl();}
  function notice(key, detail='') { clearTimeout(toastTimer); $('toast').textContent = t(key) + (detail ? ' '+detail : ''); $('toast').hidden=false; toastTimer=setTimeout(()=>$('toast').hidden=true,6500); }
  function translate() {
    document.documentElement.lang=lang;
    document.querySelectorAll('[data-i18n]').forEach(el=>el.textContent=t(el.dataset.i18n));
    document.querySelectorAll('[data-placeholder]').forEach(el=>el.placeholder=t(el.dataset.placeholder));
    document.querySelectorAll('[data-title]').forEach(el=>{el.title=t(el.dataset.title);el.setAttribute('aria-label',t(el.dataset.title));});
    $('language-select').value=lang; $('theme-select').value=document.documentElement.dataset.theme;
    if(unlocked) render();
  }
  function setLanguage(next) { lang=['en','de'].includes(next)?next:'en'; try{localStorage.setItem(preferencePrefix+'language',lang);}catch(_){} translate();if(unlocked)pushRefresh().catch(()=>{}); }
  function setConnection(key) { $('connection-status').textContent=t(key); $('connection-status').classList.toggle('offline',key==='offline'||key==='syncError'); }
  function requestId() { if(crypto.randomUUID) return crypto.randomUUID(); const a=crypto.getRandomValues(new Uint8Array(16));a[6]=(a[6]&15)|64;a[8]=(a[8]&63)|128;return [...a].map((x,i)=>([4,6,8,10].includes(i)?'-':'')+x.toString(16).padStart(2,'0')).join(''); }
  function openDatabase() {
    return new Promise((resolve,reject)=>{
      const request=indexedDB.open(databaseName,1);
      request.onupgradeneeded=()=>{ for(const name of ['meta','messages','outbox']) request.result.createObjectStore(name,{keyPath:'id'}); };
      request.onsuccess=()=>{
        const result=request.result;
        result.onversionchange=event=>{
          result.close();
          if(event.newVersion===null) location.replace(new URL('chat.php',chatScope));
        };
        resolve(result);
      };
      request.onerror=()=>reject(request.error); request.onblocked=()=>reject(new Error('Storage is in use. Close another Mantis tab.'));
    });
  }
  async function resetLocalProfile(){
    const confirmButton=$('reset-local-confirm');
    const status=$('reset-local-status');
    confirmButton.disabled=true;
    $('reset-local-cancel').disabled=true;
    status.hidden=false;
    status.textContent=t('resetBusy');
    resettingLocal=true;
    // Drop this browser's subscription even if the core is unreachable.
    try{
      const registration=await navigator.serviceWorker?.getRegistration(chatScope.href);
      const subscription=await registration?.pushManager?.getSubscription();
      if(subscription){if(navigator.onLine)await Promise.race([api('push_unsubscribe',{endpoint:subscription.endpoint}).catch(()=>{}),new Promise(resolve=>setTimeout(resolve,3000))]);await subscription.unsubscribe();}
    }catch(_){}
    sessionEpoch++;
    unlocked=false;
    clearInterval(pollTimer);
    stopAndDiscard();
    db?.close();

    const request=indexedDB.deleteDatabase(databaseName);
    request.onblocked=()=>{status.textContent=t('resetBlocked');};
    request.onerror=()=>{
      status.textContent=t('resetFailed');
      confirmButton.disabled=false;
    };
    request.onsuccess=()=>{
      try{
        localStorage.removeItem(preferencePrefix+'theme');
        localStorage.removeItem(preferencePrefix+'language');
      }catch(_){ /* Chat storage is still reset if preferences are unavailable. */ }
      location.replace(new URL('chat.php',chatScope));
    };
  }
  function transaction(stores, mode='readonly') {
    try { return db.transaction(stores,mode,mode==='readwrite'?{durability:'strict'}:undefined); }
    catch (_) { return db.transaction(stores,mode); }
  }
  function readAll(store) { return new Promise((resolve,reject)=>{const tx=transaction([store]);const req=tx.objectStore(store).getAll();let result;req.onsuccess=()=>result=req.result;tx.oncomplete=()=>resolve(result);tx.onerror=()=>reject(tx.error);tx.onabort=()=>reject(tx.error);}); }
  function readOne(store,id) { return new Promise((resolve,reject)=>{const tx=transaction([store]);const req=tx.objectStore(store).get(id);let result;req.onsuccess=()=>result=req.result;tx.oncomplete=()=>resolve(result);tx.onerror=()=>reject(tx.error);tx.onabort=()=>reject(tx.error);}); }
  function commit(operations) {
    return new Promise((resolve,reject)=>{
      const tx=transaction([...new Set(operations.map(op=>op.store))],'readwrite');
      tx.oncomplete=()=>resolve();tx.onerror=()=>reject(tx.error);tx.onabort=()=>reject(tx.error||new Error('Storage transaction aborted.'));
      try{ for(const op of operations) {const store=tx.objectStore(op.store);if(op.delete)store.delete(op.id);else store.put(op.value);} }catch(error){tx.abort();reject(error);}
    });
  }
  function serialized(fn) { const result=writeChain.then(fn); writeChain=result.catch(()=>{}); return result; }
  async function derive(passphrase,salt) { const material=await crypto.subtle.importKey('raw',utf8.encode(passphrase),'PBKDF2',false,['deriveKey']);return crypto.subtle.deriveKey({name:'PBKDF2',salt,iterations:310000,hash:'SHA-256'},material,{name:'AES-GCM',length:256},false,['encrypt','decrypt']); }
  async function encryptLocal(id,value) { const iv=crypto.getRandomValues(new Uint8Array(12));const data=utf8.encode(JSON.stringify(value));const ciphertext=await crypto.subtle.encrypt({name:'AES-GCM',iv,additionalData:utf8.encode(id)},localKey,data);return{id,iv:arrayBase64(iv),ciphertext:arrayBase64(new Uint8Array(ciphertext))}; }
  async function decryptLocal(record) { const plain=await crypto.subtle.decrypt({name:'AES-GCM',iv:fromBase64(record.iv),additionalData:utf8.encode(record.id)},localKey,fromBase64(record.ciphertext));return JSON.parse(decoder.decode(plain)); }
  async function saveVault() { return serialized(async()=>{if(!vault||!localKey)throw new Error('Locked');const record=await encryptLocal('vault',vault);record.salt=vault.salt;record.version=1;await commit([{store:'meta',value:record}]);}); }
  async function saveMessage(message) { return serialized(async()=>{const record=await encryptLocal(message.id,message);await commit([{store:'messages',value:record}]);messages.set(message.id,message);}); }
  async function api(action,data=null) {
    const controller=new AbortController();const timeout=setTimeout(()=>controller.abort(),25000);
    try {
      const headers={Accept:'application/json'};if(vault?.device_token){headers.Authorization='Bearer '+vault.device_token;headers['X-Mantis-Key']=vault.device_token;}
      if(data!==null) headers['Content-Type']='application/json';
      const response=await fetch('api.php?action='+encodeURIComponent(action),{method:data===null?'GET':'POST',headers,body:data===null?undefined:JSON.stringify(data),cache:'no-store',credentials:'omit',signal:controller.signal,redirect:'error'});
      const result=await response.json();if(!response.ok||!result.ok){const error=new Error(result.error||'Request failed');error.status=response.status;error.response=result;throw error;} return result;
    } finally {clearTimeout(timeout);}
  }
  function pushIsIosBrowser(){return /iPhone|iPad|iPod/.test(navigator.userAgent)&&!(navigator.standalone===true||window.matchMedia('(display-mode: standalone)').matches);}
  function pushAvailable(){return 'serviceWorker' in navigator&&'PushManager' in window&&'Notification' in window;}
  let pushContext=null;
  function pushStatus(key){$('push-settings-status').textContent=key?t(key):'';$('push-prompt-status').textContent=key?t(key):'';}
  function pushDismissed(){try{return localStorage.getItem(preferencePrefix+'push-dismissed')==='1';}catch(_){return false;}}
  async function pushRefresh(){
    if(!unlocked)return;
    if(pushIsIosBrowser()){pushStatus('pushIos');$('push-settings-enable').hidden=true;$('push-prompt').hidden=pushDismissed();$('push-enable').hidden=true;return;}
    if(!pushAvailable()){pushStatus('pushUnsupported');$('push-settings-enable').hidden=true;return;}
    if(Notification.permission==='denied'){pushStatus('pushDenied');$('push-settings-enable').hidden=true;return;}
    $('push-enable').disabled=true;$('push-settings-enable').disabled=true;
    const registration=await navigator.serviceWorker.ready;
    const result=await api('push_key');const key=result.public_key;
    if(typeof key!=='string')throw new Error('Missing push key');
    const bytes=Uint8Array.from(atob(key.replace(/-/g,'+').replace(/_/g,'/').padEnd(Math.ceil(key.length/4)*4,'=')),c=>c.charCodeAt(0));
    const subscription=await registration.pushManager.getSubscription();
    pushContext={registration,bytes,subscription};
    if(subscription&&Notification.permission==='granted')await api('push_subscribe',{subscription:subscription.toJSON(),lang});
    $('push-settings-enable').hidden=Boolean(subscription);$('push-disable').hidden=!subscription;
    $('push-prompt').hidden=Boolean(subscription)||pushDismissed();pushStatus(subscription?'pushOn':'');$('push-enable').disabled=false;$('push-settings-enable').disabled=false;
  }
  async function enablePush(){
    if(pushIsIosBrowser()){pushStatus('pushIos');return;}
    if(!pushAvailable()){pushStatus('pushUnsupported');return;}
    if(!pushContext){pushStatus('pushError');return;}
    try{
      // Subscribe immediately in the tap handler so iOS can show its permission prompt.
      const {registration,bytes}=pushContext;
      const subscription=pushContext.subscription||await registration.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:bytes});
      await api('push_subscribe',{subscription:subscription.toJSON(),lang});
      try{localStorage.removeItem(preferencePrefix+'push-dismissed');}catch(_){}
      await pushRefresh();
    }catch(_){pushStatus(Notification.permission==='denied'?'pushDenied':'pushError');}
  }
  async function disablePush(){
    try{const registration=await navigator.serviceWorker.getRegistration(chatScope.href);const subscription=await registration?.pushManager.getSubscription();if(subscription){await api('push_unsubscribe',{endpoint:subscription.endpoint});await subscription.unsubscribe();}await pushRefresh();}catch(_){pushStatus('pushError');}
  }
  function validKey(value,length) {try{return typeof value==='string'&&unb64(value).length===length;}catch(_){return false;} }
  function contactName(contact) {return contact?.profile?.display_name || contact?.display_name || t('friend');}
  function activeContact(id) {const c=vault?.contacts?.[id];return c?.status==='active'?c:null;}
  function avatar(element,profile,fallback) {element.replaceChildren();if(profile?.photo&&/^data:image\/(jpeg|png|webp);base64,[A-Za-z0-9+/=]+$/.test(profile.photo)){const img=document.createElement('img');img.src=profile.photo;img.alt='';element.append(img);element.classList.add('avatar-zoomable');element.title=t('viewPhoto');}else{element.classList.remove('avatar-zoomable');element.removeAttribute('title');element.textContent=(fallback||'?').slice(0,1).toLocaleUpperCase(lang);}}
  function showPhoto(profile,name){if(!profile?.photo)return;$('photo-title').textContent=name;$('photo-full').src=profile.photo;$('photo-full').alt=name;$('photo-dialog').showModal();}
  function lastMessage(peer) {return [...messages.values()].filter(m=>m.peer===peer&&m.kind!=='profile').sort((a,b)=>a.created_at-b.created_at).at(-1);}
  function renderContacts() {
    const query=$('contact-search').value.toLocaleLowerCase(lang);const host=$('contacts');host.replaceChildren();
    const contacts=Object.values(vault.contacts).filter(c=>c.status!=='revoked').sort((a,b)=>(lastMessage(b.id)?.created_at||0)-(lastMessage(a.id)?.created_at||0)||contactName(a).localeCompare(contactName(b),lang));
    $('empty-contacts').hidden=contacts.length>0;
    for(const contact of contacts){const name=contactName(contact);if(query&&!name.toLocaleLowerCase(lang).includes(query))continue;const button=document.createElement('button');button.type='button';button.className='contact'+(selected===contact.id?' active':'');button.dataset.peer=contact.id;button.setAttribute('aria-label',name);const face=document.createElement('span');face.className='avatar';avatar(face,contact.profile,name);face.addEventListener('click',event=>{if(!contact.profile?.photo)return;event.preventDefault();event.stopPropagation();showPhoto(contact.profile,name);});const info=document.createElement('span');info.className='contact-info';const title=document.createElement('span');title.className='contact-name';title.textContent=name;const preview=document.createElement('span');preview.className='contact-preview';const last=lastMessage(contact.id);preview.textContent=contact.status==='revoked'?t('revoked'):contact.status==='key_changed'?t('keyChanged'):last?(last.outgoing?t('you')+': ':'')+(last.kind==='voice'?t('voiceNote'):last.text):t('paired');info.append(title,preview);button.append(face,info);const count=[...messages.values()].filter(m=>m.peer===contact.id&&!m.outgoing&&!m.seen&&m.kind!=='profile').length;if(count){const badge=document.createElement('span');badge.className='unread';badge.textContent=count>99?'99+':String(count);button.append(badge);}button.addEventListener('click',()=>openConversation(contact.id));host.append(button);}
  }
  function releaseMediaUrls(){for(const player of voicePlayers.values()){player.audio.pause();player.audio.removeAttribute('src');player.audio.load();URL.revokeObjectURL(player.url);}voicePlayers.clear();}
  function voiceButton(audio,button){
    const update=()=>{const playing=!audio.paused&&!audio.ended;button.textContent=playing?'❚❚':'▶';button.setAttribute('aria-label',lang==='de'?(playing?'Sprachnachricht pausieren':'Sprachnachricht abspielen'):(playing?'Pause voice message':'Play voice message'));};
    for(const event of ['play','pause','ended'])audio.addEventListener(event,update);
    button.addEventListener('click',()=>{if(audio.paused||audio.ended){for(const p of voicePlayers.values())if(p.audio!==audio)p.audio.pause();if($('voice-preview')!==audio)$('voice-preview').pause();if(audio.ended)audio.currentTime=0;audio.play().catch(()=>notice('voicePlaybackError'));}else audio.pause();});
    update();
  }
  function messageVoicePlayer(m){
    let player=voicePlayers.get(m.id);if(!player){const audio=new Audio();audio.preload='metadata';const url=URL.createObjectURL(new Blob([fromBase64(m.audio.data)],{type:m.audio.mime}));audio.src=url;const button=document.createElement('button');button.type='button';button.className='voice-play';voiceButton(audio,button);player={audio,button,url};voicePlayers.set(m.id,player);}return player.button;
  }
  function renderMessages() {
    const host=$('messages');
    const previousTop=host.scrollTop;
    const nearBottom=host.scrollHeight-host.scrollTop-host.clientHeight<100;
    const hostTop=host.getBoundingClientRect().top;
    const anchor=nearBottom||host.clientHeight===0?null:[...host.querySelectorAll('.message')].find(item=>{const rect=item.getBoundingClientRect();return rect.bottom>hostTop&&rect.top<hostTop+host.clientHeight;});
    const anchorId=anchor?.dataset.id;
    const anchorOffset=anchor?anchor.getBoundingClientRect().top-hostTop:0;
    host.replaceChildren();
    const entries=[...messages.values()].filter(m=>m.peer===selected&&m.kind!=='profile').sort((a,b)=>a.created_at-b.created_at||a.id.localeCompare(b.id));
    if(!entries.length){const empty=document.createElement('p');empty.className='chat-start';empty.textContent=t('startChat');host.append(empty);return;}
    let lastDate='';
    for(const m of entries){const date=new Date(m.created_at*1000);const dateKey=date.toLocaleDateString(lang);if(dateKey!==lastDate){const divider=document.createElement('div');divider.className='day-divider';divider.textContent=date.toDateString()===new Date().toDateString()?t('today'):date.toLocaleDateString(lang,{day:'numeric',month:'long'});host.append(divider);lastDate=dateKey;}
      const bubble=document.createElement('article');bubble.className='message'+(m.outgoing?' outgoing':'');bubble.dataset.id=m.id;
      if(m.kind==='voice'){bubble.append(messageVoicePlayer(m));}else{const body=document.createElement('div');body.textContent=m.text;bubble.append(body);}
      if(m.failure){const failure=document.createElement('pre');failure.className='message-failure';failure.textContent='HTTP '+(m.failure.status||'?')+'\n'+JSON.stringify(m.failure.response,null,2);bubble.append(failure);}
      const meta=document.createElement('span');meta.className='message-meta';const time=document.createElement('time');time.dateTime=date.toISOString();time.textContent=date.toLocaleTimeString(lang,{hour:'2-digit',minute:'2-digit'});meta.append(time);if(m.outgoing){const status=document.createElement('span');const key=m.status==='queued'?'queued':m.status==='delivered'?'delivered':m.status==='expired'?'expired':m.status==='revoked'?'revoked':m.status==='failed'?'failed':'accepted';status.textContent=t(key);meta.append(status);}bubble.append(meta);host.append(bubble);
    }
    if(nearBottom)host.scrollTop=host.scrollHeight;
    else {
      const restored=anchorId?[...host.querySelectorAll('.message')].find(item=>item.dataset.id===anchorId):null;
      if(restored)host.scrollTop+=restored.getBoundingClientRect().top-host.getBoundingClientRect().top-anchorOffset;
      else host.scrollTop=previousTop;
    }
  }
  function renderConversation(){
    const candidate=vault.contacts[selected];const contact=candidate?.status==='revoked'?null:candidate;$('chat-empty').hidden=Boolean(contact);$('conversation').hidden=!contact;if(!contact)return;
    const name=contactName(contact);$('peer-name').textContent=name;avatar($('peer-avatar'),contact.profile,name);$('peer-avatar').onclick=()=>showPhoto(contact.profile,name);$('peer-avatar').onkeydown=event=>{if((event.key==='Enter'||event.key===' ')&&contact.profile?.photo){event.preventDefault();showPhoto(contact.profile,name);}};$('peer-avatar').setAttribute('role',contact.profile?.photo?'button':'img');$('peer-avatar').setAttribute('tabindex',contact.profile?.photo?'0':'-1');$('peer-avatar').setAttribute('aria-label',contact.profile?.photo?t('viewPhoto')+': '+name:name);$('peer-status').textContent=t(contact.status==='revoked'?'revoked':contact.status==='key_changed'?'keyChanged':contact.verified?'verified':'paired');
    const blocked=contact.status!=='active';$('contact-warning').hidden=!blocked;$('contact-warning').textContent=blocked?t(contact.status==='key_changed'?'keyChangedHelp':'revokedHelp'):'';
    for(const id of ['message-input','send-button','record-button','emoji-button'])$(id).disabled=blocked;
    $('verify-button').disabled=blocked;renderMessages();
  }
  function render(){if(!unlocked)return;const profile=vault.profile||{};$('my-name').textContent=profile.display_name||vault.user.display_name;avatar($('my-avatar'),profile,$('my-name').textContent);$('my-avatar').onclick=()=>showPhoto(profile,$('my-name').textContent);renderContacts();renderConversation();}
  async function openConversation(id,scrollToEnd=true){if(!vault.contacts[id])return;if(selected!==id)releaseMediaUrls();selected=id;$('chat-app').classList.add('chat-open');await serialized(async()=>{const changes=[];for(const m of messages.values()){if(m.peer===id&&!m.outgoing&&!m.seen){m.seen=true;changes.push({store:'messages',value:await encryptLocal(m.id,m)});}}if(changes.length)await commit(changes);});render();if(scrollToEnd)$('messages').scrollTop=$('messages').scrollHeight;}
  async function enrollDevice(){
    const token=vault.pending_enrollment||pendingEnrollment;if(!token)throw new Error(t('enrollRetry'));
    const result=await api('enroll',{token,retry_secret:vault.retry_secret,box_public_key:vault.box_public_key,sign_public_key:vault.sign_public_key});
    if(!result.device_token||!result.user?.id)throw new Error(t('enrollFailed'));
    vault.device_token=result.device_token;vault.user=result.user;vault.profile={display_name:result.user.display_name||t('friend'),photo:''};delete vault.pending_enrollment;delete vault.retry_secret;clearPendingEnrollment();await saveVault();
  }
  async function startUnlocked(){
    unlocked=true;sessionEpoch++;document.body.classList.remove('setup-flow');$('welcome').hidden=true;$('chat-app').hidden=false;$('unlock-pass').value='';$('new-pass').value='';$('confirm-pass').value='';
    messages.clear();outbox.clear();
    try{for(const row of await readAll('messages')){const m=await decryptLocal(row);messages.set(m.id,m);}for(const row of await readAll('outbox')){const entry=await decryptLocal(row);outbox.set(entry.id,entry);}}catch(error){lock();throw error;}
    render();setConnection(navigator.onLine?'connecting':'offline');if(!vault.device_token){try{await enrollDevice();render();}catch(_){notice('enrollFailed');}}
    if(navigator.storage?.persist)navigator.storage.persist().catch(()=>{});
    clearInterval(pollTimer);pollTimer=setInterval(()=>{if(!document.hidden)sync();},10000);sync();
    if('serviceWorker' in navigator)navigator.serviceWorker.register('sw.js',{scope:'./'}).then(()=>pushRefresh()).catch(()=>pushStatus('pushError'));else pushRefresh().catch(()=>{});
  }
  function lock(){sessionEpoch++;unlocked=false;stopAndDiscard();clearInterval(pollTimer);localKey=null;vault=null;selected=null;messages.clear();outbox.clear();releaseMediaUrls();$('messages').replaceChildren();$('contacts').replaceChildren();$('chat-app').hidden=true;$('chat-app').classList.remove('chat-open');$('welcome').hidden=false;$('unlock-form').hidden=false;$('enroll-form').hidden=true;$('no-enrollment').hidden=true;$('settings-dialog').close();$('verify-dialog').close();$('unlock-pass').value='';$('unlock-pass').focus();}
  async function refreshContacts(epoch){
    const result=await api('me');if(epoch!==sessionEpoch||!unlocked)return;
    if(result.user.id!==vault.user.id)throw new Error('Wrong device identity');vault.user=result.user;
    const present=new Set();for(const remote of result.contacts||[]){present.add(remote.id);if(!validKey(remote.box_public_key,32)||!validKey(remote.sign_public_key,32))continue;const saved=vault.contacts[remote.id];if(saved){if(saved.box_public_key!==remote.box_public_key||saved.sign_public_key!==remote.sign_public_key){if(!remote.approval_id||remote.approval_id===saved.approval_id){saved.status='key_changed';continue;}saved.box_public_key=remote.box_public_key;saved.sign_public_key=remote.sign_public_key;saved.verified=false;delete saved.profile;delete saved.profileSent;}saved.approval_id=remote.approval_id||null;saved.status=remote.status==='active'?'active':'revoked';if(saved.status==='revoked')delete saved.profile;}else{vault.contacts[remote.id]={id:remote.id,display_name:remote.display_name||t('friend'),box_public_key:remote.box_public_key,sign_public_key:remote.sign_public_key,status:remote.status==='active'?'active':'revoked',approval_id:remote.approval_id||null,verified:false};}}
    for(const saved of Object.values(vault.contacts)){if(!present.has(saved.id))saved.status='revoked';}
    await saveVault();render();
  }
  async function makeEnvelope(peer,kind,content){
    const contact=activeContact(peer);if(!contact)throw new Error(t('noContact'));
    const id=requestId();const created=now();const plain={version:1,id,from:vault.user.id,to:peer,kind,created_at:created,...content};
    const ciphertext=sodium.crypto_box_seal(utf8.encode(JSON.stringify(plain)),unb64(contact.box_public_key));
    if(ciphertext.length>MAX_CIPHER)throw new Error(t('voiceTooLarge'));
    const signature=sodium.crypto_sign_detached(ciphertext,unb64(vault.sign_private_key));
    const wire={id,to:peer,ciphertext:b64(ciphertext),signature:b64(signature),kind,expires_at:created+WEEK};
    const entry={id,wire,created_at:created};const message={...plain,peer,outgoing:true,status:'queued',seen:true};
    await serialized(async()=>{const ops=[{store:'outbox',value:await encryptLocal(id,entry)}];if(kind!=='profile')ops.push({store:'messages',value:await encryptLocal(id,message)});await commit(ops);outbox.set(id,entry);if(kind!=='profile')messages.set(id,message);});
    return id;
  }
  async function flushOutbox(epoch){
    for(const entry of [...outbox.values()].sort((a,b)=>a.created_at-b.created_at)){
      if(epoch!==sessionEpoch||!unlocked)return;let status,failure=null;
      if(entry.wire.expires_at<=now())status='expired';else if(!activeContact(entry.wire.to))status='revoked';else{
        try{const response=await api('send',entry.wire);status=response.status||'queued';}
        catch(error){if(!navigator.onLine||!error.status||error.status>=500||error.status===429)throw error;status=error.status===403||error.status===404?'revoked':'failed';failure={status:error.status,response:error.response||{ok:false,error:error.message}};}
      }
      if(epoch!==sessionEpoch||!unlocked)return;
      await serialized(async()=>{const ops=[{store:'outbox',delete:true,id:entry.id}];const m=messages.get(entry.id);if(m){m.status=status==='queued'?'accepted':status;if(failure)m.failure=failure;else delete m.failure;ops.push({store:'messages',value:await encryptLocal(m.id,m)});}await commit(ops);outbox.delete(entry.id);});
      if(failure)render();
    }
  }
  function validAudio(audio){return audio&&typeof audio.mime==='string'&&/^audio\/(webm|mp4|ogg|wav)(;codecs=[a-zA-Z0-9,.-]+)?$/.test(audio.mime)&&typeof audio.data==='string'&&audio.data.length<MAX_AUDIO*1.4&&fromBase64(audio.data).length<=MAX_AUDIO;}
  function validateInner(inner,outer){
    if(inner.version!==1||inner.id!==outer.id||inner.from!==outer.from||inner.to!==vault.user.id||outer.to!==vault.user.id||inner.kind!==outer.kind||!Number.isInteger(inner.created_at)||inner.created_at<0||inner.created_at>now()+300)throw new Error('Envelope mismatch');
    if(inner.kind==='text'){if(typeof inner.text!=='string'||!inner.text.trim()||inner.text.length>8000)throw new Error('Invalid text');}
    else if(inner.kind==='voice'){if(!validAudio(inner.audio))throw new Error('Invalid audio');}
    else if(inner.kind==='profile'){if(!inner.profile||typeof inner.profile.display_name!=='string'||!inner.profile.display_name.trim()||inner.profile.display_name.length>50||typeof inner.profile.photo!=='string'||inner.profile.photo.length>160000||(inner.profile.photo&&!/^data:image\/(jpeg|png|webp);base64,[A-Za-z0-9+/=]+$/.test(inner.profile.photo)))throw new Error('Invalid profile');}
    else throw new Error('Unknown kind');
  }
  async function receiveMessage(outer,epoch){
    const contact=activeContact(outer.from);if(!contact)throw new Error('Unapproved sender');
    if(typeof outer.id!=='string'||typeof outer.ciphertext!=='string'||outer.ciphertext.length>MAX_CIPHER*1.4||typeof outer.signature!=='string')throw new Error('Invalid envelope');
    const ciphertext=unb64(outer.ciphertext);if(ciphertext.length>MAX_CIPHER||!sodium.crypto_sign_verify_detached(unb64(outer.signature),ciphertext,unb64(contact.sign_public_key)))throw new Error('Invalid signature');
    const plain=sodium.crypto_box_seal_open(ciphertext,unb64(vault.box_public_key),unb64(vault.box_private_key));if(!plain)throw new Error('Could not decrypt');
    const inner=JSON.parse(decoder.decode(plain));validateInner(inner,outer);if(epoch!==sessionEpoch||!unlocked)return;
    // Record and acknowledgement intent are both committed before contacting the core.
    if(inner.kind==='profile'){contact.profile=inner.profile;}else if(!messages.has(inner.id)){await saveMessage({...inner,peer:outer.from,outgoing:false,status:'delivered',seen:selected===outer.from&&!document.hidden});}
    if(!vault.acks.includes(inner.id))vault.acks.push(inner.id);await saveVault();
  }
  async function flushAcks(epoch){
    if(!vault.acks.length)return;const ids=[...vault.acks].slice(0,100);await api('ack',{ids});if(epoch!==sessionEpoch||!unlocked)return;vault.acks=vault.acks.filter(id=>!ids.includes(id));await saveVault();
  }
  async function sync(){
    if(!unlocked||syncBusy||document.hidden)return;
    if(!navigator.onLine){setConnection('offline');return;}
    const epoch=sessionEpoch;syncBusy=true;
    try{
      if(!vault.device_token)await enrollDevice();
      await refreshContacts(epoch);if(epoch!==sessionEpoch||!unlocked)return;
      await flushAcks(epoch);await flushOutbox(epoch);if(epoch!==sessionEpoch||!unlocked)return;
      const result=await api('poll');if(epoch!==sessionEpoch||!unlocked)return;let invalid=false;
      for(const outer of result.messages||[]){try{await receiveMessage(outer,epoch);}catch(_){invalid=true;}}
      if(invalid)notice('invalidMessage');
      for(const receipt of result.receipts||[]){const m=messages.get(receipt.id);if(m?.outgoing&&['queued','delivered','expired','revoked'].includes(receipt.status)){const next=receipt.status==='queued'?'accepted':receipt.status;if(m.status!==next){m.status=next;await saveMessage(m);}}}
      await flushAcks(epoch);if(epoch!==sessionEpoch||!unlocked)return;
      const fingerprint=b64(sodium.crypto_generichash(16,JSON.stringify(vault.profile)));
      for(const contact of Object.values(vault.contacts)){if(contact.status==='active'&&contact.profileSent!==fingerprint){await makeEnvelope(contact.id,'profile',{profile:vault.profile});contact.profileSent=fingerprint;await saveVault();}}
      setConnection('connected');render();
    }catch(error){if(epoch===sessionEpoch&&unlocked)setConnection(navigator.onLine?'syncError':'offline');}
    finally{syncBusy=false;}
  }
  async function sendText(event){event.preventDefault();const text=$('message-input').value.trim();if(!text||!selected)return;const input=$('message-input');$('send-button').disabled=true;try{await makeEnvelope(selected,'text',{text});input.value='';input.style.height='';render();$('messages').scrollTop=$('messages').scrollHeight;sync();}catch(_){notice('storageFailed');}finally{if(unlocked)$('send-button').disabled=!activeContact(selected);}}
  function stopTracks(){if(recordingStream){recordingStream.getTracks().forEach(track=>track.stop());recordingStream=null;}clearInterval(recordingTimer);}
  function stopAndDiscard(){if(recorder&&recorder.state!=='inactive'){recorder.onstop=null;recorder.stop();}recorder=null;stopTracks();voiceBlob=null;$('voice-preview').pause();$('voice-preview').removeAttribute('src');if(voiceUrl)URL.revokeObjectURL(voiceUrl);voiceUrl=null;$('voice-tray').hidden=true;$('voice-preview-play').hidden=true;$('send-voice').hidden=true;$('stop-recording').hidden=false;}
  voiceButton($('voice-preview'),$('voice-preview-play'));
  async function recordVoice(){
    if(!activeContact(selected))return;if(!navigator.mediaDevices?.getUserMedia||!window.MediaRecorder){notice('voiceUnsupported');return;}
    stopAndDiscard();const peer=selected;const epoch=sessionEpoch;
    try{
      const stream=await navigator.mediaDevices.getUserMedia({audio:true});if(!unlocked||epoch!==sessionEpoch||selected!==peer){stream.getTracks().forEach(t=>t.stop());return;}recordingStream=stream;
      const candidates=['audio/webm;codecs=opus','audio/mp4','audio/ogg;codecs=opus','audio/webm'];const mime=candidates.find(x=>MediaRecorder.isTypeSupported(x));recorder=new MediaRecorder(stream,mime?{mimeType:mime,audioBitsPerSecond:32000}:{audioBitsPerSecond:32000});const chunks=[];let bytes=0;const start=Date.now();
      recorder.ondataavailable=event=>{if(event.data.size){chunks.push(event.data);bytes+=event.data.size;if(bytes>MAX_AUDIO&&recorder?.state==='recording')recorder.stop();}};
      recorder.onerror=()=>{stopAndDiscard();notice('micDenied');};
      recorder.onstop=()=>{const finalMime=recorder.mimeType||mime||chunks[0]?.type;stopTracks();if(!unlocked||selected!==peer){stopAndDiscard();return;}voiceBlob=new Blob(chunks,{type:finalMime});if(!voiceBlob.size){stopAndDiscard();notice('voiceEmpty');return;}if(voiceBlob.size>MAX_AUDIO){stopAndDiscard();notice('voiceTooLarge');return;}voiceUrl=URL.createObjectURL(voiceBlob);$('voice-preview').src=voiceUrl;$('voice-preview-play').hidden=false;$('stop-recording').hidden=true;$('send-voice').hidden=false;$('recording-status').textContent=t('voiceReady');};
      recorder.start(500);$('voice-tray').hidden=false;$('recording-status').textContent=t('recording')+' 0:00 / 1:00';recordingTimer=setInterval(()=>{const sec=Math.min(60,Math.floor((Date.now()-start)/1000));$('recording-status').textContent=t('recording')+' '+Math.floor(sec/60)+':'+String(sec%60).padStart(2,'0')+' / 1:00';if(sec>=60&&recorder?.state==='recording')recorder.stop();},250);
    }catch(_){stopAndDiscard();notice('micDenied');}
  }
  async function sendVoice(){if(!voiceBlob||!selected)return;const peer=selected;$('send-voice').disabled=true;try{const bytes=new Uint8Array(await voiceBlob.arrayBuffer());await makeEnvelope(peer,'voice',{audio:{mime:voiceBlob.type,data:arrayBase64(bytes)}});stopAndDiscard();render();sync();}catch(_){notice('storageFailed');}finally{$('send-voice').disabled=false;}}
  async function photoData(file){if(!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size>10*1024*1024)throw new Error(t('profileInvalid'));const bitmap=await createImageBitmap(file);try{const canvas=document.createElement('canvas');canvas.width=256;canvas.height=256;const ctx=canvas.getContext('2d');const side=Math.min(bitmap.width,bitmap.height);ctx.drawImage(bitmap,(bitmap.width-side)/2,(bitmap.height-side)/2,side,side,0,0,256,256);return canvas.toDataURL('image/jpeg',.78);}finally{bitmap.close();}}
  async function saveProfile(){const name=$('profile-name').value.trim();if(!name){notice('nameRequired');return;}const button=$('save-profile');button.disabled=true;try{const file=$('profile-photo').files[0];const photo=file?await photoData(file):vault.profile.photo;vault.profile={display_name:name.slice(0,50),photo};await saveVault();$('profile-photo').value='';render();notice('profileSaved');sync();}catch(error){notice(error.message===t('profileInvalid')?'profileInvalid':'saveError');}finally{button.disabled=false;}}
  function verifyContact(){const contact=activeContact(selected);if(!contact)return;const parts=[vault.box_public_key+vault.sign_public_key,contact.box_public_key+contact.sign_public_key].sort();const code=sodium.to_hex(sodium.crypto_generichash(20,parts.join('|'))).toUpperCase().match(/.{1,4}/g).join(' ');$('safety-code').textContent=code;$('verify-dialog').showModal();}
  async function bootstrap(){
    translate();
    try{
      if(!window.isSecureContext||!crypto.subtle||!window.indexedDB)throw new Error(t('secureRequired'));
      await window.sodium.ready;sodium=window.sodium;db=await openDatabase();
      const saved=await readOne('meta','vault');$('loading').hidden=true;
      if(saved){const remembered=await readOne('meta','device-key');if(remembered?.key){localKey=remembered.key;vault=await decryptLocal(saved);vault.acks||=[];vault.contacts||={};if(!vault.device_token){try{await enrollDevice();}catch(error){if(error.status===400){await commit([{store:'meta',id:'vault',delete:true},{store:'meta',id:'device-key',delete:true}]);localKey=null;vault=null;$('enroll-form').hidden=false;notice('enrollFailed');return;}throw error;}}await startUnlocked();}else{$('unlock-form').hidden=false;$('unlock-pass').focus();}if(pendingEnrollment)notice('identityMismatch');}
      else {$('enroll-form').hidden=false; if(pendingEnrollment){$('setup-code').value=pendingEnrollment;}}
      const standalone=window.matchMedia('(display-mode: standalone)').matches || navigator.standalone===true; $('install-guide').hidden=standalone;
      try{const qr=qrcode(0,'M');qr.addData(new URL('chat.php',location.href).href);qr.make();$('chat-qr').innerHTML=qr.createSvgTag(3,12);}catch(_){}
      if('serviceWorker'in navigator)navigator.serviceWorker.register('sw.js',{scope:'./'}).catch(()=>{});
    }catch(error){$('loading').hidden=true;$('startup-error').textContent=error.message||t('secureRequired');$('startup-error').hidden=false;$('setup-retry').hidden=false;}
  }
  $('unlock-form').addEventListener('submit',async event=>{event.preventDefault();const button=event.submitter;button.disabled=true;try{const saved=await readOne('meta','vault');localKey=await derive($('unlock-pass').value,fromBase64(saved.salt));vault=await decryptLocal(saved);vault.acks||=[];vault.contacts||={};await commit([{store:'meta',value:{id:'device-key',key:localKey}}]);await startUnlocked();}catch(_){localKey=null;vault=null;notice('wrongPass');}finally{button.disabled=false;}});
  $('enroll-form').addEventListener('submit',async event=>{
    event.preventDefault();const pass=$('new-pass').value;let code=$('setup-code').value.replace(/[\s-]/g,'').toUpperCase();if(!/^[A-F0-9]{16}$/.test(code)&&!/^[A-F0-9]{64}$/.test(code)){notice('enrollFailed');return;}if(code.length===64)code=code.toLowerCase();if(pass.length<10){notice('passShort');return;}if(pass!==$('confirm-pass').value){notice('passMismatch');return;}const button=event.submitter;button.disabled=true;
    try{const salt=crypto.getRandomValues(new Uint8Array(32));localKey=await derive(pass,salt);const box=sodium.crypto_box_keypair(),sign=sodium.crypto_sign_keypair();vault={salt:arrayBase64(salt),box_public_key:b64(box.publicKey),box_private_key:b64(box.privateKey),sign_public_key:b64(sign.publicKey),sign_private_key:b64(sign.privateKey),pending_enrollment:code,retry_secret:[...crypto.getRandomValues(new Uint8Array(32))].map(x=>x.toString(16).padStart(2,'0')).join(''),contacts:{},acks:[],user:{id:'pending',display_name:t('friend')},profile:{display_name:t('friend'),photo:''}};
      const record=await encryptLocal('vault',vault);record.salt=vault.salt;record.version=1;await commit([{store:'meta',value:record},{store:'meta',value:{id:'device-key',key:localKey}}]);
      try{await enrollDevice();}catch(error){if(error.status===400){await commit([{store:'meta',id:'vault',delete:true},{store:'meta',id:'device-key',delete:true}]);localKey=null;vault=null;notice('enrollFailed');return;}throw error;}await startUnlocked();
    }catch(_){$('enroll-form').hidden=true;$('startup-error').textContent=t('enrollFailed');$('startup-error').hidden=false;$('setup-retry').hidden=false;}finally{button.disabled=false;}
  });
  $('setup-retry').addEventListener('click',()=>location.reload());
  document.querySelectorAll('.language-toggle').forEach(button=>button.addEventListener('click',()=>setLanguage(lang==='en'?'de':'en')));
  $('language-select').addEventListener('change',event=>setLanguage(event.target.value));
  $('theme-select').addEventListener('change',event=>{const theme=['mantis','ocean'].includes(event.target.value)?event.target.value:'mantis';document.documentElement.dataset.theme=theme;try{localStorage.setItem(preferencePrefix+'theme',theme);}catch(_){}document.querySelector('meta[name="theme-color"]').content=theme==='ocean'?'#056b77':'#6030c8';});
  const resetDialog=$('reset-local-dialog');
  document.querySelectorAll('[data-reset-local]').forEach(button=>{
    button.addEventListener('click',()=>resetDialog.showModal());
  });
  resetDialog.addEventListener('cancel',event=>{if(resettingLocal)event.preventDefault();});
  $('reset-local-confirm').addEventListener('click',resetLocalProfile);
  $('settings-button').addEventListener('click',()=>{$('profile-name').value=vault.profile.display_name;$('settings-dialog').showModal();});
  $('push-enable').addEventListener('click',enablePush);$('push-settings-enable').addEventListener('click',enablePush);$('push-disable').addEventListener('click',disablePush);
  $('push-later').addEventListener('click',()=>{try{localStorage.setItem(preferencePrefix+'push-dismissed','1');}catch(_){}$('push-prompt').hidden=true;});
  $('invite-friend').addEventListener('click',()=>{$('invite-status').textContent='';$('invite-form').reset();$('invite-dialog').showModal();});
  $('invite-cancel').addEventListener('click',()=>$('invite-dialog').close());
  $('invite-form').addEventListener('submit',async event=>{event.preventDefault();const button=event.submitter;button.disabled=true;$('invite-status').textContent='';try{await api('invite_request',{email:$('invite-email').value.trim()});$('invite-status').textContent=t('inviteSent');$('invite-email').value='';}catch(error){$('invite-status').textContent=error.message||t('inviteError');}finally{button.disabled=false;}});
  $('save-profile').addEventListener('click',saveProfile);$('composer').addEventListener('submit',sendText);$('record-button').addEventListener('click',recordVoice);$('stop-recording').addEventListener('click',()=>{if(recorder?.state==='recording')recorder.stop();});$('discard-voice').addEventListener('click',stopAndDiscard);$('send-voice').addEventListener('click',sendVoice);
  $('back-button').addEventListener('click',()=>{stopAndDiscard();$('chat-app').classList.remove('chat-open');});$('show-chats').addEventListener('click',()=>$('chat-app').classList.remove('chat-open'));$('verify-button').addEventListener('click',verifyContact);
  $('mark-verified').addEventListener('click',async()=>{if(activeContact(selected)){vault.contacts[selected].verified=true;await saveVault();render();}$('verify-dialog').close();});
  $('contact-search').addEventListener('input',()=>{if(unlocked)renderContacts();});
  $('message-input').addEventListener('input',event=>{event.target.style.height='auto';event.target.style.height=Math.min(120,event.target.scrollHeight)+'px';});
  $('message-input').addEventListener('keydown',event=>{if(event.key==='Enter'&&!event.shiftKey&&!event.isComposing){event.preventDefault();$('composer').requestSubmit();}});
  const emojis=['😊','😂','😍','🥰','😎','🤩','🥳','😴','🙈','👋','👍','🙌','💪','🤝','❤️','💜','✨','⭐','🌈','☀️','🐱','🐶','🦄','🦖','🎮','⚽','🎨','🎵','🎉','🍕','🍦','🌻'];
  for(const emoji of emojis){const button=document.createElement('button');button.type='button';button.textContent=emoji;button.setAttribute('aria-label',emoji);button.addEventListener('click',()=>{const input=$('message-input');if(input.value.length+emoji.length<=8000){const start=input.selectionStart,end=input.selectionEnd;input.value=input.value.slice(0,start)+emoji+input.value.slice(end);input.focus();input.setSelectionRange(start+emoji.length,start+emoji.length);}$('emoji-picker').hidden=true;});$('emoji-picker').append(button);}
  $('emoji-button').addEventListener('click',()=>$('emoji-picker').hidden=!$('emoji-picker').hidden);
  window.addEventListener('online',()=>{if(unlocked){setConnection('connecting');sync();pushRefresh().catch(()=>pushStatus('pushError'));}});window.addEventListener('offline',()=>{if(unlocked)setConnection('offline');});
  document.addEventListener('visibilitychange',()=>{if(document.hidden){hiddenAt=Date.now();if(recorder?.state==='recording')recorder.stop();}else if(unlocked){sync();if(selected)openConversation(selected,false);hiddenAt=0;}});
  window.addEventListener('beforeinstallprompt',event=>{event.preventDefault();installPrompt=event;$('install-button').hidden=false;$('welcome-install').hidden=false;});$('install-button').addEventListener('click',async()=>{if(installPrompt){await installPrompt.prompt();await installPrompt.userChoice;installPrompt=null;$('install-button').hidden=true;}});$('welcome-install').addEventListener('click',()=>$('install-button').click());window.addEventListener('appinstalled',()=>notice('installDone'));
  // Safari can pan the visual viewport as well as resize it during keyboard animation.
  const viewport=window.visualViewport;
  if(viewport){
    const app=$('chat-app'), log=$('messages');
    // On an iPhone home-screen app Safari may pan the visual viewport while
    // the keyboard opens. Following that pan moves the whole composer again.
    const iphoneSafariPwa=navigator.standalone===true && /iPhone/i.test(navigator.userAgent) && !/(CriOS|FxiOS|EdgiOS|OPiOS)/i.test(navigator.userAgent);
    let settle;
    function fitChat(){
      // Let the browser handle deliberate pinch zoom and temporary invalid sizes.
      if(Math.abs(viewport.scale-1)>.01 || viewport.height<1)return;
      const height=Math.round(viewport.height);
      const top=iphoneSafariPwa?0:Math.max(0,Math.min(Math.round(viewport.offsetTop),window.innerHeight-height));
      const resized=app.style.getPropertyValue('--chat-viewport-height')!==height+'px';
      if(!resized && app.style.getPropertyValue('--chat-viewport-top')===top+'px')return;
      const atEnd=resized && log.clientHeight>0 && log.scrollHeight-log.scrollTop-log.clientHeight<48;
      app.style.setProperty('--chat-viewport-height',height+'px');
      app.style.setProperty('--chat-viewport-top',top+'px');
      if(atEnd)log.scrollTop=log.scrollHeight;
    }
    function settleFit(){
      fitChat();
      clearTimeout(settle);
      settle=setTimeout(fitChat,400);
    }
    viewport.addEventListener('resize',fitChat);
    viewport.addEventListener('scroll',fitChat);
    window.addEventListener('resize',fitChat);
    window.addEventListener('orientationchange',settleFit);
    window.addEventListener('pageshow',settleFit);
    app.addEventListener('focusin',settleFit);
    app.addEventListener('focusout',settleFit);
    fitChat();
  }
  bootstrap();
})();

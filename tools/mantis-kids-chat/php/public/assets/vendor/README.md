# Locally bundled dependency

`sodium.js` is the official single-file browser distribution of **libsodium.js 0.9.0**, downloaded from:

https://raw.githubusercontent.com/jedisct1/libsodium.js/0.9.0/dist/browsers/sodium.js

SHA-256: `33258760e3351ccb50dc38dd2fd48abfdfcae41b5ac14cf6f95877939313e81a`

License: ISC; see `LICENSE.libsodium-js`. The distribution includes the underlying libsodium build and its license notices. No dependency is fetched at runtime.

Used APIs: `crypto_box_keypair`, `crypto_box_seal`, `crypto_box_seal_open`, `crypto_sign_keypair`, `crypto_sign_detached`, `crypto_sign_verify_detached`, `crypto_generichash` and base64 conversion. Browser-local storage uses Web Crypto AES-GCM with a PBKDF2-derived key; this does not add a forward-secret messaging ratchet. Do not claim Signal protocol compatibility or forward secrecy.

qrcode-generator 1.4.4 by Kazuhiko Arase, MIT licensed; bundled from https://registry.npmjs.org/qrcode-generator/-/qrcode-generator-1.4.4.tgz. License notice is included in qrcode.js.

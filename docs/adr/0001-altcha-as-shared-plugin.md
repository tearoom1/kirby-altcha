# 0001 ALTCHA as a small shared plugin

Status: Accepted, 2026-12-05 (user decision, Mathis: "Weg b").

## Context

Double Opt-in and the contact block both need protection against bots that send many forms. The contact block has an image captcha; a typed captcha is a visible task for every visitor and not accessible to blind people. ALTCHA lets the browser solve a proof of work instead, without a third-party service. Several plugins should share one implementation instead of copying it.

Options weighed:

- a) ALTCHA built into each plugin. Downside: the same code and the 400 kB widget in every plugin, updates in several places.
- b) A small plugin of its own that the others suggest and use when installed. Downside: one more package to install.
- c) A larger plugin with several captcha providers (hCaptcha, Turnstile, Friendly Captcha). Downside: third-party services with cookies or data transfer, which the sites avoid; nobody asked for them.

## Decision

b), with these rules:

- The ALTCHA PHP library (`altcha-org/altcha`, MIT) creates and verifies challenges with PBKDF2. The plugin adds the Kirby parts only.
- Challenges are signed with a secret (option or a random file in the storage folder) and carry their expiry; the server keeps no session, so pages with the widget may be cached.
- A solved challenge is accepted once: its signature hash stays in the plugin cache until it expires.
- The widget and its translations are bundled in `assets/`, loaded as module scripts once per page. No CDN.
- The default work (`cost` 5000, `counter` 1000 to 3000) takes about a second in a current browser; `auto="onfocus"` starts it when the visitor enters the form.
- Without JavaScript the form cannot be sent; the widget shows a `<noscript>` hint. Plugins that use ALTCHA make it an option, not the only protection.
- Kirby 5 and 6, PHP 8.2 or newer, as the plugins that use it.

## Consequences

- Double Opt-in (ADR 0009 there) and the contact block offer `captcha: 'altcha'` and report a setup problem when this plugin is missing.
- Widget updates mean copying `altcha.min.js`, `i18n/` and the licence from the npm package.

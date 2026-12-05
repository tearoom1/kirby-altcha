# Kirby ALTCHA

Kirby 5 and 6 plugin: ALTCHA proof-of-work captcha with challenge route, server-side check, Uniform guard and widget snippet. Open source, GitHub `tearoom1/kirby-altcha`. Used by `tearoom1/kirby-double-opt-in` and `tearoom1/kirby-uniform-contact-block`.

## Rules

- Read `docs/adr/` before building. A change to a decision needs a new ADR.
- All logic lives in `src/Altcha.php`. The route, the snippet and the Uniform guard only call it.
- Challenges stay signed and sessionless, so cached pages work. A passing solution is spent in the plugin cache.
- The widget is bundled in `assets/` (no CDN). Update it together with `assets/i18n/` and `assets/ALTCHA-LICENSE.txt` from the npm package `altcha`, and note the version in the commit.
- Interface strings live in `translations/*.php` with the `tearoom1.altcha.` prefix and exist in every shipped language.
- No browser `title` tooltips.
- New packages, also dev packages, need Mathis' OK.
- Code, docs, commits and GitHub texts in English.

## Commands

- `composer test`: all tests. Inside kirby-lab without a plugin `vendor`, run `phpunit -c phpunit.xml` from this folder; the bootstrap falls back to the site's autoloader.

## Release workflow

- Do not create release tags or GitHub releases manually.
- Commit with Conventional Commit messages (`feat:`, `fix:`, `docs:`).
- Push to `main` only when Mathis asks. The `Releases` workflow bumps the version in `composer.json`, writes `CHANGELOG.md`, tags and publishes the GitHub release.
- Verify that the workflow completed and that the tag and release exist.

# Kirby ALTCHA

[ALTCHA](https://altcha.org) for [Kirby](https://getkirby.com): a captcha that nobody has to solve by hand. The visitor's browser solves a small proof-of-work task in about a second, the server checks the solution. No third-party service, no cookies, no tracking, no images to type.

The plugin brings the widget, the challenge route, the server-side check, a [Uniform](https://github.com/mzur/kirby-uniform) guard and a snippet for forms of your own.

- Challenges are signed and need no session, so forms on statically cached pages keep working.
- A solved challenge counts once: the plugin remembers it until it expires.
- The widget ships with the plugin (no CDN) and speaks the site's language in 68 languages.

## Requirements

- Kirby 5 or 6
- PHP 8.2 or newer (Kirby 6 itself needs PHP 8.3 or newer)
- JavaScript in the visitor's browser: without it the form cannot be sent. The widget shows a short hint in a `<noscript>` element.

## Installation

```text
composer require tearoom1/kirby-altcha
```

This also installs the ALTCHA PHP library (`altcha-org/altcha`). A git submodule or a download works only if you install that library yourself with Composer.

## Uniform forms

Print the widget inside the form and add the guard:

```php
<form method="post" action="<?= $page->url() ?>">
    <!-- your fields -->
    <?php snippet('altcha/widget') ?>
    <?= csrf_field() ?>
    <button type="submit">Send</button>
</form>
```

```php
// controller
$form = new \Uniform\Form([/* rules */]);

if ($kirby->request()->is('POST')) {
    $form->altchaGuard()->emailAction([/* … */]);
}
```

A failed check adds an error to the field `altcha` ("Please confirm that you are not a robot." or, for an expired or reused solution, "The check has expired. Please confirm again that you are not a robot."). The guard removes the field from the form data, so it never ends up in an email.

## Forms without Uniform

```php
use TearoomOne\Altcha\Altcha;

$altcha = Altcha::for();

match ($altcha->check(get($altcha->fieldName()))) {
    'ok'              => null,                   // fresh, correct solution
    'expired', 'used' => $error = $altcha->text('expired'),
    default           => $error = $altcha->text('invalid'), // 'missing' or 'invalid'
};
```

`$altcha->verify($payload)` returns a plain `true` or `false`. Call `check()` or `verify()` once per submission: a passing solution is spent.

## Snippet and widget

```php
<?php snippet('altcha/widget', [
    'attributes' => ['auto' => 'onload'],   // any widget attribute, see below
    'language'   => 'de',                    // default: the current Kirby language
]) ?>
```

or in PHP: `Altcha::for()->widget(['auto' => 'onload'], 'de')`.

The snippet prints the script tags (once per page) and the `<altcha-widget>` element with:

- `challenge`: the plugin's challenge route
- `name`: the hidden field the widget fills, `altcha` by default
- `auto="onfocus"`: the browser starts solving as soon as the visitor enters the form, so it is usually done before they reach the button. If not, the widget finishes the task when the form is sent.
- `language`: the widget translation for the current language, if one ships

Other attributes of the widget (`hidelogo`, `hidefooter`, `floating`, `delay` …) are listed in the [ALTCHA widget documentation](https://altcha.org/docs/). Set them per form with `attributes`, or for all forms with the `widget` option.

The JavaScript API works as documented by ALTCHA, for example `form.querySelector('altcha-widget').reset()` after an error sent back by your own script.

## Options

`site/config/config.php`:

```php
return [
    'tearoom1.altcha' => [
        'secret'        => null,               // signing secret, default: a random one in storage/altcha/.secret
        'cost'          => 5000,               // PBKDF2 iterations per attempt
        'counter'       => [1000, 3000],       // range of attempts the browser needs; higher is slower for bots and visitors
        'expires'       => 600,                // seconds a challenge stays valid (at least 30)
        'field'         => 'altcha',           // name of the hidden field
        'route'         => 'altcha/challenge', // route the widget loads its challenge from
        'widget'        => [],                 // widget attributes for all forms, e.g. ['hidelogo' => true]
        'configuration' => [],                 // the widget's `configuration` attribute as an array
        'language'      => null,               // widget language, default: the current Kirby language
        'noscript'      => true,               // hint for visitors without JavaScript
    ],
];
```

Every option can be a closure that receives the Kirby instance.

`secret`: without it the plugin writes a random secret to `storage/altcha/.secret` (or `site/cache/altcha/.secret` when the site has no storage root) and protects the folder with an `.htaccess`. Set it yourself when several servers share one site, or when the folder is not writable. Changing the secret makes all open challenges invalid.

## Styling

The widget takes its colours from CSS custom properties. To follow the text colour of your site, light and dark:

```css
altcha-widget {
    --altcha-color-base: transparent;
    --altcha-color-base-content: currentColor;
    --altcha-border-radius: 6px;
    --altcha-max-width: 20rem;
}
```

More properties are listed in the ALTCHA widget documentation.

## Content Security Policy

The widget loads as a module script from `/media/plugins/tearoom1/altcha/` and fetches its challenge from your own site. It solves the task in web workers created from `blob:` and `data:` URLs. A strict policy needs:

```text
script-src 'self'; connect-src 'self'; worker-src 'self' blob: data:
```

## Caching

The challenge route answers with `Cache-Control: no-store`. Pages with the widget may be cached as a whole: the widget loads a fresh challenge in the browser. Reused solutions are recorded in the plugin cache `tearoom1.altcha`; with several servers, give that cache a shared driver (`cache.tearoom1.altcha` in the Kirby options).

## Privacy

The plugin sends nothing to ALTCHA or anyone else: challenge and check run on your server, the widget comes from your server. It sets no cookie and stores no personal data, only a hash of each used challenge until it expires. A privacy policy usually needs no extra paragraph for it.

## Languages

The plugin's own messages exist in English, German and Italian; other languages fall back to English. Add or change them with Kirby's translations, keys `tearoom1.altcha.invalid`, `tearoom1.altcha.expired` and `tearoom1.altcha.noscript`.

The widget itself ships with all ALTCHA translations.

## Development

```text
composer install
composer test
```

## License

MIT. The bundled ALTCHA widget (`assets/altcha.min.js`, `assets/i18n/`) is © Daniel Regeci, BAU Software s.r.o., MIT licensed, see `assets/ALTCHA-LICENSE.txt`.

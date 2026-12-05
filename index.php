<?php

/**
 * Kirby ALTCHA: self-hosted proof-of-work spam protection for forms.
 * No third-party service, no cookies, no session; works on cached pages.
 *
 * @author  Mathis Koblin
 * @license MIT
 */

use Kirby\Cms\App as Kirby;
use Kirby\Cms\Response;
use TearoomOne\Altcha\Altcha;

// Classes without Composer's autoloader (the ALTCHA library still comes from Composer)
load([
    'TearoomOne\\Altcha\\Altcha' => 'src/Altcha.php',
    // Only used when Uniform is installed and the site calls $form->altchaGuard()
    'Uniform\\Guards\\AltchaGuard' => 'src/Uniform/AltchaGuard.php',
], __DIR__);

Kirby::plugin('tearoom1/altcha', [
    'options' => [
        'cache'         => true,               // remembers solved challenges until they expire
        'secret'        => null,               // signing secret, default a random one in storage/altcha (or cache/altcha)
        'cost'          => 5000,               // PBKDF2 iterations per attempt
        'counter'       => [1000, 3000],       // range of attempts a browser needs on average twice
        'expires'       => 600,                // seconds a challenge stays valid
        'field'         => 'altcha',           // name of the hidden payload field
        'route'         => 'altcha/challenge', // path the widget fetches its challenge from
        'widget'        => [],                 // widget attributes: auto, display, type, theme, workers …
        'configuration' => [],                 // further widget settings, sent as its `configuration` JSON
        'language'      => null,               // widget language, default the current Kirby language or English
        'noscript'      => true,               // hint for visitors without JavaScript
    ],
    'routes' => fn (Kirby $kirby) => [
        [
            'pattern' => Altcha::for($kirby)->routePattern(),
            'method'  => 'GET',
            'action'  => function () {
                if (Altcha::available() === false) {
                    return Response::json(['error' => 'The ALTCHA library is missing: composer require altcha-org/altcha'], 500);
                }

                // A fresh challenge for every request, never from a cache
                return new Response(json_encode(Altcha::for()->challenge(), JSON_UNESCAPED_SLASHES), 'application/json', 200, [
                    'Cache-Control' => 'no-store, max-age=0',
                    'X-Robots-Tag'  => 'noindex',
                ]);
            },
        ],
    ],
    'snippets' => [
        'altcha/widget' => __DIR__ . '/snippets/widget.php',
    ],
    'translations' => [
        'de' => require __DIR__ . '/translations/de.php',
        'en' => require __DIR__ . '/translations/en.php',
        'it' => require __DIR__ . '/translations/it.php',
    ],
]);

<?php
/**
 * ALTCHA widget for a form:
 *
 * snippet('altcha/widget', [
 *     'attributes' => ['display' => 'invisible'], // optional, see README
 *     'language'   => 'de',                       // optional, default the current language
 * ]);
 *
 * Override it by copying this file to site/snippets/altcha/widget.php.
 */

use TearoomOne\Altcha\Altcha;

echo Altcha::for()->widget($attributes ?? [], $language ?? null);

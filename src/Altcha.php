<?php

namespace TearoomOne\Altcha;

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha as Library;
use AltchaOrg\Altcha\CreateChallengeOptions;
use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\VerifySolutionOptions;
use Closure;
use InvalidArgumentException;
use Kirby\Cms\App;
use Kirby\Filesystem\Dir;
use Kirby\Filesystem\F;
use Throwable;

/**
 * Creates ALTCHA challenges, verifies the widget's payload and prints
 * the widget. Challenges are signed and need no session, so forms on
 * statically cached pages work. A solved challenge is accepted once.
 */
class Altcha
{
    public const PREFIX = 'tearoom1.altcha';

    /** @var array<string, bool> assets already printed on this page */
    protected static array $printed = [];

    public function __construct(protected App $kirby)
    {
    }

    public static function for(App|null $kirby = null): static
    {
        return new static($kirby ?? App::instance());
    }

    /**
     * False when the ALTCHA library is missing (install with Composer)
     */
    public static function available(): bool
    {
        return class_exists(Library::class);
    }

    public function option(string $key, mixed $default = null): mixed
    {
        $value = $this->kirby->option(static::PREFIX . '.' . $key, $default);

        return $value instanceof Closure ? $value($this->kirby) : $value;
    }

    /**
     * Name of the hidden field the widget fills with its payload
     */
    public function fieldName(): string
    {
        return (string)$this->option('field', 'altcha');
    }

    /**
     * A new signed challenge for the widget
     */
    public function challenge(): array
    {
        [$min, $max] = $this->counterRange();

        return $this->library()->createChallenge(new CreateChallengeOptions(
            algorithm: new Pbkdf2(),
            cost: max(1, (int)$this->option('cost', 5000)),
            counter: random_int($min, $max),
            expiresAt: time() + $this->expirySeconds(),
        ))->toArray();
    }

    /**
     * Checks a payload: 'ok', 'missing', 'invalid', 'expired' or 'used'.
     * A payload that passes is spent, so the same solution never counts twice.
     */
    public function check(mixed $payload): string
    {
        if (is_string($payload) === false || trim($payload) === '') {
            return 'missing';
        }

        // A payload is a few hundred bytes; anything far larger is not ours
        if (strlen($payload) > 4096) {
            return 'invalid';
        }

        try {
            $payload = Payload::fromBase64(trim($payload));
            $result  = $this->library()->verifySolution(new VerifySolutionOptions(
                payload: $payload,
                algorithm: new Pbkdf2(),
            ));
        } catch (InvalidArgumentException | Throwable) {
            return 'invalid';
        }

        if ($result->expired === true) {
            return 'expired';
        }

        if ($result->verified !== true) {
            return 'invalid';
        }

        return $this->spend((string)$payload->challenge->signature, $payload->challenge->parameters->expiresAt) === true ? 'ok' : 'used';
    }

    /**
     * True if the payload is a fresh, correct solution
     */
    public function verify(mixed $payload): bool
    {
        return $this->check($payload) === 'ok';
    }

    /**
     * URL the widget fetches its challenge from
     */
    public function challengeUrl(): string
    {
        return $this->kirby->url('index') . '/' . $this->routePattern();
    }

    public function routePattern(): string
    {
        return trim((string)$this->option('route', 'altcha/challenge'), '/');
    }

    /**
     * The widget with its script; the script tags appear once per page.
     *
     * @param array $attributes widget attributes, merged over the `widget` option
     */
    public function widget(array $attributes = [], string|null $language = null): string
    {
        $language = $this->language($language);

        $attributes = [
            'challenge' => $this->challengeUrl(),
            'name'      => $this->fieldName(),
            'auto'      => 'onfocus',
            ...(array)$this->option('widget', []),
            ...$attributes,
        ];

        // Without a translation the widget shows English
        if ($language !== null && isset($attributes['language']) === false) {
            $attributes['language'] = $language;
        }

        $configuration = (array)$this->option('configuration', []);

        if ($configuration !== [] && isset($attributes['configuration']) === false) {
            $attributes['configuration'] = json_encode($configuration, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        $html = '';

        foreach ($attributes as $name => $value) {
            if ($value === null || $value === false) {
                continue;
            }

            $html .= ' ' . esc((string)$name, 'attr') . ($value === true ? '' : '="' . esc((string)$value, 'attr') . '"');
        }

        $noscript = $this->option('noscript', true) === true
            ? '<noscript><p class="altcha-noscript">' . esc($this->text('noscript', $language)) . '</p></noscript>'
            : '';

        return $this->scripts($language) . '<altcha-widget' . $html . '></altcha-widget>' . $noscript;
    }

    /**
     * Script tags for the widget and its translation, once per page
     */
    public function scripts(string|null $language = null): string
    {
        $plugin = $this->kirby->plugin('tearoom1/altcha');
        $html   = '';

        if ($plugin === null) {
            return '';
        }

        $files = ['altcha.min.js'];

        if ($language !== null && $language !== 'en') {
            $files[] = 'i18n/' . $language . '.js';
        }

        foreach ($files as $file) {
            if ((static::$printed[$file] ?? false) === true) {
                continue;
            }

            $asset = $plugin->asset($file);

            if ($asset === null) {
                continue;
            }

            static::$printed[$file] = true;

            // Modules run in document order: the widget first, then its translation
            $html .= '<script type="module" src="' . esc($asset->url(), 'attr') . '"></script>';
        }

        return $html;
    }

    /**
     * The widget translation for a language code (default: the `language`
     * option, else the current Kirby language), if one ships
     */
    public function language(string|null $code = null): string|null
    {
        $code ??= $this->option('language') ?? $this->kirby->language()?->code() ?? 'en';
        $code = strtolower(str_replace('_', '-', (string)$code));

        foreach ([$code, substr($code, 0, 2), $this->regional(substr($code, 0, 2))] as $candidate) {
            if ($candidate !== null && ($candidate === 'en' || is_file(dirname(__DIR__) . '/assets/i18n/' . $candidate . '.js'))) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Message for a failed check in the given language
     */
    public function text(string $key, string|null $language = null): string
    {
        $language = $language !== null ? substr($language, 0, 2) : null;

        return (string)(t(static::PREFIX . '.' . $key, null, $language) ?? t(static::PREFIX . '.' . $key, null, 'en'));
    }

    /**
     * For tests that render several pages in one process
     */
    public static function reset(): void
    {
        static::$printed = [];
    }

    /**
     * Languages whose translation exists only with a region
     */
    protected function regional(string $code): string|null
    {
        return [
            'es' => 'es-es',
            'fr' => 'fr-fr',
            'pt' => 'pt-pt',
            'zh' => 'zh-cn',
        ][$code] ?? null;
    }

    protected function library(): Library
    {
        $secret = $this->secret();

        // The key signature lets the server verify without repeating the work
        return new Library(
            hmacSignatureSecret: $secret,
            hmacKeySignatureSecret: hash_hmac('sha256', 'altcha-key', $secret),
        );
    }

    /**
     * @return array{0: int, 1: int}
     */
    protected function counterRange(): array
    {
        $range = $this->option('counter', [1000, 3000]);
        $range = is_array($range) ? array_values($range) : [(int)$range, (int)$range];
        $min   = max(1, (int)($range[0] ?? 1000));
        $max   = max($min, (int)($range[1] ?? $min));

        return [$min, $max];
    }

    protected function expirySeconds(): int
    {
        return max(30, (int)$this->option('expires', 600));
    }

    /**
     * Records a solved challenge until it expires. False if it was used before.
     */
    protected function spend(string $signature, int|float|null $expiresAt): bool
    {
        if ($signature === '') {
            return false;
        }

        $cache   = $this->kirby->cache(static::PREFIX);
        $key     = 'used-' . hash('sha256', $signature);
        $minutes = max(1, (int)ceil((((float)$expiresAt ?: time() + $this->expirySeconds()) - time()) / 60) + 1);

        if ($cache->get($key) !== null) {
            return false;
        }

        $cache->set($key, 1, $minutes);

        return true;
    }

    /**
     * The `secret` option, else a random secret kept in the storage folder
     */
    protected function secret(): string
    {
        $secret = $this->option('secret');

        if (is_string($secret) === true && $secret !== '') {
            return $secret;
        }

        $root = rtrim((string)($this->kirby->root('storage') ?? $this->kirby->root('cache')), '/') . '/altcha';
        $file = $root . '/.secret';

        if (is_file($file) === true && ($stored = trim((string)F::read($file))) !== '') {
            return $stored;
        }

        $secret = bin2hex(random_bytes(32));

        Dir::make($root);
        F::write($root . '/.htaccess', "Require all denied\n");
        F::write($file, $secret);
        @chmod($file, 0600);

        return $secret;
    }
}

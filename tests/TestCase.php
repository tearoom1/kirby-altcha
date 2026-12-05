<?php

namespace TearoomOne\Altcha\Tests;

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha as Library;
use AltchaOrg\Altcha\Challenge;
use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\SolveChallengeOptions;
use Kirby\Cms\App;
use Kirby\Filesystem\Dir;
use PHPUnit\Framework\TestCase as BaseTestCase;
use TearoomOne\Altcha\Altcha;

abstract class TestCase extends BaseTestCase
{
    protected string $tempDir;

    protected mixed $initialErrorHandler = null;
    protected mixed $initialExceptionHandler = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Kirby registers its own handlers; restore PHPUnit's after each test
        $this->initialErrorHandler     = $this->currentErrorHandler();
        $this->initialExceptionHandler = $this->currentExceptionHandler();

        // Canonical path avoids the macOS /var → /private/var symlink
        $this->tempDir = realpath(sys_get_temp_dir()) . '/kirby-altcha-test-' . uniqid();
        Dir::make($this->tempDir . '/content');
    }

    protected function tearDown(): void
    {
        Dir::remove($this->tempDir);
        Altcha::reset();

        while ($this->currentErrorHandler() !== $this->initialErrorHandler) {
            restore_error_handler();
        }

        while ($this->currentExceptionHandler() !== $this->initialExceptionHandler) {
            restore_exception_handler();
        }

        parent::tearDown();
    }

    protected function currentErrorHandler(): mixed
    {
        $handler = set_error_handler(static fn () => false);
        restore_error_handler();

        return $handler;
    }

    protected function currentExceptionHandler(): mixed
    {
        $handler = set_exception_handler(static fn () => null);
        restore_exception_handler();

        return $handler;
    }

    /**
     * A Kirby app with cheap challenges, so tests can solve them quickly
     */
    protected function app(array $options = [], array $props = []): App
    {
        return new App([
            'roots' => [
                'index'   => $this->tempDir,
                'content' => $this->tempDir . '/content',
                'storage' => $this->tempDir . '/storage',
                'cache'   => $this->tempDir . '/cache',
            ],
            'urls' => [
                'index' => 'https://example.com',
            ],
            'options' => [
                'tearoom1.altcha' => [
                    'cost'    => 10,
                    'counter' => [5, 20],
                    ...$options,
                ],
            ],
            ...$props,
        ]);
    }

    /**
     * Solves a challenge like the widget does and returns its base64 payload
     */
    protected function solve(array $challenge): string
    {
        $challenge = Challenge::fromArray($challenge);
        $solution  = (new Library())->solveChallenge(new SolveChallengeOptions(
            algorithm: new Pbkdf2(),
            challenge: $challenge,
        ));

        return (new Payload($challenge, $solution))->toBase64();
    }
}

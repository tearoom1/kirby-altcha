<?php

namespace TearoomOne\Altcha\Tests\Unit;

use TearoomOne\Altcha\Altcha;
use TearoomOne\Altcha\Tests\TestCase;

class AltchaTest extends TestCase
{
    public function testAChallengeIsSignedAndExpires(): void
    {
        $challenge = Altcha::for($this->app())->challenge();

        $this->assertSame('PBKDF2/SHA-256', $challenge['parameters']['algorithm']);
        $this->assertNotEmpty($challenge['signature']);
        $this->assertGreaterThan(time(), $challenge['parameters']['expiresAt']);
    }

    public function testAcceptsASolvedChallengeOnce(): void
    {
        $altcha  = Altcha::for($this->app());
        $payload = $this->solve($altcha->challenge());

        $this->assertSame('ok', $altcha->check($payload));
        $this->assertSame('used', $altcha->check($payload));
        $this->assertFalse($altcha->verify($payload));
    }

    public function testRejectsAMissingOrBrokenPayload(): void
    {
        $altcha = Altcha::for($this->app());

        $this->assertSame('missing', $altcha->check(null));
        $this->assertSame('missing', $altcha->check(''));
        $this->assertSame('missing', $altcha->check(['x']));
        $this->assertSame('invalid', $altcha->check('not base64 !'));
        $this->assertSame('invalid', $altcha->check(base64_encode('{"x":1}')));
        $this->assertSame('invalid', $altcha->check(str_repeat('a', 5000)));
    }

    public function testRejectsAWrongSolution(): void
    {
        $altcha = Altcha::for($this->app());
        $data   = json_decode(base64_decode($this->solve($altcha->challenge())), true);

        $data['solution']['derivedKey'] = str_repeat('0', 64);

        $this->assertSame('invalid', $altcha->check(base64_encode(json_encode($data))));
    }

    public function testRejectsAChallengeSignedWithAnotherSecret(): void
    {
        $payload = $this->solve(Altcha::for($this->app(['secret' => 'one']))->challenge());

        $this->assertSame('invalid', Altcha::for($this->app(['secret' => 'two']))->check($payload));
    }

    public function testRejectsAnExpiredChallenge(): void
    {
        $altcha    = Altcha::for($this->app(['secret' => 'fixed']));
        $challenge = $altcha->challenge();
        $payload   = $this->solve($challenge);

        // The signature covers the expiry, so a later time is a forgery
        $data = json_decode(base64_decode($payload), true);
        $data['challenge']['parameters']['expiresAt'] = time() + 86400;
        $this->assertSame('invalid', $altcha->check(base64_encode(json_encode($data))));

        // A challenge signed with a past expiry counts as expired
        $past = (new \AltchaOrg\Altcha\Altcha('fixed', hash_hmac('sha256', 'altcha-key', 'fixed')))->createChallenge(new \AltchaOrg\Altcha\CreateChallengeOptions(
            algorithm: new \AltchaOrg\Altcha\Algorithm\Pbkdf2(),
            cost: 10,
            counter: 5,
            expiresAt: time() - 10,
        ))->toArray();

        $this->assertSame('expired', $altcha->check($this->solve($past)));
    }

    public function testKeepsAGeneratedSecretOutsideTheWebRoot(): void
    {
        $app = $this->app();
        Altcha::for($app)->challenge();

        $this->assertFileExists($this->tempDir . '/storage/altcha/.secret');
        $this->assertFileExists($this->tempDir . '/storage/altcha/.htaccess');

        // The same secret verifies later requests
        $payload = $this->solve(Altcha::for($app)->challenge());
        $this->assertTrue(Altcha::for($this->app())->verify($payload));
    }

    public function testTheWidgetCarriesItsChallengeUrlAndScriptsOnce(): void
    {
        $altcha = Altcha::for($this->app(['widget' => ['display' => 'invisible'], 'configuration' => ['hideFooter' => true]]));

        $first  = html_entity_decode($altcha->widget(['name' => 'captcha'], 'de'));
        $second = html_entity_decode($altcha->widget([], 'de'));

        $this->assertStringContainsString('challenge="https://example.com/altcha/challenge"', $first);
        $this->assertStringContainsString('name="captcha"', $first);
        $this->assertStringContainsString('display="invisible"', $first);
        $this->assertStringContainsString('language="de"', $first);
        $this->assertStringContainsString('configuration="{"hideFooter":true}"', $first);
        $this->assertStringContainsString('altcha.min.js', $first);
        $this->assertStringContainsString('i18n/de.js', $first);
        $this->assertStringContainsString('<noscript>', $first);

        // The second widget on the same page loads nothing again
        $this->assertStringNotContainsString('<script', $second);
        $this->assertStringContainsString('<altcha-widget', $second);
    }

    public function testPicksAShippedTranslation(): void
    {
        $this->assertSame('de', Altcha::for($this->app(['language' => 'de']))->language());
        $this->assertSame('fr-fr', Altcha::for($this->app(['language' => 'fr']))->language());
        $this->assertSame('pt-br', Altcha::for($this->app(['language' => 'pt_BR']))->language());
        $this->assertSame('en', Altcha::for($this->app())->language());
        $this->assertNull(Altcha::for($this->app(['language' => 'xx']))->language());
        $this->assertSame('it', Altcha::for($this->app(['language' => 'de']))->language('it'));
        $this->assertStringContainsString('i18n/fr-fr.js', html_entity_decode(Altcha::for($this->app())->widget([], 'fr')));
    }

    public function testTheRouteServesAFreshChallenge(): void
    {
        $app      = $this->app();
        $response = $app->call('altcha/challenge', 'GET');

        $this->assertSame(200, $response->code());
        $this->assertSame('application/json', $response->type());
        $this->assertStringContainsString('no-store', $response->headers()['Cache-Control']);
        $this->assertArrayHasKey('signature', json_decode($response->body(), true));
    }

    public function testTexts(): void
    {
        $altcha = Altcha::for($this->app());

        $this->assertSame('Bitte bestätigen Sie, dass Sie kein Roboter sind.', $altcha->text('invalid', 'de'));
        $this->assertSame('Please confirm that you are not a robot.', $altcha->text('invalid', 'xx'));
    }
}

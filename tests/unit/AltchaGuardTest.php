<?php

namespace TearoomOne\Altcha\Tests\Unit;

use TearoomOne\Altcha\Altcha;
use TearoomOne\Altcha\Tests\TestCase;
use Uniform\Exceptions\PerformerException;
use Uniform\Form;
use Uniform\Guards\AltchaGuard;

class AltchaGuardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (class_exists(Form::class) === false) {
            $this->markTestSkipped('Uniform is not installed');
        }
    }

    protected function guard(array $body): AltchaGuard
    {
        $this->app([], ['request' => ['method' => 'POST', 'body' => $body]]);

        return new AltchaGuard(new Form(['message' => []]));
    }

    public function testPassesWithASolvedChallenge(): void
    {
        $payload = $this->solve(Altcha::for($this->app())->challenge());

        $this->guard(['message' => 'Hi', 'altcha' => $payload])->perform();

        $this->addToAssertionCount(1);
    }

    public function testRejectsAFormWithoutSolution(): void
    {
        $this->expectException(PerformerException::class);
        $this->expectExceptionMessage('Please confirm that you are not a robot.');

        $this->guard(['message' => 'Hi'])->perform();
    }

    public function testRejectsAReusedSolution(): void
    {
        $payload = $this->solve(Altcha::for($this->app())->challenge());

        $this->guard(['altcha' => $payload])->perform();

        $this->expectException(PerformerException::class);
        $this->guard(['altcha' => $payload])->perform();
    }

    public function testTheFormMagicMethodFindsTheGuard(): void
    {
        $payload = $this->solve(Altcha::for($this->app())->challenge());
        $app     = $this->app();

        // Uniform reads $_POST and checks its CSRF token
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['csrf_token' => csrf(), 'message' => 'Hi', 'altcha' => $payload];

        $form = (new Form(['message' => []]))->withoutFlashing()->withoutRedirect();
        $form->altchaGuard();

        $this->assertTrue($form->success());
        $this->assertSame('', $form->data('altcha'));

        $app->session()->destroy();
        $_POST = [];
        unset($_SERVER['REQUEST_METHOD']);
    }
}

<?php

namespace Uniform\Guards;

use Kirby\Cms\App;
use TearoomOne\Altcha\Altcha;

/**
 * Uniform guard: `$form->altchaGuard()` accepts the form only with a
 * fresh, correct ALTCHA solution. Options: `field` (default from the
 * plugin's `field` option).
 */
class AltchaGuard extends Guard
{
    public function perform()
    {
        $kirby  = App::instance();
        $altcha = Altcha::for($kirby);
        $field  = (string)$this->option('field', $altcha->fieldName());
        $state  = $altcha->check($kirby->request()->body()->get($field));

        if ($state !== 'ok') {
            $this->reject($altcha->text($state === 'expired' || $state === 'used' ? 'expired' : 'invalid', $kirby->language()?->code()), $field);
        }

        // The payload is no form data
        $this->form->forget($field);
    }
}

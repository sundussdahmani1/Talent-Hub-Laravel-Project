<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocaleSwitchTest extends TestCase
{
    public function test_language_switch_returns_to_the_requested_local_page(): void
    {
        $this->get('/langue/en?return=%2Ftableau-de-bord')
            ->assertRedirect(url('/tableau-de-bord'))
            ->assertSessionHas('locale', 'en');
    }

    public function test_language_switch_does_not_redirect_to_an_external_url(): void
    {
        $this->from('/safe-page')
            ->get('/langue/ar?return=https%3A%2F%2Fexample.org')
            ->assertRedirect(url('/safe-page'))
            ->assertSessionHas('locale', 'ar');
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;
    public function test_can_switch_locale_to_english(): void
    {
        $response = $this->postJson(route('locale.update'), [
            'locale' => 'en',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'locale' => 'en',
            ]);

        $this->assertEquals('en', session('locale'));
        $response->assertCookie('cargotrace_locale', 'en');
    }

    public function test_can_switch_locale_to_indonesian(): void
    {
        $response = $this->postJson(route('locale.update'), [
            'locale' => 'id',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'locale' => 'id',
            ]);

        $this->assertEquals('id', session('locale'));
        $response->assertCookie('cargotrace_locale', 'id');
    }

    public function test_rejects_invalid_locale(): void
    {
        $response = $this->postJson(route('locale.update'), [
            'locale' => 'fr',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['locale']);
    }

    public function test_landing_page_shares_locale(): void
    {
        $response = $this->withSession(['locale' => 'en'])->get('/');

        $response->assertOk();
        $this->assertEquals('en', app()->getLocale());
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SitePagesTest extends TestCase
{
    public function test_home_links_the_desks(): void
    {
        Http::fake(['api.coinbase.com/*' => Http::response([], 503)]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertDontSee('Collaborators & sponsors');
        $response->assertSee(route('banking'), false);
        $response->assertSee(route('register'), false);
        $response->assertSee(route('legal.cookies'), false);
        $response->assertSee(route('updates.store'), false);
    }

    #[DataProvider('pages')]
    public function test_stubbed_pages_render(string $route, string $heading): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.coinbase.com/v2/exchange-rates*' => Http::response(['message' => 'unavailable'], 503),
        ]);

        $response = $this->get(route($route));

        $response->assertOk();
        $response->assertSee($heading);
        $response->assertSee('Emerald Mint is a financial technology company and is not an FDIC-insured bank. Banking services provided by Column N.A., Member FDIC.');
    }

    public function test_newsletter_preview_does_not_keep_the_address(): void
    {
        $response = $this->from(route('home'))->post(route('updates.store'), [
            'email' => 'desk@emeraldmint.test',
        ]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('newsletter', 'You are on the preview list. That address was not stored.');
    }

    public function test_newsletter_preview_requires_an_email(): void
    {
        $response = $this->from(route('company'))->post(route('updates.store'), [
            'email' => '',
        ]);

        $response->assertRedirect(route('company'));
        $response->assertSessionHasErrors(['email' => 'Enter an email address.']);
    }

    public function test_cookie_preference_is_kept_for_the_session(): void
    {
        $response = $this->from(route('legal.cookies'))->post(route('legal.cookies.update'), [
            'preference' => 'all',
        ]);

        $response->assertRedirect(route('legal.cookies'));
        $response->assertSessionHas('emerald-mint.cookies', 'all');
        $response->assertSessionHas('status', 'Cookie preference saved for this preview session.');
    }

    public function test_cookie_preference_rejects_an_unknown_choice(): void
    {
        $response = $this->from(route('legal.cookies'))->post(route('legal.cookies.update'), [
            'preference' => 'marketing',
        ]);

        $response->assertRedirect(route('legal.cookies'));
        $response->assertSessionHasErrors(['preference' => 'Choose a cookie preference.']);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function pages(): array
    {
        return [
            'banking' => ['banking', 'Personal Banking'],
            'yields' => ['yields', 'Crypto Yields'],
            'cards' => ['cards', 'Debit Cards'],
            'security' => ['security', 'Security Center'],
            'company' => ['company', 'About Emerald Mint'],
            'whitepaper' => ['whitepaper', 'Whitepaper'],
            'developers' => ['developers', 'API Docs'],
            'status' => ['status', 'Live Status'],
            'terms' => ['legal.terms', 'Terms of Service'],
            'privacy' => ['legal.privacy', 'Privacy Policy'],
            'fees' => ['legal.fees', 'Fee Schedule'],
            'cookies' => ['legal.cookies', 'Cookie Settings'],
        ];
    }
}

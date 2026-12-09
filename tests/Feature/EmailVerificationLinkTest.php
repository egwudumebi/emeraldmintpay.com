<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_link_with_html_escaped_separators_is_repaired_and_verifies(): void
    {
        $user = User::factory()->unverified()->create();
        $url = $this->verificationUrl($user);
        $escaped = str_replace('&', '&amp;', $url);

        $this->actingAs($user)->get($escaped)->assertRedirect($url);
        $this->actingAs($user)->get($url)->assertRedirect(route('desk'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_an_invalid_link_returns_to_the_verify_page_with_an_error(): void
    {
        $user = User::factory()->unverified()->create();
        $tampered = $this->verificationUrl($user).'0';

        $response = $this->actingAs($user)->get($tampered);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas('error', 'That verification link is invalid or has expired. Send yourself a new one below.');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        $this->actingAs($user)->get(route('verification.notice'))
            ->assertSee('That verification link is invalid or has expired.');
    }

    public function test_an_expired_link_returns_to_the_verify_page_with_an_error(): void
    {
        $user = User::factory()->unverified()->create();
        $url = $this->verificationUrl($user);

        $this->travel(2)->hours();

        $this->actingAs($user)->get($url)
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('error');
    }

    private function verificationUrl(User $user): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)],
        );
    }
}

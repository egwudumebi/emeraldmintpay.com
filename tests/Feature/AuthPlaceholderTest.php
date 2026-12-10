<?php

namespace Tests\Feature;

use App\CorporateEntity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthPlaceholderTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_in_and_open_account_link_to_the_placeholder_desks(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee(route('login'), false);
        $response->assertSee(route('register'), false);
    }

    public function test_login_form_renders_email_and_password_fields(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee(['Sign in', 'Email', 'Password', 'Show password']);
        $response->assertDontSee('Corporate entity');
        $response->assertSee('images/auth-panel.jpg', false);
    }

    public function test_the_application_is_a_step_by_step_form_without_an_id_upload_or_pin(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
        $response->assertSee([
            'Are you already an Emerald Mint customer?',
            'Yes, log in',
            'Account type',
            'Personal',
            'Business',
            'Legal business name',
            'your legal name?',
            'How can we reach you?',
            'Where do you live?',
            'P.O. boxes can',
            'Country of residence',
            "Côte d'Ivoire",
            'Social Security number or ITIN',
            'Employment status',
            'Where will your money come from?',
            'W-9 certification',
            'Terms of Service',
            'Create your login',
            'Submit application',
        ]);
        $response->assertSee('data-register-wizard', false);
        $response->assertSee('data-country-select', false);
        $response->assertDontSee('Corporate treasury');
        $response->assertDontSee('name="document_file"', false);
        $response->assertDontSee('name="transaction_pin"', false);
        $response->assertDontSee('enctype="multipart/form-data"', false);
    }

    public function test_login_rejects_an_empty_submission(): void
    {
        $response = $this->from(route('login'))->post(route('login.store'), []);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'email' => 'Enter the email on the account.',
            'password' => 'Enter your password.',
        ]);
        $this->assertGuest();
    }

    public function test_login_opens_a_session_when_the_account_matches(): void
    {
        User::factory()->create([
            'email' => 'ada@emeraldmint.test',
            'password' => 'preview-pass',
            'entity' => CorporateEntity::Business,
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'ada@emeraldmint.test',
            'password' => 'preview-pass',
            'entity' => 'business',
        ]);

        $response->assertRedirect(route('desk'));
        $this->assertAuthenticated();
    }

    public function test_login_rejects_unknown_details(): void
    {
        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'ada@emeraldmint.test',
            'password' => 'preview-pass',
            'entity' => 'business',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email' => 'Those details do not match an account.']);
        $this->assertGuest();
    }

    public function test_register_preview_does_not_create_a_profile(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), $this->registrationDetails([
            'email' => 'ada@emeraldmint.test',
            'password' => 'preview-pass',
            'password_confirmation' => 'different-pass',
        ]));

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['password' => 'The password confirmation does not match.']);
        $this->assertGuest();
    }

    public function test_register_opens_a_preview_book(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), $this->registrationDetails([
            'email' => 'ada@emeraldmint.test',
            'password' => 'preview-pass',
            'password_confirmation' => 'preview-pass',
            'entity' => 'business',
            'business_name' => 'Ada Holdings LLC',
            'business_structure' => 'llc',
            'ein' => '12 3456789',
            'business_role' => 'Managing member',
        ]));

        $response->assertRedirect(route('verification.notice'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'ada@emeraldmint.test',
            'entity' => 'business',
        ]);
        $this->assertDatabaseHas('identity_checks', [
            'legal_name' => 'Ada Holdings LLC',
            'registration_number' => '12-3456789',
            'business_structure' => 'llc',
        ]);
        $total = auth()->user()?->holdings()->where('currency', 'USD')->pluck('amount')->reduce(
            fn (string $carry, mixed $amount): string => bcadd($carry, (string) $amount, 8),
            '0',
        );
        $this->assertSame(0, bccomp((string) $total, '0', 8));
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PreviewLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BeneficiaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_a_beneficiary_keeps_only_the_last_four_digits_and_lists_it_on_transfers(): void
    {
        $user = $this->openBook();
        $other = $this->openBook('bea@emeraldmint.test');

        $response = $this->actingAs($user)->post(route('desk.beneficiaries.store'), [
            'label' => 'North Supplier',
            'account_name' => 'North Supply Ltd',
            'account_number' => '9876 5432 1098',
            'bank_name' => 'Cedar Clearing Bank',
            'currency' => 'USD',
        ]);

        $response->assertRedirect(route('desk.beneficiaries'));
        $response->assertSessionHas('status', 'Beneficiary saved. The full account number was not stored.');

        $this->assertFalse(Schema::hasColumn('beneficiaries', 'account_number'));
        $this->assertDatabaseHas('beneficiaries', [
            'user_id' => $user->id,
            'label' => 'North Supplier',
            'account_name' => 'North Supply Ltd',
            'account_last4' => '1098',
            'bank_name' => 'Cedar Clearing Bank',
            'currency' => 'USD',
        ]);

        $page = $this->actingAs($user)->get(route('desk.beneficiaries'));
        $page->assertOk();
        $page->assertSee('North Supplier');
        $page->assertSee('North Supply Ltd · ****1098 · Cedar Clearing Bank · USD');
        $page->assertDontSee('987654321098');

        $payments = $this->actingAs($user)->get(route('desk.payments'));
        $payments->assertOk();
        $payments->assertSee('North Supplier · ****1098');

        $hidden = $this->actingAs($other)->get(route('desk.beneficiaries'));
        $hidden->assertOk();
        $hidden->assertDontSee('North Supplier');
    }

    public function test_the_holder_can_remove_a_beneficiary_and_another_user_cannot(): void
    {
        $user = $this->openBook();
        $other = $this->openBook('bea@emeraldmint.test');

        $beneficiary = $user->beneficiaries()->create([
            'label' => 'North Supplier',
            'account_name' => 'North Supply Ltd',
            'account_last4' => '1098',
            'bank_name' => 'Cedar Clearing Bank',
            'currency' => 'USD',
        ]);

        $this->actingAs($other)->delete(route('desk.beneficiaries.destroy', $beneficiary))->assertNotFound();
        $this->assertDatabaseHas('beneficiaries', ['id' => $beneficiary->id]);

        $this->actingAs($user)
            ->delete(route('desk.beneficiaries.destroy', $beneficiary))
            ->assertRedirect(route('desk.beneficiaries'))
            ->assertSessionHas('status', 'Beneficiary removed.');

        $this->assertDatabaseMissing('beneficiaries', ['id' => $beneficiary->id]);
    }

    public function test_saving_a_beneficiary_validates_the_fields(): void
    {
        $user = $this->openBook();

        $empty = $this->actingAs($user)->from(route('desk.beneficiaries'))->post(route('desk.beneficiaries.store'), []);
        $empty->assertRedirect(route('desk.beneficiaries'));
        $empty->assertSessionHasErrors([
            'label' => 'Name the beneficiary.',
            'account_name' => 'Enter the account name.',
            'account_number' => 'Enter the account number.',
            'bank_name' => 'Enter the bank name.',
            'currency' => 'Choose a currency.',
        ]);

        $short = $this->actingAs($user)->from(route('desk.beneficiaries'))->post(route('desk.beneficiaries.store'), [
            'label' => 'North Supplier',
            'account_name' => 'North Supply Ltd',
            'account_number' => '123',
            'bank_name' => 'Cedar Clearing Bank',
            'currency' => 'CHF',
        ]);
        $short->assertRedirect(route('desk.beneficiaries'));
        $short->assertSessionHasErrors([
            'account_number' => 'Enter at least the last 4 digits.',
            'currency' => 'Choose a currency.',
        ]);
        $short->assertSessionMissing('_old_input.account_number');
        $this->assertSame(0, $user->beneficiaries()->count());
    }

    public function test_a_guest_is_sent_to_sign_in_for_beneficiaries(): void
    {
        $this->get(route('desk.beneficiaries'))->assertRedirect(route('login'));
        $this->post(route('desk.beneficiaries.store'), [])->assertRedirect(route('login'));
    }

    private function openBook(string $email = 'ada@emeraldmint.test'): User
    {
        $user = User::factory()->create(['email' => $email]);
        app(PreviewLedger::class)->open($user);
        $user->acceptCurrentTerms();

        return $user;
    }
}

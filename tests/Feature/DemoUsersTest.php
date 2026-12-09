<?php

namespace Tests\Feature;

use App\Models\User;
use App\StaffRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_users_can_sign_in_and_open_their_desks(): void
    {
        $this->seed();

        $ada = $this->signIn('ada.treasury@emeraldmint.test', 'treasury');
        $desk = $this->actingAs($ada)->get(route('desk'));
        $desk->assertOk();
        $desk->assertSee('Your book');
        $desk->assertSee('25,000.00');
        $desk->assertSee('Book menu', false);
        $desk->assertSee('Wires and ACH');
        $desk->assertDontSee('Personal Banking');

        $bea = User::query()->where('email', 'bea.treasury@emeraldmint.test')->first();
        $this->assertInstanceOf(User::class, $bea);
        $this->assertSame($ada->entity, $bea->entity);

        $nia = User::query()->where('email', 'nia.client@emeraldmint.test')->first();
        $this->assertInstanceOf(User::class, $nia);
        $this->assertNotNull($nia->live_cleared_at);
        $this->assertTrue($nia->hasAcceptedCurrentTerms());

        $mina = $this->signIn('mina.admin@emeraldmint.test', 'institutional');
        $this->assertSame(StaffRole::Admin, $mina->staff_role);
        $operations = $this->actingAs($mina)->get(route('operations'));
        $operations->assertOk();
        $operations->assertSee('Operations');
        $operations->assertSee('Ada Treasury');

        $rae = User::query()->where('email', 'rae.review@emeraldmint.test')->first();
        $otto = User::query()->where('email', 'otto.operate@emeraldmint.test')->first();
        $this->assertSame(StaffRole::Reviewer, $rae?->staff_role);
        $this->assertSame(StaffRole::Operator, $otto?->staff_role);

        $this->seed();
        $this->assertSame(1, User::query()->where('email', 'ada.treasury@emeraldmint.test')->count());
        $this->assertSame(7, User::query()->count());
    }

    private function signIn(string $email, string $entity): User
    {
        $existing = User::query()->where('email', $email)->first();
        $expectedRedirect = ($existing instanceof User && $existing->staff) ? route('operations') : route('desk');

        $this->post(route('login.store'), [
            'email' => $email,
            'password' => 'preview-pass',
            'entity' => $entity,
        ])->assertRedirect($expectedRedirect);

        $user = User::query()->where('email', $email)->first();
        $this->assertInstanceOf(User::class, $user);

        return $user;
    }
}

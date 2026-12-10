<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PreviewLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeskShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_desk_shows_finchase_shell_landmarks(): void
    {
        $this->seed();

        $this->post(route('login.store'), [
            'email' => 'ada.treasury@emeraldmint.test',
            'password' => 'preview-pass',
            'entity' => 'business',
        ])->assertRedirect(route('desk'));

        $user = User::query()->where('email', 'ada.treasury@emeraldmint.test')->firstOrFail();
        $desk = $this->actingAs($user)->get(route('desk'));

        $desk->assertOk();
        $desk->assertSee('Welcome back', false);
        $desk->assertSee('+ Add Money', false);
        $desk->assertSee('My Cards', false);
        $desk->assertSee('Dashboard', false);
        $desk->assertSee('Transfer', false);
        $desk->assertSee('Book menu', false);
    }

    public function test_desk_routes_render_inside_the_shell(): void
    {
        $user = User::factory()->create();
        app(PreviewLedger::class)->open($user);
        $user->acceptCurrentTerms();

        $routes = [
            'desk',
            'desk.cards',
            'desk.payments',
            'desk.activity',
            'desk.statements',
            'desk.deposit',
            'desk.beneficiaries',
            'desk.identity',
            'desk.security',
            'desk.services',
            'desk.alerts',
            'desk.support',
            'desk.profile',
            'desk.yield',
            'desk.screening',
            'desk.agreements',
            'desk.audit',
        ];

        foreach ($routes as $name) {
            $response = $this->actingAs($user)->get(route($name));
            $response->assertOk();
            $response->assertSee('Welcome back', false);
            $response->assertSee('Move money');
            $response->assertSee('Add money');
            $response->assertSee('Book menu', false);
        }

        $local = $this->actingAs($user)->get(route('desk.payments', ['tab' => 'local']));
        $local->assertOk();
        $local->assertSee('Local transfer (ACH)');
        $local->assertSee('ACH account type');

        $internal = $this->actingAs($user)->get(route('desk.payments', ['tab' => 'internal']));
        $internal->assertOk();
        $internal->assertSee('Internal transfer');
        $internal->assertSee('Open Dashboard move');
    }
}

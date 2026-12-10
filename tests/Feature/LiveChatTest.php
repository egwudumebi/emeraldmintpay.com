<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LiveChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['api.coinbase.com/*' => Http::response([], 503)]);
    }

    public function test_the_widget_is_not_loaded_until_a_property_is_configured(): void
    {
        config(['services.tawk.property_id' => null]);

        $this->get(route('home'))->assertOk()->assertDontSee('embed.tawk.to', false);
    }

    public function test_the_widget_loads_for_visitors_and_customers_when_configured(): void
    {
        config(['services.tawk.property_id' => 'abc123', 'services.tawk.widget_id' => 'widget9']);

        $this->get(route('home'))->assertOk()->assertSee('https:\/\/embed.tawk.to\/abc123\/widget9', false);

        $customer = User::factory()->create(['name' => 'Ada Okafor', 'email' => 'ada@emeraldmint.test']);

        $desk = $this->actingAs($customer)->get(route('desk.support'));
        $desk->assertOk();
        $desk->assertSee('embed.tawk.to', false);
        $desk->assertSee('"email":"ada@emeraldmint.test"', false);
    }

    public function test_the_widget_is_hidden_from_staff(): void
    {
        config(['services.tawk.property_id' => 'abc123']);
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('operations'))->assertOk()->assertDontSee('embed.tawk.to', false);
    }
}

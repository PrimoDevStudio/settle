<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_guests_see_the_pricing_page(): void
    {
        $this->get('/')->assertOk()->assertSee('R249')->assertSee('Choose Team');
    }

    public function test_boards_need_a_plan(): void
    {
        $thandi = User::where('email', 'thandi@example.com')->first();

        $this->actingAs($thandi)->get('/boards')->assertRedirect('/billing');
    }

    public function test_the_seeded_subscriber_can_use_the_app(): void
    {
        $sipho = User::where('email', 'sipho@example.com')->first();

        $this->assertTrue($sipho->subscribed('default', 'PLN_plotline_team'));
        $this->actingAs($sipho)->get('/boards')->assertOk()->assertSee('Spring launch');
    }

    public function test_a_customer_can_subscribe_through_the_test_checkout(): void
    {
        $thandi = User::where('email', 'thandi@example.com')->first();

        $checkout = $this->actingAs($thandi)->post('/billing/subscribe', ['plan' => 'PLN_plotline_solo'])->headers->get('Location');
        $reference = basename(parse_url($checkout, PHP_URL_PATH));

        $back = $this->post("/settle/fake/checkout/$reference", ['outcome' => 'success'])->headers->get('Location');
        $this->get($back)->assertRedirect('/billing');

        $this->actingAs($thandi->fresh())->get('/boards')->assertOk();
        $this->actingAs($thandi->fresh())->get('/billing')->assertSee('Solo')->assertSee('Active');
    }

    public function test_demo_controls_move_the_subscription_along(): void
    {
        $sipho = User::where('email', 'sipho@example.com')->first();

        $this->actingAs($sipho)->post('/demo/simulate/failed')->assertSessionHas('settle.status');
        $this->assertTrue($sipho->fresh()->subscription()->pastDue());

        $this->actingAs($sipho->fresh())->get('/boards')->assertRedirect('/billing');
    }
}

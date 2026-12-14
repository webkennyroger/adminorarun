<?php

use App\Models\SubscriptionPlan;
use App\Models\User;

test('a plain regular user can reach billing', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/billing');

    $response->assertOk();
});

test('an admin can also reach billing', function () {
    $admin = User::factory()->create();
    $admin->profile()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->get('/billing');

    $response->assertOk();
});

test('a guest is redirected to login when visiting billing', function () {
    $response = $this->get('/billing');

    $response->assertRedirect(route('login'));
});

function billingPlan(): SubscriptionPlan
{
    return SubscriptionPlan::create([
        'name' => 'Plano Básico',
        'slug' => 'plano-basico-mensal',
        'stripe_plan_id' => 'price_teste',
        'price' => 1990,
        'currency' => 'BRL',
        'billing_period' => 'monthly',
        'features' => [],
        'is_active' => true,
    ]);
}

test('switching plans is not possible by GET, which changes billing state', function () {
    $plan = billingPlan();

    $this->actingAs(User::factory()->create())->get('/billing/subscribe/'.$plan->id)->assertStatus(405);
});

test('subscribing is a POST route behind auth and the billing page form posts it with the CSRF token', function () {
    $plan = billingPlan();

    expect(route('billing.subscribe', $plan->id))->toEndWith('/billing/subscribe/'.$plan->id)
        ->and(app('router')->getRoutes()->getByName('billing.subscribe')->methods())->toContain('POST')->not->toContain('GET');

    $this->post('/billing/subscribe/'.$plan->id)->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())->get('/billing')
        ->assertOk()
        ->assertSee('action="'.route('billing.subscribe', $plan->id).'" method="POST"', false)
        ->assertSee('name="_token"', false);
});

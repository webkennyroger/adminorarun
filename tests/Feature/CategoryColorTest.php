<?php

use App\Models\Category;
use App\Models\Club;
use App\Models\Segment;
use App\Models\User;

test('colorFor finds the category colour by name, ignoring case and accents', function () {
    Category::create(['name' => 'Corrida', 'slug' => 'corrida', 'color' => 'red']);
    Category::create(['name' => 'Natação', 'slug' => 'natacao', 'color' => 'cyan']);

    expect(Category::colorFor('corrida'))->toBe('red')
        ->and(Category::colorFor('Natação'))->toBe('cyan')
        ->and(Category::colorFor('Trilha'))->toBe('emerald') // sem categoria cadastrada: cor padrão do esporte
        ->and(Category::colorFor('Esporte desconhecido'))->toBe('zinc')
        ->and(Category::colorFor(null))->toBe('zinc');
});

test('segment and club tables show the category colour', function () {
    Category::create(['name' => 'Ciclismo', 'slug' => 'ciclismo', 'color' => 'blue']);
    Segment::factory()->create(['sport_type' => 'ciclismo']);
    Club::factory()->create(['category' => 'Ciclismo']);

    $admin = User::factory()->create();
    $admin->profile()->update(['role' => 'admin']);

    $this->actingAs($admin)->get(route('admin.segments.index'))->assertOk()->assertSee('bg-blue-500', false);
    $this->actingAs($admin)->get(route('admin.clubs.index'))->assertOk()->assertSee('bg-blue-500', false);
});

<?php

use Database\Seeders\Showcase\Personas;

test('the cast has 36 unique, well-formed personas', function () {
    $personas = Personas::all();

    expect($personas)->toHaveCount(36)
        ->and(array_unique(array_column($personas, 'slug')))->toHaveCount(36)
        ->and(array_unique(array_column($personas, 'nickname')))->toHaveCount(36)
        ->and(array_unique(array_column($personas, 'name')))->toHaveCount(36);

    foreach ($personas as $persona) {
        expect($persona['slug'])->toMatch('/^[a-z]+\.[a-z]+$/')
            ->and($persona['nickname'])->toMatch('/^[A-Za-z0-9_-]{3,30}$/')
            ->and($persona['gender'])->toBeIn(['male', 'female'])
            ->and($persona['age'])->toBeBetween(19, 62)
            ->and($persona['level'])->toBeIn(['iniciante', 'intermediário', 'avançado', 'elite-amador'])
            ->and($persona['sport'])->toBeIn(['corrida de rua', 'trail', 'ciclismo', 'caminhada'])
            ->and($persona['plan'])->toBeIn(['free', 'monthly', 'annual'])
            ->and($persona['role'])->toBeIn(['user', 'manager', 'admin'])
            ->and($persona['status'])->toBeIn(['active', 'banned', 'suspended'])
            ->and($persona['privacy'])->toBeIn(['public', 'followers', 'private'])
            ->and($persona['bio'])->not->toBeEmpty()
            ->and($persona['state'])->toHaveLength(2)
            ->and($persona['birth_date'])->toMatch('/^\d{4}-\d{2}-\d{2}$/');
    }
});

test('the cast has the roles the panel and the app need', function () {
    expect(Personas::withTrait('influencer'))->toHaveCount(2)
        ->and(Personas::withTrait('moderator'))->toHaveCount(1)
        ->and(Personas::withTrait('banned'))->toHaveCount(1)
        ->and(Personas::withTrait('suspended'))->toHaveCount(1)
        ->and(Personas::withTrait('new_account'))->toHaveCount(1)
        ->and(Personas::withTrait('private'))->toHaveCount(2);

    expect(Personas::find(Personas::withTrait('banned')[0])['status'])->toBe('banned')
        ->and(Personas::find(Personas::withTrait('moderator')[0])['role'])->toBe('manager');
});

test('personas are indexed by slug and never use the super admin or a real domain', function () {
    $bySlug = Personas::bySlug();

    expect($bySlug)->toHaveCount(36)->and($bySlug['mariana.alves']['name'])->toBe('Mariana Alves');
    expect(fn () => Personas::find('ninguem.existe'))->toThrow(InvalidArgumentException::class);
    expect(strtolower(implode(' ', array_keys($bySlug))))->not->toContain('orarun');
});

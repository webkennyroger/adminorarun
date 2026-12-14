<?php

use Database\Seeders\Showcase\ShowcaseContext;
use Database\Seeders\Showcase\ShowcaseModule;
use Database\Seeders\Showcase\ShowcaseModules;

function fakeShowcaseModule(string $name, array $dependsOn = []): ShowcaseModule
{
    return new class($name, $dependsOn) extends ShowcaseModule
    {
        public function __construct(private string $moduleName, private array $deps) {}

        public function name(): string
        {
            return $this->moduleName;
        }

        public function dependsOn(): array
        {
            return $this->deps;
        }

        public function run(ShowcaseContext $ctx): void {}
    };
}

test('modules are ordered by dependency, ties by name', function () {
    $modules = [];
    foreach ([fakeShowcaseModule('chat', ['users']), fakeShowcaseModule('feed', ['users', 'activities']), fakeShowcaseModule('activities', ['users']), fakeShowcaseModule('users')] as $module) {
        $modules[$module->name()] = $module;
    }

    expect(array_keys(ShowcaseModules::order($modules)))->toBe(['users', 'activities', 'chat', 'feed']);
});

test('a missing dependency and a cycle are errors', function () {
    expect(fn () => ShowcaseModules::order(['a' => fakeShowcaseModule('a', ['zzz'])]))->toThrow(RuntimeException::class, 'zzz');
    expect(fn () => ShowcaseModules::order(['a' => fakeShowcaseModule('a', ['b']), 'b' => fakeShowcaseModule('b', ['a'])]))->toThrow(RuntimeException::class, 'circular');
});

test('the Modules folder is discovered automatically and users comes first', function () {
    $modules = ShowcaseModules::discover();

    expect($modules)->toHaveKey('users')->and(array_key_first($modules))->toBe('users');
});

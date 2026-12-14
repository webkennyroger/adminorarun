<?php

test('app version answers neutral values that do not force an update when nothing is configured', function () {
    $this->getJson('/api/app-version')
        ->assertOk()
        ->assertExactJson([
            'version' => '1.0.0',
            'build' => 0,
            'url' => null,
            'message' => 'Uma nova versão do Ora Run está disponível!',
            'update_required' => false,
        ]);
});

test('app version reads versions, store links and requirement from configuration per platform', function () {
    config([
        'mobile.android_version' => '1.4.0',
        'mobile.ios_version' => '1.5.0',
        'mobile.build' => 14,
        'mobile.play_url' => 'https://play.google.com/store/apps/details?id=app.ora',
        'mobile.store_url' => 'https://apps.apple.com/app/ora',
        'mobile.update_required' => true,
    ]);

    $this->getJson('/api/app-version')
        ->assertOk()
        ->assertJsonPath('version', '1.4.0')
        ->assertJsonPath('build', 14)
        ->assertJsonPath('url', 'https://play.google.com/store/apps/details?id=app.ora')
        ->assertJsonPath('update_required', true);

    $this->getJson('/api/app-version?platform=ios')
        ->assertOk()
        ->assertJsonPath('version', '1.5.0')
        ->assertJsonPath('url', 'https://apps.apple.com/app/ora');
});

test('app version no longer mentions the old brand', function () {
    expect($this->getJson('/api/app-version')->getContent())->not->toContain('MERE', 'mere-app');
});

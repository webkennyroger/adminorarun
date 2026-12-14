<?php

use App\Models\User;

test('profile page is displayed', function () {
    $user = User::factory()->create();
    $user->profile()->update(['role' => 'admin']);
    $this->actingAs($user);

    $this->get(route('profile.edit'))->assertOk();
});

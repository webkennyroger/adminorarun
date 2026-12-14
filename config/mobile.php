<?php

/*
|--------------------------------------------------------------------------
| Versão do app móvel (GET /api/app-version)
|--------------------------------------------------------------------------
|
| Tudo vem do ambiente. Sem nenhuma variável, o endpoint devolve valores
| neutros que não pedem atualização: versão 1.0.0, build 0, sem link de loja
| e `update_required` falso.
|
*/

return [

    'android_version' => env('APP_ANDROID_VERSION', '1.0.0'),
    'ios_version' => env('APP_IOS_VERSION', '1.0.0'),

    // Número de build mais recente publicado (compatível com quem compara o build).
    'build' => (int) env('APP_BUILD', 0),

    // Ficha do app na App Store / Google Play (vazio = sem link).
    'store_url' => env('APP_STORE_URL'),
    'play_url' => env('APP_PLAY_URL'),

    // Quando verdadeiro, o app deve exigir a atualização.
    'update_required' => (bool) env('APP_UPDATE_REQUIRED', false),

    'update_message' => 'Uma nova versão do Ora Run está disponível!',

];

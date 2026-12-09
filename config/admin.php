<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Primeiro administrador
    |--------------------------------------------------------------------------
    |
    | Lidos por Database\Seeders\AdminSeeder (php artisan db:seed). O administrador só é criado se
    | ainda não existir nenhum. Nunca commite valores reais: use o .env do ambiente.
    |
    */

    'email' => env('ADMIN_EMAIL'),

    'password' => env('ADMIN_PASSWORD'),

];

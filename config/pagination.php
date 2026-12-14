<?php

/*
|--------------------------------------------------------------------------
| Paginação das listas da API
|--------------------------------------------------------------------------
|
| O app atual manda `page`/`per_page` só no feed; nas demais listas não manda
| nada, então o `default` vale como o limite das mais recentes. Os parâmetros
| `page` e `per_page` são opcionais em todas e `per_page` nunca passa de `max`.
|
*/

return [

    'feed' => [
        'default' => (int) env('PAGINATION_FEED_DEFAULT', 15),
        'min' => 5,
        'max' => (int) env('PAGINATION_FEED_MAX', 20),
    ],

    'comments' => [
        'default' => (int) env('PAGINATION_COMMENTS_DEFAULT', 100),
        'max' => (int) env('PAGINATION_COMMENTS_MAX', 200),
    ],

    'messages' => [
        'default' => (int) env('PAGINATION_MESSAGES_DEFAULT', 100),
        'max' => (int) env('PAGINATION_MESSAGES_MAX', 200),
    ],

    'conversations' => [
        'default' => (int) env('PAGINATION_CONVERSATIONS_DEFAULT', 100),
        'max' => (int) env('PAGINATION_CONVERSATIONS_MAX', 200),
    ],

];

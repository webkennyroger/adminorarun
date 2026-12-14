<?php

/*
|--------------------------------------------------------------------------
| Zona de privacidade das rotas
|--------------------------------------------------------------------------
|
| Para quem não é o dono da atividade (nem admin), a API não entrega os
| primeiros e os últimos `zone_meters` metros do trajeto, para não revelar
| onde a pessoa mora ou guarda o equipamento. O dono sempre vê a rota completa.
|
*/

return [

    'zone_meters' => (int) env('PRIVACY_ZONE_METERS', 200),

];

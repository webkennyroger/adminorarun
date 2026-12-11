<?php

namespace App\Services\ActivityImport;

use Illuminate\Support\Str;

/**
 * Converte o tipo de atividade do Strava (inglês ou português) e do GPX/TCX
 * para o nome de esporte que o app grava (ActivityType.name, em português).
 */
class SportMapper
{
    public const DEFAULT_SPORT = 'Outro';

    /** Chave normalizada (minúsculas, sem acento nem separadores) => nome no app. */
    private const MAP = [
        // Corrida
        'run' => 'Corrida', 'running' => 'Corrida', 'corrida' => 'Corrida', 'virtualrun' => 'Corrida (esteira)',
        'treadmill' => 'Corrida (esteira)', 'trailrun' => 'Trail running', 'trailrunning' => 'Trail running',
        // Ciclismo
        'ride' => 'Ciclismo', 'biking' => 'Ciclismo', 'cycling' => 'Ciclismo', 'bike' => 'Ciclismo',
        'pedalada' => 'Ciclismo', 'ciclismo' => 'Ciclismo', 'gravelride' => 'Ciclismo', 'velomobile' => 'Ciclismo',
        'roadride' => 'Ciclismo de estrada', 'mountainbikeride' => 'Mountain bike', 'mountainbiking' => 'Mountain bike',
        'ebikeride' => 'Bicicleta elétrica', 'emountainbikeride' => 'Bicicleta elétrica',
        'virtualride' => 'Ciclismo (ergométrica)', 'handcycle' => 'Bicicleta de mão',
        // A pé
        'walk' => 'Caminhada', 'walking' => 'Caminhada', 'caminhada' => 'Caminhada',
        'hike' => 'Trilha', 'hiking' => 'Trilha', 'trilha' => 'Trilha', 'snowshoe' => 'Caminhada (raquetes de neve)',
        // Água
        'swim' => 'Natação', 'swimming' => 'Natação', 'natacao' => 'Natação',
        'rowing' => 'Remo', 'remo' => 'Remo', 'virtualrow' => 'Remo indoor',
        'kayaking' => 'Caiaque', 'canoeing' => 'Caiaque', 'caiaque' => 'Caiaque',
        'standuppaddling' => 'Stand up surf', 'surfing' => 'Surf', 'surf' => 'Surf',
        'kitesurf' => 'Kitesurf', 'windsurf' => 'Windsurf', 'sail' => 'Vela',
        // Treinos
        'weighttraining' => 'Musculação', 'musculacao' => 'Musculação', 'treinocompesos' => 'Musculação',
        'crossfit' => 'Crossfit', 'yoga' => 'Yoga', 'pilates' => 'Pilates', 'elliptical' => 'Elíptico',
        'stairstepper' => 'Treino em escadas', 'highintensityintervaltraining' => 'Tabata',
        'rockclimbing' => 'Escalada', 'dance' => 'Dança',
        // Neve e gelo
        'alpineski' => 'Esqui', 'backcountryski' => 'Esqui freeride', 'nordicski' => 'Esqui cross-country',
        'snowboard' => 'Snowboard', 'iceskate' => 'Patinação no gelo',
        // Outros esportes
        'inlineskate' => 'Patinação inline', 'skateboard' => 'Skate', 'soccer' => 'Futebol', 'futebol' => 'Futebol',
        'tennis' => 'Tênis', 'tabletennis' => 'Tênis de mesa', 'badminton' => 'Badminton', 'squash' => 'Squash',
        'padel' => 'Pádel', 'golf' => 'Golfe', 'volleyball' => 'Vôlei', 'wheelchair' => 'Esporte em cadeira de rodas',
        // Códigos numéricos antigos do GPX do Strava
        '1' => 'Ciclismo', '9' => 'Corrida',
    ];

    public static function map(?string $type): string
    {
        $key = preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii((string) $type)));

        return self::MAP[$key] ?? self::DEFAULT_SPORT;
    }
}

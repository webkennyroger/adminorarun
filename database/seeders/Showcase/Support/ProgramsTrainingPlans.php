<?php

namespace Database\Seeders\Showcase\Support;

/**
 * Catálogo dos planos de treino do showcase (módulo `programs`): dados puros e determinísticos, sem sorteio.
 * Cada plano tem `weeks * 7` treinos (dia 1 = dia em que a pessoa começa) no formato que o app lê:
 * `steps` = lista de `{type: warmup|work|rest|cooldown, distance_m?, duration_s?, target_pace_min_km?}`;
 * dia de descanso = `[{type: rest}]`.
 */
final class ProgramsTrainingPlans
{
    /**
     * @return list<array{title: string, description: string, sport_type: string, weeks: int, level: string, workouts: list<array{week: int, day: int, title: string, steps: list<array<string, mixed>>}>}>
     */
    public static function all(): array
    {
        return [
            self::fiveK(),
            self::tenK(),
            self::halfMarathon(),
            self::marathon(),
            self::trailBeginner(),
            self::strength(),
        ];
    }

    // -- 1. 5K do zero em 8 semanas ----------------------------------------------------------------------------------

    private static function fiveK(): array
    {
        $workouts = [];
        // semana => [minutos correndo, minutos andando, repetições dos dias 1 e 3, repetições do dia 5]
        $intervals = [1 => [1, 2, 8, 10], 2 => [2, 2, 6, 8], 3 => [3, 2, 5, 6], 4 => [5, 2, 4, 5], 5 => [8, 2, 3, 3]];

        for ($week = 1; $week <= 8; $week++) {
            $days = [];
            if (isset($intervals[$week])) {
                [$run, $walk, $reps, $longReps] = $intervals[$week];
                $days[1] = self::runWalk($run, $walk, $reps);
                $days[3] = self::runWalk($run, $walk, $reps);
                $days[5] = $week === 5
                    ? self::runWalk(12, 3, 2)
                    : self::runWalk($run, $walk, $longReps);
            } elseif ($week === 6) {
                $days[1] = self::runWalk(10, 2, 2);
                $days[3] = self::continuous(15, 7.3, 'Corrida contínua de 15 minutos, bem leve');
                $days[5] = self::continuous(25, 7.3, 'Corrida contínua de 25 minutos, sem pressa');
            } elseif ($week === 7) {
                $days[1] = self::continuous(20, 7.2, 'Corrida contínua de 20 minutos');
                $days[3] = self::continuous(22, 7.2, 'Corrida contínua de 22 minutos');
                $days[5] = self::continuous(30, 7.2, 'Corrida contínua de 30 minutos (cerca de 4 km)');
            } else {
                $days[1] = self::continuous(25, 7.1, 'Corrida contínua de 25 minutos');
                $days[3] = [
                    'title' => 'Ativação: 15 minutos leves + 4 tiros curtos de 30 segundos',
                    'steps' => [
                        self::warm(300),
                        ['type' => 'work', 'duration_s' => 900, 'target_pace_min_km' => 7.3],
                        ...self::repeat(4, ['type' => 'work', 'duration_s' => 30, 'target_pace_min_km' => 6.2], ['type' => 'rest', 'duration_s' => 60]),
                        self::cool(300),
                    ],
                ];
                $days[5] = [
                    'title' => 'Dia da prova: seus primeiros 5 km',
                    'steps' => [self::warm(300), self::distance(5000, 7.0), self::cool(180)],
                ];
            }

            $days[2] = self::rest();
            $days[4] = self::rest();
            $days[6] = self::rest('Descanso ou caminhada leve de 30 minutos');
            $days[7] = self::rest();

            self::addWeek($workouts, $week, $days);
        }

        return [
            'title' => '5K do zero em 8 semanas',
            'description' => 'Para quem nunca correu ou está voltando do sofá. Três treinos por semana que alternam caminhada e corrida, aumentando o tempo correndo aos poucos, até você completar 5 km sem parar na oitava semana. Comece numa segunda-feira: o dia 1 é o dia em que você começa e os dias seguem a semana. Os ritmos em min/km são só referência; o que manda é conseguir conversar enquanto corre.',
            'sport_type' => 'running',
            'weeks' => 8,
            'level' => 'beginner',
            'workouts' => $workouts,
        ];
    }

    // -- 2. 10K em 10 semanas ---------------------------------------------------------------------------------------

    private static function tenK(): array
    {
        $workouts = [];
        $long = [5, 6, 7, 8, 6, 9, 10, 11, 8, 10];
        $quality = [
            1 => ['fartlek', 6, 1],
            2 => ['tempo', 2.0],
            3 => ['intervals', 5, 400],
            4 => ['tempo', 3.0],
            5 => ['fartlek', 6, 1],
            6 => ['intervals', 6, 600],
            7 => ['tempo', 4.0],
            8 => ['intervals', 5, 800],
            9 => ['tempo', 3.0],
            10 => ['activation'],
        ];

        for ($week = 1; $week <= 10; $week++) {
            $longKm = $long[$week - 1];
            $days = [
                1 => self::easy(max(3, (int) round($longKm * 0.5)), 6.8),
                2 => self::rest(),
                3 => self::qualitySession($quality[$week], 6.8, 5.8, 5.3),
                4 => self::rest(),
                5 => self::regenerative($week === 10 ? 3 : max(3, (int) round($longKm * 0.4)), 7.2),
                6 => $week === 10
                    ? ['title' => 'Dia da prova: 10 km', 'steps' => [self::warm(480), self::distance(10000, 6.2), self::cool(240)]]
                    : self::longRun($longKm, 7.0),
                7 => self::rest(),
            ];

            self::addWeek($workouts, $week, $days);
        }

        return [
            'title' => '10K em 10 semanas',
            'description' => 'Para quem já completa 5 km e quer fechar os primeiros 10 km. Comece numa segunda-feira: o dia 1 é a segunda e o dia 7, o domingo. Quatro treinos por semana: um rodagem, um de qualidade (fartlek, ritmo ou tiros), um regenerativo curto e o longão de fim de semana, com uma semana mais leve a cada quatro. A décima semana termina na prova. Ritmos de referência para quem corre os 10 km em cerca de 1 hora; ajuste pelo seu esforço.',
            'sport_type' => 'running',
            'weeks' => 10,
            'level' => 'intermediate',
            'workouts' => $workouts,
        ];
    }

    // -- 3. Meia maratona em 12 semanas -----------------------------------------------------------------------------

    private static function halfMarathon(): array
    {
        $workouts = [];
        $long = [10, 12, 13, 15, 12, 16, 18, 19, 14, 20, 14, 21.1];
        $quality = [
            1 => ['tempo', 4.0], 2 => ['intervals', 6, 600], 3 => ['tempo', 5.0], 4 => ['intervals', 5, 1000],
            5 => ['fartlek', 8, 1], 6 => ['tempo', 6.0], 7 => ['intervals', 6, 1000], 8 => ['tempo', 7.0],
            9 => ['fartlek', 8, 1], 10 => ['tempo', 8.0], 11 => ['intervals', 4, 800], 12 => ['activation'],
        ];

        for ($week = 1; $week <= 12; $week++) {
            $longKm = $long[$week - 1];
            $days = [
                1 => self::rest(),
                2 => self::qualitySession($quality[$week], 6.2, 5.3, 4.9),
                3 => self::easy($week === 12 ? 5 : max(5, (int) round($longKm * 0.3)), 6.2),
                4 => self::rest(),
                5 => $week === 12 ? self::rest() : self::easy(max(6, (int) round($longKm * 0.45)), 6.1),
                6 => self::regenerative($week === 12 ? 3 : max(4, (int) round($longKm * 0.2)), 6.8),
                7 => $week === 12
                    ? ['title' => 'Dia da prova: meia maratona (21,1 km)', 'steps' => [self::warm(600), self::distance(21097, 5.7)]]
                    : self::longRun($longKm, 6.4),
            ];

            self::addWeek($workouts, $week, $days);
        }

        return [
            'title' => 'Meia maratona em 12 semanas',
            'description' => 'Para quem corre 10 km com tranquilidade e quer encarar os 21,1 km. Comece numa segunda-feira: o dia 1 é a segunda e o dia 7, o domingo. Cinco treinos por semana: qualidade na terça, rodagens, um regenerativo e o longão no domingo, que cresce até 20 km na semana 10. As semanas 4, 9 e 11 aliviam a carga e a semana 12 é a de descanso e prova. Ritmos de referência para uma meia em torno de 2 horas; ajuste pelo seu esforço e pela temperatura do dia.',
            'sport_type' => 'running',
            'weeks' => 12,
            'level' => 'intermediate',
            'workouts' => $workouts,
        ];
    }

    // -- 4. Maratona em 16 semanas ----------------------------------------------------------------------------------

    private static function marathon(): array
    {
        $workouts = [];
        $long = [16, 18, 20, 14, 22, 24, 26, 18, 28, 30, 32, 22, 32, 24, 16, 42.2];
        $quality = [
            1 => ['tempo', 6.0], 2 => ['intervals', 6, 800], 3 => ['tempo', 8.0], 4 => ['fartlek', 8, 1],
            5 => ['intervals', 5, 1000], 6 => ['tempo', 10.0], 7 => ['marathon', 12.0], 8 => ['intervals', 6, 1000],
            9 => ['tempo', 12.0], 10 => ['marathon', 14.0], 11 => ['intervals', 5, 1600], 12 => ['tempo', 8.0],
            13 => ['marathon', 16.0], 14 => ['tempo', 10.0], 15 => ['intervals', 4, 800], 16 => ['activation'],
        ];

        for ($week = 1; $week <= 16; $week++) {
            $longKm = $long[$week - 1];
            $days = [
                1 => self::rest(),
                2 => self::qualitySession($quality[$week], 5.6, 4.75, 4.3),
                3 => self::easy($week === 16 ? 6 : max(8, (int) round($longKm * 0.3)), 5.6),
                4 => $week === 16 ? self::rest() : self::easy(max(10, (int) round($longKm * 0.45)), 5.5),
                5 => self::regenerative($week === 16 ? 4 : max(6, (int) round($longKm * 0.2)), 6.2),
                6 => self::rest(),
                7 => $week === 16
                    ? ['title' => 'Dia da prova: maratona (42,2 km)', 'steps' => [self::warm(600), self::distance(42195, 5.1)]]
                    : self::longRun($longKm, 5.7),
            ];

            self::addWeek($workouts, $week, $days);
        }

        return [
            'title' => 'Maratona em 16 semanas',
            'description' => 'Para quem já corre meias maratonas e quer os 42,2 km. Comece numa segunda-feira: o dia 1 é a segunda e o dia 7, o domingo. Cinco treinos por semana, com o longão crescendo até 32 km (semanas 11 e 13), sessões de ritmo de maratona a partir da semana 7 e redução de carga nas três últimas semanas. Ritmos de referência para uma maratona em torno de 3h35; ajuste pelo seu objetivo e consulte seu médico antes de começar.',
            'sport_type' => 'running',
            'weeks' => 16,
            'level' => 'advanced',
            'workouts' => $workouts,
        ];
    }

    // -- 5. Trail iniciante -----------------------------------------------------------------------------------------

    private static function trailBeginner(): array
    {
        $workouts = [];
        $easy = [30, 35, 40, 40, 35, 45, 50, 40];
        $hills = [4, 5, 6, 6, 5, 7, 8, 6];
        $long = [60, 70, 75, 90, 70, 100, 110, 80];

        for ($week = 1; $week <= 8; $week++) {
            $i = $week - 1;
            $days = [
                1 => self::rest(),
                2 => [
                    'title' => "Corrida leve em terreno irregular: {$easy[$i]} minutos",
                    'steps' => [self::warm(300), ['type' => 'work', 'duration_s' => $easy[$i] * 60, 'target_pace_min_km' => 7.6], self::cool(300)],
                ],
                3 => [
                    'title' => 'Mobilidade e estabilidade de tornozelo e quadril (30 minutos)',
                    'steps' => [['type' => 'warmup', 'duration_s' => 300], ['type' => 'work', 'duration_s' => 1500], ['type' => 'cooldown', 'duration_s' => 300]],
                ],
                4 => [
                    'title' => "Repetições de subida: {$hills[$i]} × 1 minuto na ladeira, descida caminhando",
                    'steps' => [
                        self::warm(600),
                        ...self::repeat($hills[$i], ['type' => 'work', 'duration_s' => 60, 'target_pace_min_km' => 8.2], ['type' => 'rest', 'duration_s' => 120]),
                        self::cool(300),
                    ],
                ],
                5 => self::rest(),
                6 => $week === 8
                    ? [
                        'title' => 'Trilha de conclusão: cerca de 12 km, caminhando nas subidas',
                        'steps' => [self::warm(300), ['type' => 'work', 'distance_m' => 12000, 'target_pace_min_km' => 8.4], self::cool(300)],
                    ]
                    : [
                        'title' => 'Trilha longa de '.self::duration($long[$i]).', caminhando nas subidas',
                        'steps' => [self::warm(300), ['type' => 'work', 'duration_s' => $long[$i] * 60, 'target_pace_min_km' => 8.4], self::cool(300)],
                    ],
                7 => self::rest('Descanso ou caminhada leve'),
            ];

            self::addWeek($workouts, $week, $days);
        }

        return [
            'title' => 'Trail iniciante',
            'description' => 'Primeiro contato com a corrida em trilha, para quem já corre 5 km na rua. Comece numa segunda-feira: o dia 1 é a segunda e o dia 7, o domingo. Em oito semanas você aprende a ler o terreno, subir caminhando sem culpa, descer com segurança e a ficar mais tempo em pé. Os treinos são medidos em tempo, não em ritmo: em trilha, esforço manda. Leve água, um lanche e avise alguém por onde vai passar.',
            'sport_type' => 'trail',
            'weeks' => 8,
            'level' => 'beginner',
            'workouts' => $workouts,
        ];
    }

    // -- 6. Fortalecimento para corredores --------------------------------------------------------------------------

    private static function strength(): array
    {
        $workouts = [];
        $sets = [1 => '2 × 10', 2 => '2 × 12', 3 => '3 × 10', 4 => '3 × 12', 5 => '3 × 15', 6 => '3 × 12 com mais carga'];
        $legs = [1 => 'agachamento livre, afundo alternado e elevação de panturrilha', 2 => 'agachamento livre, afundo alternado e elevação de panturrilha',
            3 => 'agachamento com pausa, afundo caminhando e panturrilha unilateral', 4 => 'agachamento com pausa, afundo caminhando e panturrilha unilateral',
            5 => 'agachamento búlgaro, passada e panturrilha unilateral', 6 => 'agachamento búlgaro, passada e panturrilha unilateral'];
        $core = [1 => 'prancha, ponte de glúteos e elevação de pernas', 2 => 'prancha, ponte de glúteos e elevação de pernas',
            3 => 'prancha lateral, ponte unilateral e bicicleta no ar', 4 => 'prancha lateral, ponte unilateral e bicicleta no ar',
            5 => 'prancha com toque no ombro, ponte unilateral e abdominal infra', 6 => 'prancha com toque no ombro, ponte unilateral e abdominal infra'];
        $stability = [1 => 'equilíbrio em uma perna, agachamento na parede e clamshell', 2 => 'equilíbrio em uma perna, agachamento na parede e clamshell',
            3 => 'equilíbrio em uma perna com olhos fechados, step-up e abdução de quadril com elástico', 4 => 'equilíbrio em uma perna com olhos fechados, step-up e abdução de quadril com elástico',
            5 => 'step-up com joelho alto, levantamento terra unilateral e abdução com elástico', 6 => 'step-up com joelho alto, levantamento terra unilateral e abdução com elástico'];

        for ($week = 1; $week <= 6; $week++) {
            $seriesMinutes = 20 + $week * 2;
            $session = fn (string $title) => [
                'title' => $title,
                'steps' => [
                    ['type' => 'warmup', 'duration_s' => 300],
                    ['type' => 'work', 'duration_s' => $seriesMinutes * 60],
                    ['type' => 'cooldown', 'duration_s' => 300],
                ],
            ];

            $days = [
                1 => $session("Força A, pernas ({$sets[$week]}): {$legs[$week]}"),
                2 => self::rest('Descanso ou corrida leve de 20 minutos'),
                3 => $session("Força B, core e glúteos ({$sets[$week]}): {$core[$week]}"),
                4 => self::rest('Descanso ou corrida leve de 20 minutos'),
                5 => $session("Força C, estabilidade ({$sets[$week]}): {$stability[$week]}"),
                6 => self::rest('Descanso ou alongamento de 15 minutos'),
                7 => self::rest(),
            ];

            self::addWeek($workouts, $week, $days);
        }

        return [
            'title' => 'Fortalecimento para corredores',
            'description' => 'Comece numa segunda-feira: o dia 1 é a segunda e o dia 7, o domingo. Três sessões de força por semana (cerca de 30 a 40 minutos) para proteger joelhos, quadril e tornozelos e ganhar eficiência na passada, sem equipamento além de um elástico e um degrau. Combine com o seu treino de corrida nos dias de descanso, sem substituir o longão. Se sentir dor aguda, pare e procure um profissional.',
            'sport_type' => 'strength',
            'weeks' => 6,
            'level' => 'beginner',
            'workouts' => $workouts,
        ];
    }

    // -- Blocos de treino -------------------------------------------------------------------------------------------

    /** @param  list<array{week: int, day: int, title: string, steps: list<array<string, mixed>>}>  $workouts */
    private static function addWeek(array &$workouts, int $week, array $days): void
    {
        ksort($days);
        foreach ($days as $day => $workout) {
            $workouts[] = ['week' => $week, 'day' => $day, 'title' => $workout['title'], 'steps' => $workout['steps']];
        }
    }

    /** @return array{title: string, steps: list<array<string, mixed>>} */
    private static function rest(string $title = 'Descanso'): array
    {
        return ['title' => $title, 'steps' => [['type' => 'rest']]];
    }

    private static function warm(int $seconds): array
    {
        return ['type' => 'warmup', 'duration_s' => $seconds];
    }

    private static function cool(int $seconds): array
    {
        return ['type' => 'cooldown', 'duration_s' => $seconds];
    }

    private static function distance(int $meters, float $pace): array
    {
        return ['type' => 'work', 'distance_m' => $meters, 'target_pace_min_km' => $pace];
    }

    /** @return list<array<string, mixed>> */
    private static function repeat(int $times, array $work, array $rest): array
    {
        $steps = [];
        for ($i = 0; $i < $times; $i++) {
            $steps[] = $work;
            $steps[] = $rest;
        }

        return $steps;
    }

    /** @return array{title: string, steps: list<array<string, mixed>>} */
    private static function runWalk(int $runMinutes, int $walkMinutes, int $reps): array
    {
        return [
            'title' => "Caminhada e corrida: {$reps} × ({$runMinutes} min correndo + {$walkMinutes} min andando)",
            'steps' => [
                self::warm(300),
                ...self::repeat($reps, ['type' => 'work', 'duration_s' => $runMinutes * 60, 'target_pace_min_km' => 7.5], ['type' => 'rest', 'duration_s' => $walkMinutes * 60]),
                self::cool(300),
            ],
        ];
    }

    /** @return array{title: string, steps: list<array<string, mixed>>} */
    private static function continuous(int $minutes, float $pace, string $title): array
    {
        return ['title' => $title, 'steps' => [self::warm(300), ['type' => 'work', 'duration_s' => $minutes * 60, 'target_pace_min_km' => $pace], self::cool(300)]];
    }

    /** @return array{title: string, steps: list<array<string, mixed>>} */
    private static function easy(int $km, float $pace): array
    {
        return [
            'title' => "Rodagem leve de {$km} km (ritmo de conversa, cerca de ".self::pace($pace).'/km)',
            'steps' => [self::warm(300), self::distance($km * 1000, $pace), self::cool(300)],
        ];
    }

    /** @return array{title: string, steps: list<array<string, mixed>>} */
    private static function regenerative(int $km, float $pace): array
    {
        return [
            'title' => "Regenerativo de {$km} km, bem leve (".self::pace($pace).'/km)',
            'steps' => [self::distance($km * 1000, $pace)],
        ];
    }

    /** @return array{title: string, steps: list<array<string, mixed>>} */
    private static function longRun(int|float $km, float $pace): array
    {
        $label = self::km($km);

        return [
            'title' => "Longão de {$label} km em ritmo confortável (".self::pace($pace).'/km)',
            'steps' => [self::warm(300), self::distance((int) round($km * 1000), $pace), self::cool(300)],
        ];
    }

    /**
     * Sessão de qualidade: `fartlek` (reps, minutos fortes), `tempo` (km), `intervals` (reps, metros), `marathon` (km em
     * ritmo de maratona) ou `activation` (semana de prova).
     *
     * @param  array<int, mixed>  $spec
     * @return array{title: string, steps: list<array<string, mixed>>}
     */
    private static function qualitySession(array $spec, float $easyPace, float $tempoPace, float $intervalPace): array
    {
        $type = $spec[0];

        if ($type === 'activation') {
            return [
                'title' => 'Ativação de prova: 20 minutos leves + 4 tiros de 30 segundos',
                'steps' => [
                    self::warm(300),
                    ['type' => 'work', 'duration_s' => 1200, 'target_pace_min_km' => $easyPace],
                    ...self::repeat(4, ['type' => 'work', 'duration_s' => 30, 'target_pace_min_km' => $intervalPace], ['type' => 'rest', 'duration_s' => 60]),
                    self::cool(300),
                ],
            ];
        }

        if ($type === 'fartlek') {
            [, $reps, $minutes] = $spec;

            return [
                'title' => "Fartlek: {$reps} × {$minutes} min mais forte, {$minutes} min leve",
                'steps' => [
                    self::warm(600),
                    ...self::repeat($reps, ['type' => 'work', 'duration_s' => $minutes * 60, 'target_pace_min_km' => $tempoPace], ['type' => 'rest', 'duration_s' => $minutes * 60 + 60]),
                    self::cool(480),
                ],
            ];
        }

        if ($type === 'intervals') {
            [, $reps, $meters] = $spec;
            $rest = $meters >= 1000 ? 120 : 90;

            return [
                'title' => "Intervalado: {$reps} × {$meters} m a ".self::pace($intervalPace)."/km, {$rest} s de pausa",
                'steps' => [
                    self::warm(600),
                    ...self::repeat($reps, self::distance($meters, $intervalPace), ['type' => 'rest', 'duration_s' => $rest]),
                    self::cool(480),
                ],
            ];
        }

        [, $km] = $spec;
        $label = self::km($km);
        $pace = $type === 'marathon' ? $tempoPace + 0.25 : $tempoPace;

        return [
            'title' => $type === 'marathon'
                ? "Ritmo de maratona: {$label} km a ".self::pace($pace).'/km'
                : "Treino de ritmo: {$label} km a ".self::pace($pace).'/km',
            'steps' => [self::warm(600), self::distance((int) round($km * 1000), $pace), self::cool(480)],
        ];
    }

    // -- Formatação -------------------------------------------------------------------------------------------------

    /** 6.5 => "6:30" */
    private static function pace(float $minutesPerKm): string
    {
        $seconds = (int) round($minutesPerKm * 60);

        return intdiv($seconds, 60).':'.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT);
    }

    /** 21.1 => "21,1"; 12.0 => "12" */
    private static function km(int|float $km): string
    {
        return rtrim(rtrim(number_format((float) $km, 1, ',', ''), '0'), ',');
    }

    /** 90 => "1h30"; 60 => "1h"; 45 => "45 minutos" */
    private static function duration(int $minutes): string
    {
        if ($minutes < 60) {
            return "{$minutes} minutos";
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $rest === 0 ? "{$hours}h" : "{$hours}h".str_pad((string) $rest, 2, '0', STR_PAD_LEFT);
    }
}

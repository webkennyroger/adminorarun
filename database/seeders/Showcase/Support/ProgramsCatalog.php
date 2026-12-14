<?php

namespace Database\Seeders\Showcase\Support;

use Carbon\CarbonImmutable;

/**
 * Catálogo fixo do módulo `programs`: desafios, categorias, metas do painel e agenda (provas e treinos). Tudo fictício:
 * nomes de provas, organizadores e locais de largada são inventados. Datas são relativas a `$now` (o "hoje" do
 * contexto), então os desafios sempre têm ativos, encerrados e um futuro.
 */
final class ProgramsCatalog
{
    private const MONTHS = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

    /** Categorias que o app usa (as mesmas do CategorySeeder antigo); só as que faltarem são criadas. */
    public const CATEGORIES = [
        'corrida' => ['name' => 'Corrida', 'color' => 'red'],
        'caminhada' => ['name' => 'Caminhada', 'color' => 'green'],
        'ciclismo' => ['name' => 'Ciclismo', 'color' => 'blue'],
        'misto' => ['name' => 'Misto', 'color' => 'zinc'],
    ];

    public static function monthName(CarbonImmutable $date): string
    {
        return self::MONTHS[$date->month - 1];
    }

    /**
     * @return list<array{key: string, title: string, description: string, category: string, goal_km: float, start: CarbonImmutable, end: CarbonImmutable, featured: bool, image: string, appeal: float, state: string}>
     */
    public static function challenges(CarbonImmutable $now): array
    {
        $today = $now->startOfDay();
        $month = ucfirst(self::monthName($today));
        $previous = $today->subMonthNoOverflow();
        $next = $today->addMonthNoOverflow();

        return [
            [
                'key' => 'mes-atual',
                'title' => "Desafio 100 km em {$month}",
                'description' => "Feche o mês em movimento: acumule 100 km correndo ou caminhando, em qualquer ritmo e em qualquer dia. O que conta é a constância, não a velocidade.\n\nRegras: valem todas as corridas e caminhadas registradas no Ora Run entre o primeiro e o último dia do mês. O progresso é a soma dos quilômetros. Quem completar os 100 km conquista o desafio.\n\nPremiação: medalha digital \"{$month} 100K\" no perfil e destaque no ranking do mês para os 10 primeiros.",
                'category' => 'corrida',
                'goal_km' => 100,
                'start' => $today->startOfMonth(),
                'end' => $today->endOfMonth()->startOfDay(),
                'featured' => true,
                'image' => 'scenery_sunrise',
                'appeal' => 1.0,
                'state' => 'active',
            ],
            [
                'key' => 'semana-5k',
                'title' => 'Semana dos 5K',
                'description' => "Cinco saídas de 5 km em sete dias. Um desafio curto para testar a constância e acelerar a rotina de quem já corre e de quem quer provar que consegue.\n\nRegras: a meta é somar 25 km em sete dias, de preferência em cinco treinos de 5 km. Pode ser na rua ou no parque, no horário que couber na sua rotina.\n\nPremiação: medalha digital \"Semana dos 5K\" para quem fechar os 25 km.",
                'category' => 'corrida',
                'goal_km' => 25,
                'start' => $today->subDays(3),
                'end' => $today->addDays(3),
                'featured' => false,
                'image' => 'run_race',
                'appeal' => 0.8,
                'state' => 'active',
            ],
            [
                'key' => '21-dias',
                'title' => '21 dias de movimento',
                'description' => "Dizem que 21 dias formam um hábito. Topa testar? A ideia é se mexer todos os dias por três semanas: caminhar, correr ou pedalar, no seu ritmo.\n\nRegras: a meta é acumular 42 km nos 21 dias, o equivalente a cerca de 2 km por dia. Dias de descanso contam como recuperação, então não precisa sofrer se faltar um.\n\nPremiação: medalha digital \"Hábito de 21 dias\" e um selo no perfil para quem completar.",
                'category' => 'misto',
                'goal_km' => 42,
                'start' => $today->subDays(9),
                'end' => $today->addDays(11),
                'featured' => false,
                'image' => 'cover_outdoor',
                'appeal' => 0.75,
                'state' => 'active',
            ],
            [
                'key' => 'elevacao',
                'title' => 'Desafio da Elevação: suba a serra',
                'description' => "Para quem gosta de ladeira, trilha e subida que não acaba. Em 30 dias, some 90 km escolhendo percursos com morro, de preferência com pelo menos 2.500 m de ganho de elevação acumulado.\n\nRegras: o progresso é medido em quilômetros; o ganho de elevação aparece no resumo de cada atividade e serve de guia para quem quer o desafio completo. Vale trilha e rua com subida.\n\nPremiação: medalha digital \"Rei da Serra\" e destaque no ranking para os 5 primeiros.",
                'category' => 'corrida',
                'goal_km' => 90,
                'start' => $today->subDays(20),
                'end' => $today->addDays(10),
                'featured' => false,
                'image' => 'cover_outdoor',
                'appeal' => 0.6,
                'state' => 'active',
            ],
            [
                'key' => 'ritmo',
                'title' => 'Ritmo Constante: 60 km abaixo de 6:00/km',
                'description' => "Desafio para treinar regularidade de ritmo. Em 30 dias, complete 60 km em treinos de 5 km ou mais, com ritmo médio abaixo de 6:00 por quilômetro.\n\nRegras: o progresso é a soma dos quilômetros do período. Para quem está começando, o ritmo de referência é de 6:30 por quilômetro. Treinos de ritmo variado também valem, mas o ideal é manter o ritmo estável do início ao fim.\n\nPremiação: medalha digital \"Ritmo de Metrônomo\" para quem fechar os 60 km.",
                'category' => 'corrida',
                'goal_km' => 60,
                'start' => $today->subDays(13),
                'end' => $today->addDays(17),
                'featured' => false,
                'image' => 'run_race',
                'appeal' => 0.85,
                'state' => 'active',
            ],
            [
                'key' => 'pedal-fim-de-ano',
                'title' => 'Pedal de Fim de Ano: 250 km',
                'description' => "Para as magrelas: 250 km de pedal até a virada do ano. Dá para fazer em saídas curtas durante a semana ou juntar com os pedais longos de domingo.\n\nRegras: valem pedais de estrada, de ciclovia e de mountain bike registrados no Ora Run. O progresso é a soma dos quilômetros pedalados.\n\nPremiação: medalha digital \"Pedal de Fim de Ano\" para quem completar os 250 km.",
                'category' => 'ciclismo',
                'goal_km' => 250,
                'start' => $today->subDays(10),
                'end' => $today->addDays(17),
                'featured' => false,
                'image' => 'cycling',
                'appeal' => 0.9,
                'state' => 'active',
            ],
            [
                'key' => 'mes-anterior',
                'title' => 'Desafio 120 km em '.ucfirst(self::monthName($previous)),
                'description' => "Desafio do mês passado, encerrado: 120 km correndo ou caminhando entre o primeiro e o último dia do mês.\n\nRegras: valiam corridas e caminhadas registradas no Ora Run no período. O progresso era a soma dos quilômetros.\n\nPremiação: medalha digital \"".ucfirst(self::monthName($previous)).' 120K" para quem completou, já disponível no perfil dos participantes.',
                'category' => 'corrida',
                'goal_km' => 120,
                'start' => $previous->startOfMonth(),
                'end' => $previous->endOfMonth()->startOfDay(),
                'featured' => false,
                'image' => 'medal_finish',
                'appeal' => 0.85,
                'state' => 'ended',
            ],
            [
                'key' => 'caminhada-saudavel',
                'title' => 'Caminhada Saudável: 60 km em 30 dias',
                'description' => "Desafio encerrado para quem prefere o passo firme: 60 km de caminhada em 30 dias, sem pressa e com companhia.\n\nRegras: valiam caminhadas registradas no Ora Run durante o período. O progresso era a soma dos quilômetros.\n\nPremiação: medalha digital \"Passo Firme\" para quem completou os 60 km.",
                'category' => 'caminhada',
                'goal_km' => 60,
                'start' => $today->subDays(74),
                'end' => $today->subDays(44),
                'featured' => false,
                'image' => 'walking',
                'appeal' => 0.9,
                'state' => 'ended',
            ],
            [
                'key' => 'mes-seguinte',
                'title' => 'Desafio 150 km em '.ucfirst(self::monthName($next)),
                'description' => "Começa no primeiro dia do próximo mês: 150 km correndo ou caminhando, para quem quer começar o período com o pé direito. Dá pouco mais de 5 km por dia.\n\nRegras: valem corridas e caminhadas registradas no Ora Run entre o primeiro e o último dia do mês. O progresso é a soma dos quilômetros.\n\nPremiação: medalha digital \"".ucfirst(self::monthName($next)).' 150K" e um lugar no ranking do mês.',
                'category' => 'corrida',
                'goal_km' => 150,
                'start' => $next->startOfMonth(),
                'end' => $next->endOfMonth()->startOfDay(),
                'featured' => false,
                'image' => 'scenery_sunrise',
                'appeal' => 0.35,
                'state' => 'future',
            ],
        ];
    }

    /**
     * Metas do painel (Goal): metas de negócio do app, não confundir com as metas pessoais dos corredores.
     *
     * @return list<array{title: string, metric: string, period: string, target_value: float, start: CarbonImmutable, end: CarbonImmutable}>
     */
    public static function adminGoals(CarbonImmutable $now): array
    {
        $today = $now->startOfDay();
        $month = ucfirst(self::monthName($today));
        $previous = $today->subMonthNoOverflow();

        return [
            ['title' => "Novos usuários em {$month}", 'metric' => 'users', 'period' => 'monthly', 'target_value' => 60, 'start' => $today->startOfMonth(), 'end' => $today->endOfMonth()->startOfDay()],
            ['title' => "Assinaturas vendidas em {$month}", 'metric' => 'sales', 'period' => 'monthly', 'target_value' => 25, 'start' => $today->startOfMonth(), 'end' => $today->endOfMonth()->startOfDay()],
            ['title' => "Receita de assinaturas em {$month}", 'metric' => 'revenue', 'period' => 'monthly', 'target_value' => 1800, 'start' => $today->startOfMonth(), 'end' => $today->endOfMonth()->startOfDay()],
            ['title' => 'Custo de servidor e armazenamento do trimestre', 'metric' => 'expenses', 'period' => 'quarterly', 'target_value' => 2400, 'start' => $today->startOfQuarter(), 'end' => $today->endOfQuarter()->startOfDay()],
            ['title' => 'Novos usuários no trimestre', 'metric' => 'users', 'period' => 'quarterly', 'target_value' => 150, 'start' => $today->startOfQuarter(), 'end' => $today->endOfQuarter()->startOfDay()],
            ['title' => 'Receita de assinaturas no ano', 'metric' => 'revenue', 'period' => 'annual', 'target_value' => 24000, 'start' => $today->startOfYear(), 'end' => $today->endOfYear()->startOfDay()],
            ['title' => 'Novos usuários em '.ucfirst(self::monthName($previous)), 'metric' => 'users', 'period' => 'monthly', 'target_value' => 50, 'start' => $previous->startOfMonth(), 'end' => $previous->endOfMonth()->startOfDay()],
        ];
    }

    /**
     * Agenda do dono (calendário do painel): provas parceiras fictícias, treinos coletivos e marcos dos desafios.
     * `at` é em dias a partir de hoje (negativo = passado); `weekday` (0 = domingo, 6 = sábado), se houver, leva o evento
     * para o dia da semana igual ou anterior mais próximo.
     *
     * @param  list<array{title: string, state: string, start: CarbonImmutable, end: CarbonImmutable}>  $challenges  desafios criados (título, estado, início e fim)
     * @return list<array{title: string, description: string, at: int, time: string, color: string, photo: ?string, weekday?: int}>
     */
    public static function ownerSchedule(CarbonImmutable $now, array $challenges): array
    {
        $today = $now->startOfDay();
        $days = fn (CarbonImmutable $date): int => (int) $today->diffInDays($date->startOfDay(), false);
        $events = [
            ['title' => 'Corrida Pé na Estrada 10K, Campinas', 'weekday' => 0, 'description' => 'Prova parceira. Largada no Parque Linear, com percurso plano e retirada de kit na véspera. Vários membros da comunidade confirmaram presença.', 'at' => -45, 'time' => '06:30', 'color' => 'Success', 'photo' => 'run_race'],
            ['title' => 'Meia Maratona Serra Verde, Curitiba', 'weekday' => 0, 'description' => 'Prova parceira, 21,1 km. Percurso com subidas leves entre o km 8 e o 14. Pelotão de ritmo para 1h45 e 2h.', 'at' => -30, 'time' => '06:00', 'color' => 'Success', 'photo' => 'run_race'],
            ['title' => 'Circuito Luz da Cidade 5K noturno, São Paulo', 'weekday' => 6, 'description' => 'Corrida noturna de 5 km com largada às 19h30. Leve lanterna ou colete refletivo.', 'at' => -21, 'time' => '19:30', 'color' => 'Primary', 'photo' => null],
            ['title' => 'Treino coletivo de domingo, Parque do Ibirapuera', 'weekday' => 0, 'description' => 'Rodagem leve de 8 km com a comunidade. Saída do portão 3, às 7h. Quem quiser pode seguir para o café depois.', 'at' => -7, 'time' => '07:00', 'color' => 'Primary', 'photo' => 'run_group'],
            ['title' => 'Live com a comunidade: planejando '.($today->year + 1), 'description' => 'Conversa ao vivo sobre metas, calendário de provas e novidades do app. Perguntas pelo chat durante a transmissão.', 'at' => 2, 'time' => '20:00', 'color' => 'Warning', 'photo' => null],
            ['title' => 'Circuito Noturno Orla Iluminada 10K, Fortaleza', 'weekday' => 6, 'description' => 'Prova parceira à beira-mar, largada às 19h. Calor e vento de frente na volta: vale começar mais conservador.', 'at' => 9, 'time' => '19:00', 'color' => 'Primary', 'photo' => 'run_race'],
            ['title' => 'Meia Maratona Brisa do Mar, Salvador', 'weekday' => 0, 'description' => 'Prova parceira, 21,1 km pela orla. As inscrições com lote promocional encerram em breve.', 'at' => 17, 'time' => '05:30', 'color' => 'Warning', 'photo' => 'run_race'],
            ['title' => 'Corrida do Caminho Verde 15K, Belo Horizonte', 'weekday' => 0, 'description' => 'Percurso misto de asfalto e terra batida no entorno da Pampulha. Boa prova de preparação para meias maratonas.', 'at' => 30, 'time' => '07:00', 'color' => 'Primary', 'photo' => 'run_race'],
            ['title' => 'Maratona Ventos do Sul, Porto Alegre', 'weekday' => 0, 'description' => 'Prova parceira, 42,2 km. Largada às 5h30 para fugir do calor. Kits retirados na quinta e sexta, em horário comercial.', 'at' => 52, 'time' => '05:30', 'color' => 'Primary', 'photo' => 'run_race'],
            ['title' => 'Ultra Trail Serra Azul (42K e 50K), Florianópolis', 'weekday' => 0, 'description' => 'Prova de trilha com 42 km (2.000 m de ganho) e 50 km (2.400 m de ganho). Mochila de hidratação e kit obrigatório de segurança.', 'at' => 75, 'time' => '05:00', 'color' => 'Danger', 'photo' => 'run_trail'],
            ['title' => 'Corrida de Verão da Orla 10K, Vitória', 'weekday' => 0, 'description' => 'Corrida de 10 km na orla de Camburi, com largada no início da manhã e festa de encerramento na areia.', 'at' => 100, 'time' => '06:30', 'color' => 'Primary', 'photo' => 'run_race'],
        ];

        foreach ($challenges as $challenge) {
            if ($challenge['state'] === 'future') {
                $events[] = ['title' => "Início do desafio: {$challenge['title']}", 'description' => 'Abertura oficial do desafio. Lembrete para destacá-lo na tela inicial do app e avisar a comunidade.', 'at' => $days($challenge['start']), 'time' => '06:00', 'color' => 'Primary', 'photo' => null];
            } elseif ($challenge['state'] === 'active') {
                $events[] = ['title' => "Encerramento do desafio: {$challenge['title']}", 'description' => 'Último dia do desafio. Conferir o ranking e preparar o envio das medalhas digitais.', 'at' => $days($challenge['end']), 'time' => '23:00', 'color' => 'Warning', 'photo' => null];
            } else {
                $events[] = ['title' => "Fechamento do ranking: {$challenge['title']}", 'description' => 'Ranking conferido e medalhas digitais enviadas para quem completou o desafio.', 'at' => $days($challenge['end']) + 1, 'time' => '10:00', 'color' => 'Success', 'photo' => null];
            }
        }

        return $events;
    }

    /**
     * Agenda pessoal de personas (provas em que estão inscritas ou que já correram), por slug.
     * `at` em dias a partir de hoje (negativo = passado); sem `weekday`, vale domingo.
     *
     * @return list<array{slug: string, title: string, description: string, at: int, time: string, color: string, weekday?: int}>
     */
    public static function personaSchedule(): array
    {
        return [
            ['slug' => 'mariana.alves', 'title' => 'Corrida Luz da Cidade 10K, São Paulo', 'description' => 'Meta: 10 km abaixo de 55 minutos. Retirada do kit na sexta, depois do trabalho.', 'at' => 38, 'time' => '06:30', 'color' => 'Primary'],
            ['slug' => 'rafael.moreira', 'title' => 'Meia Maratona Vale das Araucárias, Curitiba', 'description' => 'Alvo: abaixo de 1h40. Bloco específico começa em fevereiro, com tiros de 1.000 m às quartas.', 'at' => 150, 'time' => '06:00', 'color' => 'Primary'],
            ['slug' => 'camila.duarte', 'title' => 'Corrida Amigos do Parque 5K, Belo Horizonte', 'description' => 'Primeiro 5 km de prova concluído, em 34 min 20 s. Terminei sem andar!', 'at' => -12, 'time' => '07:30', 'color' => 'Success'],
            ['slug' => 'lucas.pimentel', 'title' => 'Desafio das Pedras 50K, Rio de Janeiro', 'description' => 'Primeira ultra. Reconhecimento do percurso nos dois fins de semana antes da prova.', 'at' => 45, 'time' => '05:00', 'color' => 'Danger'],
            ['slug' => 'juliana.menezes', 'title' => 'Meia Maratona Brisa do Mar, Salvador', 'description' => 'Minha primeira meia maratona. Longão de 18 km já feito, falta só a cabeça.', 'at' => 17, 'time' => '05:30', 'color' => 'Primary'],
            ['slug' => 'felipe.araujo', 'title' => 'Maratona Planalto Central, Brasília', 'description' => 'Alvo: abaixo de 3 horas. Ritmo de prova em 4:15 por quilômetro; atenção ao clima seco.', 'at' => 95, 'time' => '05:30', 'color' => 'Primary'],
            ['slug' => 'larissa.fontes', 'title' => 'Ultra Trail Serra Azul 42K, Florianópolis', 'description' => 'Ultra de 42 km com 2.000 m de ganho. Treino de subidas às terças e trilha longa aos domingos.', 'at' => 75, 'time' => '05:00', 'color' => 'Danger'],
            ['slug' => 'thiago.cavalcanti', 'title' => 'Pedal dos 150 km, litoral de Pernambuco', 'description' => 'Saída às 5h com o grupo, paradas de 15 minutos a cada 50 km. Levar gel e duas garrafas.', 'at' => 28, 'time' => '05:00', 'color' => 'Primary'],
            ['slug' => 'gustavo.ferraz', 'title' => 'Pedal Beira-Mar 100K, Fortaleza', 'description' => 'Repetir os 100 km sem cãibra. Hidratação com sal e carboidrato na segunda metade.', 'at' => 21, 'time' => '05:00', 'color' => 'Primary'],
            ['slug' => 'aline.carvalho', 'title' => 'Meia Maratona Vale das Araucárias, Curitiba', 'description' => 'Meta de 1h45. Treino de força duas vezes por semana até a prova.', 'at' => 150, 'time' => '06:00', 'color' => 'Primary'],
            ['slug' => 'andre.vasconcelos', 'title' => 'Corrida Verde 10K, Goiânia', 'description' => 'Fechar o primeiro 10 km. Já passei dos 8 km nos treinos, agora é completar.', 'at' => 34, 'time' => '06:30', 'color' => 'Primary'],
            ['slug' => 'vinicius.rezende', 'title' => 'Corrida da Pampulha 10K, Belo Horizonte', 'description' => 'Tentar baixar dos 48 minutos. Largada logo cedo, bom para o ritmo.', 'at' => 26, 'time' => '06:30', 'color' => 'Primary'],
            ['slug' => 'tatiane.mendes', 'title' => 'Circuito Pôr do Sol 10K, Recife', 'weekday' => 6, 'description' => 'Corrida de fim de tarde, largada às 17h. Meta de 58 minutos.', 'at' => 19, 'time' => '17:00', 'color' => 'Primary'],
            ['slug' => 'priscila.andrade', 'title' => 'Corrida Ilha da Magia 10K, Florianópolis', 'description' => 'Tempo: 39 min 41 s. Faltou pouco para os 38 minutos, mas foi minha melhor marca do ano.', 'at' => -8, 'time' => '06:30', 'color' => 'Success'],
            ['slug' => 'matheus.kowalski', 'title' => 'Reconhecimento da travessia Marumbi, Paraná', 'weekday' => 6, 'description' => 'Treino de reconhecimento do primeiro trecho, com mochila de 4 kg. Sair cedo por causa do tempo fechado à tarde.', 'at' => 12, 'time' => '06:00', 'color' => 'Warning'],
            ['slug' => 'otavio.linhares', 'title' => 'Maratona Costa Capixaba, Vitória', 'description' => 'Meta: abaixo de 3h30. Último longão de 32 km duas semanas antes da prova.', 'at' => 88, 'time' => '05:30', 'color' => 'Primary'],
            ['slug' => 'eduardo.prado', 'title' => 'Passeio ciclístico da orla do Guaíba, Porto Alegre', 'description' => 'Passeio de 45 km em grupo, sem competição. Saída pontual às 7h.', 'at' => 9, 'time' => '07:00', 'color' => 'Primary'],
            ['slug' => 'henrique.barros', 'title' => 'Caminhada na orla, Santos', 'description' => 'Caminhada solidária de 5 km, aberta a todas as idades. Concluí com o grupo da 6h.', 'at' => -5, 'time' => '06:00', 'color' => 'Success'],
            ['slug' => 'leticia.barreto', 'title' => 'Pedal do Eixão 100K, Brasília', 'description' => 'Cem quilômetros aos domingos no Eixão fechado para carros. Duas voltas completas e um pouco mais.', 'at' => 16, 'time' => '06:00', 'color' => 'Primary'],
        ];
    }
}

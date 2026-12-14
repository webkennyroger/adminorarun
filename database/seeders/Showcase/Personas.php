<?php

namespace Database\Seeders\Showcase;

use InvalidArgumentException;

/**
 * Elenco fictício do showcase: 36 pessoas brasileiras (nomes inventados; qualquer semelhança com pessoas reais é
 * coincidência). Dados puros, lidos por todos os módulos. O `slug` (`nome.sobrenome`, ASCII) é estável: vira o
 * e-mail `<slug>@demo.example.com` e a chave entre módulos.
 *
 * Campos de cada persona:
 *  - slug, name (nome completo, vai em users.name), nickname (profiles.nickname, alpha_dash, único)
 *  - gender (`male`|`female`, escolhe o avatar), age, birth_date (calculado em `all()` a partir do ano atual)
 *  - city, state, lat, lng (ponto de treino típico da cidade), ddd
 *  - level (`iniciante`|`intermediário`|`avançado`|`elite-amador`), sport (`corrida de rua`|`trail`|`ciclismo`|`caminhada`)
 *  - goal, bio, pace (min/km típico; em ciclismo é o equivalente, 2.4 = 25 km/h), weekly_km, hour (horário preferido), period
 *  - height (cm), weight (kg), plan (`free`|`monthly`|`annual`), role (`user`|`manager`|`admin`), status (`active`|`banned`|`suspended`)
 *  - privacy (privacidade padrão das atividades/posts: `public`|`followers`|`private`), joined_days_ago (há quantos dias criou a conta)
 *  - traits: `influencer` (muitos seguidores), `moderator`, `banned`, `suspended`, `new_account` (sem atividades), `private`
 */
final class Personas
{
    /** @var array<string, array{lat: float, lng: float, state: string, ddd: string}> */
    private const CITIES = [
        'São Paulo' => ['lat' => -23.5874, 'lng' => -46.6576, 'state' => 'SP', 'ddd' => '11'],
        'Campinas' => ['lat' => -22.8830, 'lng' => -47.0500, 'state' => 'SP', 'ddd' => '19'],
        'Santos' => ['lat' => -23.9690, 'lng' => -46.3300, 'state' => 'SP', 'ddd' => '13'],
        'Rio de Janeiro' => ['lat' => -22.9722, 'lng' => -43.2108, 'state' => 'RJ', 'ddd' => '21'],
        'Curitiba' => ['lat' => -25.4237, 'lng' => -49.3063, 'state' => 'PR', 'ddd' => '41'],
        'Belo Horizonte' => ['lat' => -19.8517, 'lng' => -43.9733, 'state' => 'MG', 'ddd' => '31'],
        'Porto Alegre' => ['lat' => -30.0494, 'lng' => -51.2370, 'state' => 'RS', 'ddd' => '51'],
        'Recife' => ['lat' => -8.0386, 'lng' => -34.9066, 'state' => 'PE', 'ddd' => '81'],
        'Salvador' => ['lat' => -13.0105, 'lng' => -38.5329, 'state' => 'BA', 'ddd' => '71'],
        'Brasília' => ['lat' => -15.8003, 'lng' => -47.9019, 'state' => 'DF', 'ddd' => '61'],
        'Florianópolis' => ['lat' => -27.5877, 'lng' => -48.5400, 'state' => 'SC', 'ddd' => '48'],
        'Fortaleza' => ['lat' => -3.7267, 'lng' => -38.4936, 'state' => 'CE', 'ddd' => '85'],
        'Goiânia' => ['lat' => -16.7000, 'lng' => -49.2670, 'state' => 'GO', 'ddd' => '62'],
        'Vitória' => ['lat' => -20.2970, 'lng' => -40.2940, 'state' => 'ES', 'ddd' => '27'],
        'Manaus' => ['lat' => -3.0833, 'lng' => -60.0933, 'state' => 'AM', 'ddd' => '92'],
    ];

    /** @var list<array<string, mixed>>|null */
    private static ?array $all = null;

    /**
     * As 36 personas, em ordem fixa.
     *
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        return self::$all ??= array_map(self::build(...), self::rows());
    }

    /**
     * As personas indexadas pelo slug.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function bySlug(): array
    {
        $indexed = [];
        foreach (self::all() as $persona) {
            $indexed[$persona['slug']] = $persona;
        }

        return $indexed;
    }

    /** @return array<string, mixed> */
    public static function find(string $slug): array
    {
        return self::bySlug()[$slug] ?? throw new InvalidArgumentException("Persona desconhecida: {$slug}.");
    }

    /**
     * Slugs das personas com a característica (ex.: `influencer`, `moderator`, `new_account`).
     *
     * @return list<string>
     */
    public static function withTrait(string $trait): array
    {
        return array_values(array_map(
            fn (array $persona) => $persona['slug'],
            array_filter(self::all(), fn (array $persona) => in_array($trait, $persona['traits'], true)),
        ));
    }

    /** @return array<string, array{lat: float, lng: float, state: string, ddd: string}> */
    public static function cities(): array
    {
        return self::CITIES;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function build(array $row): array
    {
        $city = self::CITIES[$row['city']] ?? throw new InvalidArgumentException("Cidade sem coordenadas: {$row['city']}.");

        return [
            ...$row,
            'state' => $city['state'],
            'lat' => $city['lat'],
            'lng' => $city['lng'],
            'ddd' => $city['ddd'],
            // Dia derivado da idade: estável e sem relação com aniversários reais.
            'birth_date' => (now()->year - $row['age']).'-'.str_pad((string) (($row['age'] * 5) % 12 + 1), 2, '0', STR_PAD_LEFT).'-'.str_pad((string) (($row['age'] * 7) % 27 + 1), 2, '0', STR_PAD_LEFT),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function rows(): array
    {
        return [
            ['slug' => 'mariana.alves', 'name' => 'Mariana Alves', 'nickname' => 'mari_corre', 'gender' => 'female', 'age' => 29, 'city' => 'São Paulo',
                'level' => 'intermediário', 'sport' => 'corrida de rua', 'goal' => '10 km abaixo de 55 minutos',
                'bio' => 'Corro desde 2022, depois que o médico mandou eu me mexer. Hoje não passo uma semana sem. Meta do ano: 10k abaixo de 55 min 🏃‍♀️',
                'pace' => 5.5, 'weekly_km' => 32, 'hour' => 6, 'period' => 'manhã', 'height' => 166, 'weight' => 61.5,
                'plan' => 'monthly', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 150, 'traits' => []],
            ['slug' => 'rafael.moreira', 'name' => 'Rafael Moreira', 'nickname' => 'rafa_pace', 'gender' => 'male', 'age' => 34, 'city' => 'Curitiba',
                'level' => 'avançado', 'sport' => 'corrida de rua', 'goal' => 'Meia maratona abaixo de 1h40',
                'bio' => 'Engenheiro de dia, corredor de madrugada. Meia maratona em Curitiba em maio. Planilha é vida.',
                'pace' => 4.6, 'weekly_km' => 58, 'hour' => 5, 'period' => 'madrugada', 'height' => 178, 'weight' => 71.0,
                'plan' => 'annual', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 172, 'traits' => []],
            ['slug' => 'camila.duarte', 'name' => 'Camila Duarte', 'nickname' => 'camis_runs', 'gender' => 'female', 'age' => 26, 'city' => 'Belo Horizonte',
                'level' => 'iniciante', 'sport' => 'corrida de rua', 'goal' => 'Correr 5 km sem parar',
                'bio' => 'Comecei há 4 meses e já gosto mais de correr do que de dormir até tarde (quase). Primeiro 5k concluído! 🎉',
                'pace' => 6.9, 'weekly_km' => 14, 'hour' => 18, 'period' => 'noite', 'height' => 162, 'weight' => 64.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 118, 'traits' => []],
            ['slug' => 'lucas.pimentel', 'name' => 'Lucas Pimentel', 'nickname' => 'lucas_trilha', 'gender' => 'male', 'age' => 31, 'city' => 'Rio de Janeiro',
                'level' => 'avançado', 'sport' => 'trail', 'goal' => 'Primeira ultra de 50 km',
                'bio' => 'Carioca de montanha: Pedra Bonita, Corcovado e o que tiver subida. Trail é terapia ⛰️',
                'pace' => 5.9, 'weekly_km' => 48, 'hour' => 6, 'period' => 'manhã', 'height' => 181, 'weight' => 74.5,
                'plan' => 'monthly', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 160, 'traits' => []],
            ['slug' => 'beatriz.nogueira', 'name' => 'Beatriz Nogueira', 'nickname' => 'bea_noguei', 'gender' => 'female', 'age' => 38, 'city' => 'Porto Alegre',
                'level' => 'intermediário', 'sport' => 'corrida de rua', 'goal' => 'Manter a constância de 3 treinos por semana',
                'bio' => 'Professora, mãe de dois, corredora de fim de tarde. Perfil só para quem eu conheço.',
                'pace' => 5.8, 'weekly_km' => 27, 'hour' => 18, 'period' => 'noite', 'height' => 168, 'weight' => 66.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'followers', 'joined_days_ago' => 140, 'traits' => ['private']],
            ['slug' => 'thiago.cavalcanti', 'name' => 'Thiago Cavalcanti', 'nickname' => 'thiago_pedala', 'gender' => 'male', 'age' => 41, 'city' => 'Recife',
                'level' => 'intermediário', 'sport' => 'ciclismo', 'goal' => 'Pedalar 150 km num único dia',
                'bio' => 'Pedalo no litoral de Pernambuco quase todo domingo. Bike, café e pão de queijo? Convite aberto 🚴',
                'pace' => 2.5, 'weekly_km' => 120, 'hour' => 5, 'period' => 'madrugada', 'height' => 175, 'weight' => 79.0,
                'plan' => 'monthly', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 135, 'traits' => []],
            ['slug' => 'juliana.menezes', 'name' => 'Juliana Menezes', 'nickname' => 'ju_menezes', 'gender' => 'female', 'age' => 33, 'city' => 'Salvador',
                'level' => 'intermediário', 'sport' => 'corrida de rua', 'goal' => 'Primeira meia maratona',
                'bio' => 'Correndo na orla de Salvador antes do sol sair. Meia maratona no radar.',
                'pace' => 5.6, 'weekly_km' => 35, 'hour' => 5, 'period' => 'madrugada', 'height' => 169, 'weight' => 63.0,
                'plan' => 'monthly', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 128, 'traits' => []],
            ['slug' => 'felipe.araujo', 'name' => 'Felipe Araújo', 'nickname' => 'felipe_sub3', 'gender' => 'male', 'age' => 27, 'city' => 'Brasília',
                'level' => 'elite-amador', 'sport' => 'corrida de rua', 'goal' => 'Maratona abaixo de 3 horas',
                'bio' => 'Atrás do sub-3h na maratona. Treino 6x por semana e como bem demais. O clima seco de Brasília é meu desafio.',
                'pace' => 3.9, 'weekly_km' => 92, 'hour' => 6, 'period' => 'manhã', 'height' => 183, 'weight' => 68.0,
                'plan' => 'annual', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 168, 'traits' => []],
            ['slug' => 'larissa.fontes', 'name' => 'Larissa Fontes', 'nickname' => 'lari_trail', 'gender' => 'female', 'age' => 24, 'city' => 'Florianópolis',
                'level' => 'avançado', 'sport' => 'trail', 'goal' => 'Completar uma ultra de 42 km',
                'bio' => 'Floripa tem trilha pra todo gosto. Corro, subo morro e volto pra praia. Ultra no radar 🌊',
                'pace' => 5.8, 'weekly_km' => 52, 'hour' => 7, 'period' => 'manhã', 'height' => 170, 'weight' => 58.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 110, 'traits' => []],
            ['slug' => 'gustavo.ferraz', 'name' => 'Gustavo Ferraz', 'nickname' => 'guga_bike', 'gender' => 'male', 'age' => 45, 'city' => 'Fortaleza',
                'level' => 'intermediário', 'sport' => 'ciclismo', 'goal' => 'Repetir os 100 km sem cãibra',
                'bio' => 'Pedal de fim de semana na Beira-Mar de Fortaleza. Já fiz 100 km e quero repetir sem cãibra.',
                'pace' => 2.6, 'weekly_km' => 105, 'hour' => 5, 'period' => 'madrugada', 'height' => 177, 'weight' => 84.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 99, 'traits' => []],
            ['slug' => 'patricia.lacerda', 'name' => 'Patrícia Lacerda', 'nickname' => 'pati_caminha', 'gender' => 'female', 'age' => 52, 'city' => 'São Paulo',
                'level' => 'intermediário', 'sport' => 'caminhada', 'goal' => '10 mil passos por dia',
                'bio' => 'Caminho todo dia no Ibirapuera com as amigas. Saúde em primeiro lugar, fofoca em segundo 😄',
                'pace' => 9.8, 'weekly_km' => 24, 'hour' => 7, 'period' => 'manhã', 'height' => 160, 'weight' => 67.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 125, 'traits' => []],
            ['slug' => 'rodrigo.teixeira', 'name' => 'Rodrigo Teixeira', 'nickname' => 'rodrigo_42k', 'gender' => 'male', 'age' => 48, 'city' => 'Campinas',
                'level' => 'avançado', 'sport' => 'corrida de rua', 'goal' => 'Sexta maratona sem lesão',
                'bio' => 'Cinco maratonas, uma lesão no joelho e muita teimosia. Correndo em Campinas desde 2015.',
                'pace' => 5.0, 'weekly_km' => 62, 'hour' => 5, 'period' => 'madrugada', 'height' => 174, 'weight' => 72.5,
                'plan' => 'annual', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 175, 'traits' => []],
            ['slug' => 'fernanda.bastos', 'name' => 'Fernanda Bastos', 'nickname' => 'fer_bastos', 'gender' => 'female', 'age' => 36, 'city' => 'Rio de Janeiro',
                'level' => 'avançado', 'sport' => 'corrida de rua', 'goal' => 'Meia maratona em 1h35',
                'bio' => 'Corredora e criadora de conteúdo no Rio. Dicas de treino, tênis e recuperação. Vem correr comigo na Lagoa! 💛',
                'pace' => 4.7, 'weekly_km' => 64, 'hour' => 6, 'period' => 'manhã', 'height' => 167, 'weight' => 57.5,
                'plan' => 'monthly', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 178, 'traits' => ['influencer']],
            ['slug' => 'andre.vasconcelos', 'name' => 'André Vasconcelos', 'nickname' => 'dedeu_corre', 'gender' => 'male', 'age' => 39, 'city' => 'Goiânia',
                'level' => 'iniciante', 'sport' => 'corrida de rua', 'goal' => 'Fechar o primeiro 10k',
                'bio' => 'Perdi 12 kg em 8 meses correndo. Se eu consigo, você também consegue.',
                'pace' => 6.6, 'weekly_km' => 18, 'hour' => 19, 'period' => 'noite', 'height' => 176, 'weight' => 88.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 105, 'traits' => []],
            ['slug' => 'aline.carvalho', 'name' => 'Aline Carvalho', 'nickname' => 'aline_k21', 'gender' => 'female', 'age' => 30, 'city' => 'Curitiba',
                'level' => 'avançado', 'sport' => 'corrida de rua', 'goal' => 'Meia maratona abaixo de 1h45',
                'bio' => 'Fisioterapeuta e corredora. Treino de força é o que me mantém inteira. Curitiba, 21k é a minha distância.',
                'pace' => 4.9, 'weekly_km' => 50, 'hour' => 6, 'period' => 'manhã', 'height' => 165, 'weight' => 56.0,
                'plan' => 'annual', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 145, 'traits' => []],
            ['slug' => 'bruno.salgado', 'name' => 'Bruno Salgado', 'nickname' => 'bru_salgado', 'gender' => 'male', 'age' => 22, 'city' => 'Vitória',
                'level' => 'intermediário', 'sport' => 'corrida de rua', 'goal' => '5 km abaixo de 25 minutos',
                'bio' => 'Universitário, corro depois da aula. Domingo é dia de longão na orla.',
                'pace' => 5.2, 'weekly_km' => 30, 'hour' => 17, 'period' => 'tarde', 'height' => 179, 'weight' => 70.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 90, 'traits' => []],
            ['slug' => 'renata.monteiro', 'name' => 'Renata Monteiro', 'nickname' => 're_monteiro', 'gender' => 'female', 'age' => 44, 'city' => 'Belo Horizonte',
                'level' => 'iniciante', 'sport' => 'caminhada', 'goal' => 'Caminhar 5 km, 4 vezes por semana',
                'bio' => 'Caminhando para recomeçar depois dos 40. A Pampulha é minha academia.',
                'pace' => 10.2, 'weekly_km' => 18, 'hour' => 6, 'period' => 'manhã', 'height' => 158, 'weight' => 72.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 80, 'traits' => []],
            ['slug' => 'eduardo.prado', 'name' => 'Eduardo Prado', 'nickname' => 'edu_pradobike', 'gender' => 'male', 'age' => 56, 'city' => 'Porto Alegre',
                'level' => 'intermediário', 'sport' => 'ciclismo', 'goal' => '3.000 km pedalados no ano',
                'bio' => 'Aposentado e ciclista. Pedalo pela orla do Guaíba toda manhã, faça chuva ou faça sol.',
                'pace' => 2.7, 'weekly_km' => 140, 'hour' => 7, 'period' => 'manhã', 'height' => 172, 'weight' => 80.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 130, 'traits' => []],
            ['slug' => 'vanessa.rocha', 'name' => 'Vanessa Rocha', 'nickname' => 'vane_rocha', 'gender' => 'female', 'age' => 35, 'city' => 'Manaus',
                'level' => 'iniciante', 'sport' => 'caminhada', 'goal' => 'Chegar aos primeiros 3 km de corrida',
                'bio' => 'Manaus é quente, mas eu persisto. Caminhada ao nascer do sol na Ponta Negra.',
                'pace' => 9.5, 'weekly_km' => 16, 'hour' => 5, 'period' => 'madrugada', 'height' => 163, 'weight' => 69.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 70, 'traits' => []],
            ['slug' => 'matheus.kowalski', 'name' => 'Matheus Kowalski', 'nickname' => 'math_k', 'gender' => 'male', 'age' => 28, 'city' => 'Curitiba',
                'level' => 'avançado', 'sport' => 'trail', 'goal' => 'Travessia Marumbi-Pico Paraná',
                'bio' => 'Trail nas serras do Paraná. Já peguei chuva, lama e um susto com cachorro. Voltaria tudo.',
                'pace' => 5.6, 'weekly_km' => 55, 'hour' => 6, 'period' => 'manhã', 'height' => 184, 'weight' => 76.0,
                'plan' => 'monthly', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 122, 'traits' => []],
            ['slug' => 'isabela.furtado', 'name' => 'Isabela Furtado', 'nickname' => 'isa_furtado', 'gender' => 'female', 'age' => 21, 'city' => 'São Paulo',
                'level' => 'iniciante', 'sport' => 'corrida de rua', 'goal' => 'Descobrir se corrida é pra mim',
                'bio' => 'Novidade por aqui! Comecei a correr essa semana. Dicas são bem-vindas 🙂',
                'pace' => 7.4, 'weekly_km' => 6, 'hour' => 18, 'period' => 'noite', 'height' => 164, 'weight' => 58.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 2, 'traits' => ['new_account']],
            ['slug' => 'henrique.barros', 'name' => 'Henrique Barros', 'nickname' => 'seu_henrique', 'gender' => 'male', 'age' => 62, 'city' => 'Santos',
                'level' => 'intermediário', 'sport' => 'caminhada', 'goal' => '5 km por dia, todos os dias',
                'bio' => '62 anos e 5 km toda manhã na orla de Santos. Quem quiser acompanhar, o horário é 6h.',
                'pace' => 9.6, 'weekly_km' => 35, 'hour' => 6, 'period' => 'manhã', 'height' => 171, 'weight' => 78.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 115, 'traits' => []],
            ['slug' => 'tatiane.mendes', 'name' => 'Tatiane Mendes', 'nickname' => 'tati_mendes', 'gender' => 'female', 'age' => 40, 'city' => 'Recife',
                'level' => 'intermediário', 'sport' => 'corrida de rua', 'goal' => '10 km em 58 minutos',
                'bio' => 'Corro no Recife entre uma reunião e outra. Treino rápido e café depois ☕',
                'pace' => 5.9, 'weekly_km' => 28, 'hour' => 12, 'period' => 'almoço', 'height' => 166, 'weight' => 65.5,
                'plan' => 'monthly', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 95, 'traits' => []],
            ['slug' => 'claudia.ribeiro', 'name' => 'Cláudia Ribeiro', 'nickname' => 'claudia_ribeiro', 'gender' => 'female', 'age' => 46, 'city' => 'Brasília',
                'level' => 'intermediário', 'sport' => 'corrida de rua', 'goal' => 'Manter a comunidade acolhedora',
                'bio' => 'Moderadora da comunidade Ora Run. Dúvidas, denúncias ou sugestões? Me chama por aqui.',
                'pace' => 5.7, 'weekly_km' => 30, 'hour' => 6, 'period' => 'manhã', 'height' => 164, 'weight' => 62.0,
                'plan' => 'annual', 'role' => 'manager', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 179, 'traits' => ['moderator']],
            ['slug' => 'daniela.cunha', 'name' => 'Daniela Cunha', 'nickname' => 'dani_cunha', 'gender' => 'female', 'age' => 32, 'city' => 'Salvador',
                'level' => 'avançado', 'sport' => 'trail', 'goal' => 'Travessia da Chapada Diamantina',
                'bio' => 'Trilhas na Chapada e arredores de Salvador. Mochila leve, tênis sujo e muito sol.',
                'pace' => 6.0, 'weekly_km' => 44, 'hour' => 6, 'period' => 'manhã', 'height' => 171, 'weight' => 60.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 108, 'traits' => []],
            ['slug' => 'vinicius.rezende', 'name' => 'Vinícius Rezende', 'nickname' => 'vini_rezende', 'gender' => 'male', 'age' => 25, 'city' => 'Belo Horizonte',
                'level' => 'intermediário', 'sport' => 'corrida de rua', 'goal' => '10 km abaixo de 48 minutos',
                'bio' => 'Corro pela Pampulha e pelo Mineirão. 10k em 48 min ainda este ano.',
                'pace' => 5.1, 'weekly_km' => 36, 'hour' => 19, 'period' => 'noite', 'height' => 177, 'weight' => 69.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 85, 'traits' => []],
            ['slug' => 'sabrina.lopes', 'name' => 'Sabrina Lopes', 'nickname' => 'sabi_lopes', 'gender' => 'female', 'age' => 28, 'city' => 'Fortaleza',
                'level' => 'iniciante', 'sport' => 'corrida de rua', 'goal' => 'Correr 3 vezes por semana',
                'bio' => 'Fortaleza, sol e vento. Começando devagarzinho, 3 vezes por semana.',
                'pace' => 7.0, 'weekly_km' => 12, 'hour' => 5, 'period' => 'madrugada', 'height' => 160, 'weight' => 61.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 60, 'traits' => []],
            ['slug' => 'marcelo.tavares', 'name' => 'Marcelo Tavares', 'nickname' => 'marcelo_cycling', 'gender' => 'male', 'age' => 50, 'city' => 'Rio de Janeiro',
                'level' => 'avançado', 'sport' => 'ciclismo', 'goal' => 'Subir a Serra de Petrópolis em menos de 1h30',
                'bio' => 'Ciclista de estrada. Rio–Petrópolis é meu clássico. Perfil reservado.',
                'pace' => 2.3, 'weekly_km' => 210, 'hour' => 6, 'period' => 'manhã', 'height' => 176, 'weight' => 75.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'private', 'joined_days_ago' => 138, 'traits' => ['private']],
            ['slug' => 'priscila.andrade', 'name' => 'Priscila Andrade', 'nickname' => 'pri_andrade', 'gender' => 'female', 'age' => 27, 'city' => 'Florianópolis',
                'level' => 'elite-amador', 'sport' => 'corrida de rua', 'goal' => '10 km abaixo de 38 minutos',
                'bio' => 'Corredora de Florianópolis, embaixadora de nada e fã de tudo. Dicas semanais de treino ✨',
                'pace' => 4.0, 'weekly_km' => 85, 'hour' => 6, 'period' => 'manhã', 'height' => 169, 'weight' => 54.0,
                'plan' => 'annual', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 176, 'traits' => ['influencer']],
            ['slug' => 'diego.machado', 'name' => 'Diego Machado', 'nickname' => 'diego_mach', 'gender' => 'male', 'age' => 33, 'city' => 'Porto Alegre',
                'level' => 'avançado', 'sport' => 'corrida de rua', 'goal' => 'Maratona de Porto Alegre',
                'bio' => 'Corrida de rua em Porto Alegre.',
                'pace' => 4.8, 'weekly_km' => 55, 'hour' => 6, 'period' => 'manhã', 'height' => 180, 'weight' => 73.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'banned', 'privacy' => 'public', 'joined_days_ago' => 120, 'traits' => ['banned']],
            ['slug' => 'natalia.brandao', 'name' => 'Natália Brandão', 'nickname' => 'nat_brandao', 'gender' => 'female', 'age' => 19, 'city' => 'Goiânia',
                'level' => 'iniciante', 'sport' => 'corrida de rua', 'goal' => 'Primeira corrida de rua em grupo',
                'bio' => '19 anos, primeira corrida de rua em março. Goiânia, vem comigo!',
                'pace' => 6.8, 'weekly_km' => 13, 'hour' => 17, 'period' => 'tarde', 'height' => 161, 'weight' => 55.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 45, 'traits' => []],
            ['slug' => 'rogerio.paiva', 'name' => 'Rogério Paiva', 'nickname' => 'roge_paiva', 'gender' => 'male', 'age' => 58, 'city' => 'Campinas',
                'level' => 'iniciante', 'sport' => 'caminhada', 'goal' => '10 mil passos por dia',
                'bio' => 'Caminhada em Campinas com o cachorro. Meta: 10 mil passos por dia.',
                'pace' => 10.0, 'weekly_km' => 20, 'hour' => 7, 'period' => 'manhã', 'height' => 173, 'weight' => 86.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 75, 'traits' => []],
            ['slug' => 'leticia.barreto', 'name' => 'Letícia Barreto', 'nickname' => 'leti_barreto', 'gender' => 'female', 'age' => 31, 'city' => 'Brasília',
                'level' => 'intermediário', 'sport' => 'ciclismo', 'goal' => 'Pedalar 100 km no Eixão',
                'bio' => 'Pedalando em Brasília: o Eixão aos domingos é a minha pista. Bike é liberdade 🚲',
                'pace' => 2.6, 'weekly_km' => 95, 'hour' => 6, 'period' => 'manhã', 'height' => 168, 'weight' => 59.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 100, 'traits' => []],
            ['slug' => 'jonas.queiroz', 'name' => 'Jonas Queiroz', 'nickname' => 'jonas_amazonia', 'gender' => 'male', 'age' => 35, 'city' => 'Manaus',
                'level' => 'intermediário', 'sport' => 'corrida de rua', 'goal' => '10 km no calor sem desidratar',
                'bio' => 'Corro na Amazônia, entre o calor e a umidade. Treino de manhã cedinho.',
                'pace' => 5.7, 'weekly_km' => 30, 'hour' => 5, 'period' => 'madrugada', 'height' => 175, 'weight' => 74.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 65, 'traits' => []],
            ['slug' => 'simone.pacheco', 'name' => 'Simone Pacheco', 'nickname' => 'simone_pacheco', 'gender' => 'female', 'age' => 49, 'city' => 'São Paulo',
                'level' => 'iniciante', 'sport' => 'caminhada', 'goal' => 'Caminhar com regularidade',
                'bio' => 'Caminhadas no Parque do Carmo aos sábados.',
                'pace' => 10.5, 'weekly_km' => 12, 'hour' => 8, 'period' => 'manhã', 'height' => 159, 'weight' => 70.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'suspended', 'privacy' => 'public', 'joined_days_ago' => 88, 'traits' => ['suspended']],
            ['slug' => 'otavio.linhares', 'name' => 'Otávio Linhares', 'nickname' => 'otavio_lin', 'gender' => 'male', 'age' => 43, 'city' => 'Vitória',
                'level' => 'avançado', 'sport' => 'corrida de rua', 'goal' => 'Maratona abaixo de 3h30',
                'bio' => 'Maratonista de Vitória. Orla de Camburi nas manhãs de domingo.',
                'pace' => 4.7, 'weekly_km' => 60, 'hour' => 5, 'period' => 'madrugada', 'height' => 178, 'weight' => 72.0,
                'plan' => 'free', 'role' => 'user', 'status' => 'active', 'privacy' => 'public', 'joined_days_ago' => 142, 'traits' => []],
        ];
    }
}

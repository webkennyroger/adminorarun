<?php

namespace Database\Seeders\Showcase\Support;

use Database\Seeders\Showcase\ShowcaseRng;

/**
 * Roteiros das conversas diretas do showcase: cada "episódio" é um assunto (combinar treino, dica de tênis, parabéns
 * por um recorde...) escrito como uma lista de falas. As falas dizem só quem fala (`a` inicia, `b` responde), o texto e,
 * se for o caso, um código de intervalo e um anexo; quem decide datas, anexos e leitura é o ChatModule.
 *
 * Fala: ['w' => 'a'|'b', 't' => texto, 'g' => intervalo?, 'img' => categoria?, 'doc' => [...]?, 'dep' => 'img'|'doc'?]
 * Intervalos (`g`): b = rajada (mesma pessoa), f = rápido, n = normal, s = lento, d = horas depois, x = no dia seguinte.
 * `dep` marca a fala que só faz sentido se o anexo correspondente existir (some junto com ele).
 */
final class ChatScripts
{
    public const PLACES = [
        'São Paulo' => ['Parque Ibirapuera', 'Parque da Aclimação', 'Parque Villa-Lobos', 'raia da USP'],
        'Curitiba' => ['Parque Barigui', 'Jardim Botânico', 'Parque São Lourenço'],
        'Belo Horizonte' => ['Lagoa da Pampulha', 'Parque Municipal', 'Serra do Curral'],
        'Rio de Janeiro' => ['Aterro do Flamengo', 'Lagoa Rodrigo de Freitas', 'orla de Ipanema'],
        'Porto Alegre' => ['Parque da Redenção', 'orla do Guaíba', 'Parque Marinha do Brasil'],
        'Recife' => ['Parque da Jaqueira', 'Parque Dona Lindu', 'orla de Boa Viagem'],
        'Salvador' => ['orla de Ondina', 'Parque de Pituaçu', 'Farol da Barra'],
        'Brasília' => ['Eixão', 'Parque da Cidade', 'Pontão do Lago Sul'],
        'Florianópolis' => ['Beira-Mar Norte', 'Lagoa da Conceição', 'Parque da Luz'],
        'Fortaleza' => ['Beira-Mar', 'Parque do Cocó', 'Aterrinho da Praia de Iracema'],
        'Campinas' => ['Lagoa do Taquaral', 'Bosque dos Jequitibás', 'Parque Portugal'],
        'Goiânia' => ['Parque Vaca Brava', 'Parque Flamboyant', 'Bosque dos Buritis'],
        'Vitória' => ['Praia de Camburi', 'Parque Moscoso', 'Curva da Jurema'],
        'Manaus' => ['Ponta Negra', 'Parque do Mindu', 'Bosque da Ciência'],
        'Santos' => ['orla da praia', 'Jardins da Orla', 'canal 6'],
    ];

    private const RUN_SHOES = ['Asics Gel-Nimbus', 'Nike Pegasus', 'Mizuno Wave Rider', 'Olympikus Corre Supra', 'Adidas Adizero SL', 'New Balance Fresh Foam', 'Brooks Ghost', 'Saucony Ride'];

    private const TRAIL_SHOES = ['Salomon Speedcross', 'Asics Fuji Lite', 'Altra Lone Peak', 'Hoka Speedgoat'];

    private const BIKE_SHOES = ['Shimano RC3', 'Scott Road Comp', 'Specialized Torch'];

    private const LEVELS = ['iniciante' => 0, 'intermediário' => 1, 'avançado' => 2, 'elite-amador' => 3];

    // -- Contexto e escolha de assunto -----------------------------------------------------------------------------

    /** Esporte agrupado: `run` (rua e trilha), `bike` ou `walk`. */
    public static function group(array $persona): string
    {
        return match ($persona['sport']) {
            'ciclismo' => 'bike',
            'caminhada' => 'walk',
            default => 'run',
        };
    }

    public static function rank(array $persona): int
    {
        return self::LEVELS[$persona['level']] ?? 1;
    }

    /** @return array<string, mixed> */
    public static function context(array $a, array $b): array
    {
        return [
            'a' => $a,
            'b' => $b,
            'af' => self::firstName($a['name']),
            'bf' => self::firstName($b['name']),
            'ao' => $a['gender'] === 'male' ? 'o' : 'a',
            'bo' => ($b['gender'] ?? 'male') === 'male' ? 'o' : 'a',
            'same' => ($a['city'] ?? '') === ($b['city'] ?? '#'),
        ];
    }

    /**
     * Assuntos possíveis para o par (nome => peso). `$images` liga os assuntos que giram em torno de foto.
     *
     * @return array<string, float>
     */
    public static function kinds(array $a, array $b, bool $images): array
    {
        $same = $a['city'] === $b['city'];
        $ga = self::group($a);
        $gb = self::group($b);
        $influencers = (int) in_array('influencer', $a['traits'], true) + (int) in_array('influencer', $b['traits'], true);
        $moderators = (int) in_array('moderator', $a['traits'], true) + (int) in_array('moderator', $b['traits'], true);
        $asker = self::rank($a) <= self::rank($b) ? $a : $b;

        $kinds = [
            'amigos' => 3.0,
            'tenis' => 2.5,
            'pr' => 2.5,
            'lesao' => 1.3,
            'checkin' => 1.5,
            'desafio' => 1.2,
        ];
        if ($same) {
            $kinds['cafe'] = 1.5;
            if ($ga === $gb) {
                $kinds['treino'] = 4.0;
            }
        }
        if ($ga === 'run' && $gb === 'run') {
            $kinds['inscricao'] = 1.2;
            $kinds['prova'] = 1.5;
        }
        if (self::rank($a) !== self::rank($b) && self::group($asker) !== 'bike') {
            $kinds['plano'] = 2.0;
        }
        if ($images) {
            $kinds['foto'] = 1.6;
        }

        if ($influencers === 1) {
            $kinds = array_map(fn ($weight) => $weight * 0.5, $kinds) + ['fan' => 3.5];
        }
        if ($moderators === 1 && $influencers === 0) {
            $kinds = array_map(fn ($weight) => $weight * 0.35, $kinds) + ['suporte' => 3.5];
        }

        return $kinds;
    }

    /** Quem puxa a conversa: o menos experiente pede plano, o fã procura a influenciadora, e assim por diante. */
    public static function initiatorIsFirst(string $kind, array $a, array $b, ShowcaseRng $r): bool
    {
        $flip = $r->chance(0.5);

        return match ($kind) {
            'plano' => self::rank($a) <= self::rank($b),
            'fan' => ! in_array('influencer', $a['traits'], true),
            'suporte' => ! in_array('moderator', $a['traits'], true),
            'boasvindas' => in_array('moderator', $a['traits'], true),
            default => $flip,
        };
    }

    // -- Episódios -------------------------------------------------------------------------------------------------

    /** @return list<array<string, mixed>> */
    public static function episode(string $kind, array $c, ShowcaseRng $r): array
    {
        return match ($kind) {
            'treino' => self::treino($c, $r),
            'cafe' => self::cafe($c, $r),
            'tenis' => self::tenis($c, $r),
            'pr' => self::pr($c, $r),
            'plano' => self::plano($c, $r),
            'inscricao' => self::inscricao($c, $r),
            'lesao' => self::lesao($c, $r),
            'prova' => self::prova($c, $r),
            'amigos' => self::amigos($c, $r),
            'checkin' => self::checkin($c, $r),
            'desafio' => self::desafio($c, $r),
            'foto' => self::foto($c, $r),
            'fan' => self::fan($c, $r),
            'suporte' => self::suporte($c, $r),
            'boasvindas' => self::boasvindas($c, $r),
            'owner_moderadora' => self::ownerModeradora($c, $r),
            'owner_feedback' => self::ownerFeedback($c, $r),
            'owner_colab' => self::ownerColab($c, $r),
            'owner_dica' => self::ownerDica($c, $r),
            'owner_treino' => self::ownerTreino($c, $r),
            'owner_tenis' => self::ownerTenis($c, $r),
            'owner_pr' => self::ownerPr($c, $r),
            'owner_prova' => self::ownerProva($c, $r),
            'owner_amigos' => self::ownerAmigos($c, $r),
            default => throw new \InvalidArgumentException("Assunto de chat desconhecido: {$kind}."),
        };
    }

    private static function treino(array $c, ShowcaseRng $r): array
    {
        [$a, $b, $ao, $bo] = [$c['a'], $c['b'], $c['ao'], $c['bo']];
        $group = self::group($a);
        $place = $r->pick(self::PLACES[$a['city']]);
        $when = $r->pick(['amanhã', 'sábado', 'domingo', 'quinta', 'terça', 'sexta']);
        $hour = $r->chance(0.55) ? $r->pick(['5h30', '6h', '6h', '6h30', '7h']) : $r->pick(['18h', '18h30', '19h', '19h30']);
        $pace = self::pace(max($a['pace'], $b['pace']) + 0.1);
        $km = $r->pick(self::rank($a) + self::rank($b) <= 1 ? [5, 6] : [8, 10, 12]);
        $kmBike = $r->pick([40, 50, 60, 70]);

        if ($group === 'bike') {
            $turns = [
                self::A("Bora pedalar {$when} às {$hour}? Pensei em sair do {$place} e fazer uns {$kmBike} km."),
                self::B($r->pick(['Bora! Tô precisando de companhia pra não ficar sozinho no vento kkk', 'Fechou! Que ritmo você quer fazer?', 'Opa, topo! Só preciso conferir a calibragem dos pneus hoje à noite.']), 'f'),
                self::A("Vamos em ritmo de pelotão, uns {$r->pick([24, 25, 26, 27])} km/h de média, sem bobeira."),
                self::B('Perfeito pra mim. Marcamos onde?'),
                self::A('Na entrada principal mesmo, dez minutos antes pra ninguém ficar parado esperando.'),
                self::B('Combinado! Levo caramanhola extra e uma barrinha, e você?'),
                self::A('Gel e barrinha. Se der fome, a gente para na padaria depois 😅'),
                self::B('Aí sim! Fechado 🚴', 'f'),
                self::A('Que pedal bom, hein! Nem vi o tempo passar.', 'x'),
                self::B('Foi demais. Semana que vem repetimos, só mudando o percurso?'),
                self::A('Fechado. Vou ver uma rota nova e te mando.'),
            ];
        } elseif ($group === 'walk') {
            $turns = [
                self::A("Vamos caminhar {$when} às {$hour} no {$place}? Tô precisando de motivação."),
                self::B($r->pick(["Bora! Sozinh{$bo} eu sempre dou desculpa, com você vai.", 'Boa ideia! Tô dentro, preciso mesmo me mexer.']), 'f'),
                self::A('Uns 5 ou 6 km, no nosso ritmo, conversando. Tá bom?'),
                self::B('Perfeito. Levo água e fone, mas nem vou usar porque vamos conversar kkk'),
                self::A('Hahaha. Encontro você na entrada principal, então.'),
                self::B('Beleza, até lá! 🚶'),
                self::A('Amei o passeio! Fiz mais passos hoje que a semana inteira 😂', 'x'),
                self::B('Eu também! Vamos repetir quinta?'),
                self::A('Fechado. E quem sabe a gente emenda um cafezinho depois.'),
            ];
        } else {
            $trail = $a['sport'] === 'trail' && $b['sport'] === 'trail';
            $local = $trail ? 'trilha' : "{$km} km";
            $turns = [
                self::A($trail ? "Bora fazer uma trilha {$when} às {$hour}? Tô de olho num trecho novo perto do {$place}." : "Bora correr {$when} às {$hour} no {$place}?"),
                self::B($r->pick(['Bora! Qual ritmo você vai?', 'Fechou! Só preciso ver se acordo kkk', 'Opa, topo! Vou de rodagem leve, tudo bem?', 'Tô dentro! Preciso mesmo de companhia pra não pular o treino.']), 'f'),
                self::A("Tô pensando em uns {$pace}/km, {$local}. Serve?"),
                self::B($r->pick(['Serve demais. Encontro onde?', 'Esse ritmo é perfeito pra mim. Onde a gente se encontra?', 'Se for isso mesmo eu acompanho, mas vou reclamar no final kkk. Marcamos onde?'])),
                self::A('Na entrada principal, dez minutos antes pra alongar.'),
                self::B('Combinado 👊'),
                self::A($r->pick(['Leva água, que a manhã tá abafada.', 'Vai de camiseta leve que o sol aparece cedo.', 'Se chover a gente decide na hora, ok?']), 'd'),
                self::B('Pode deixar. Até lá!', 'f'),
                self::B($r->pick(['Que treino bom! Achei que não ia aguentar esse ritmo kkk', 'Valeu pela companhia, rendeu muito mais do que sozinho!', 'Depois dessa, o café da manhã vai ser merecido ☕']), 'x'),
                self::A($r->pick(['Foi top! Semana que vem repetimos?', 'Gostei demais! Mesmo horário na semana que vem?', 'Você aguentou muito bem, parabéns! Bora marcar o próximo.'])),
                self::B('Bora! Me chama que eu vou.'),
            ];
        }
        $turns[] = self::img('a', 'run_road', $r->pick(['Olha o céu que a gente pegou hoje 😍', 'Foto do trajeto de hoje, tava lindo', 'Registro do treino de hoje!']), 'b', 'img');
        $turns[] = self::dep('b', $r->pick(['Ficou lindo demais! Vale acordar cedo por isso', 'Que foto boa! Me manda depois pra eu postar também']), 'img');

        return $turns;
    }

    private static function cafe(array $c, ShowcaseRng $r): array
    {
        [$a, $af, $bf] = [$c['a'], $c['af'], $c['bf']];
        $place = $r->pick(self::PLACES[$a['city']]);
        $day = $r->pick(['sábado', 'domingo', 'sexta']);

        return [
            self::A("E aí, {$bf}! Bora tomar um café depois do treino {$day}? Descobri uma padaria nova perto do {$place}."),
            self::B($r->pick(['Bora! Tô precisando de pão de queijo depois de tanto quilômetro kkk', 'Opa, aceito! Só não vale me chamar pra correr antes 😂']), 'f'),
            self::A('Hahaha, dessa vez não, prometo. Treino leve e depois pão na chapa.'),
            self::B('Então tá combinado. Que horas?'),
            self::A($r->pick(['Umas 8h, antes de encher.', 'Por volta das 9h, dá tempo de dormir um pouco mais.'])),
            self::B('Fechado, levo um amigo que quer conhecer o pessoal da corrida, pode?'),
            self::A('Claro! Quanto mais gente, melhor a resenha.'),
            self::B('Combinado então. Te vejo lá! ☕'),
            self::A($r->pick(['Valeu pelo cafezinho, foi ótimo colocar o papo em dia!', 'Muito bom ontem! Vamos fazer disso um ritual do mês?']), 'x'),
            self::B('Com certeza. O próximo é por minha conta.'),
        ];
    }

    private static function tenis(array $c, ShowcaseRng $r): array
    {
        [$a, $b, $ao, $bf] = [$c['a'], $c['b'], $c['ao'], $c['bf']];
        $group = self::group($a);
        $models = match (true) {
            $group === 'bike' => self::BIKE_SHOES,
            $a['sport'] === 'trail' => self::TRAIL_SHOES,
            default => self::RUN_SHOES,
        };
        [$one, $two] = $r->pickMany($models, 2);
        $months = $r->int(3, 10);
        $km = $r->int(5, 9) * 100;
        $thing = $group === 'bike' ? 'sapatilha' : 'tênis';

        if ($group === 'bike') {
            return [
                self::A("{$bf}, posso te perguntar uma coisa? Qual sapatilha você usa? Tô pensando em trocar a minha."),
                self::B("Uso a {$one} faz uns {$months} meses. Tô gostando bastante, o encaixe é bom. Por quê?"),
                self::A("A minha já tá com a sola desgastada e o pé esquenta muito em pedal longo. Tô de olho na {$two}."),
                self::B('Se o problema é calor, procura uma com ventilação na parte de cima. E prova de tarde, quando o pé já tá um pouco inchado.'),
                self::A('Boa dica! Calço 42, mas na sapatilha costumo ir de 43. Tá certo?'),
                self::B('Normalmente sim, sobra um pouquinho pra pedal longo. Vai numa loja pra experimentar.'),
                self::img('b', 'shoes_gear', "A minha aqui, com {$months} meses de uso", 'f', 'img'),
                self::dep('a', 'Hahaha, a sua tá conservada! A minha parece que pedalou o Brasil inteiro.', 'img'),
                self::A("Fui na loja e levei a {$two}! Valeu pela dica.", 'x'),
                self::B('Agora é só amaciar nos primeiros pedais. Depois me conta o que achou!'),
            ];
        }

        $turns = [
            self::A("Oi {$bf}, tudo bem? Posso te perguntar uma coisa? Qual {$thing} você tá usando pra rodagem?"),
            self::B("Uso o {$one} faz uns {$months} meses, tô gostando demais. Por quê?"),
            self::A("O meu já passou dos {$km} km e tá começando a incomodar o joelho. Tô de olho no {$two}."),
            self::B('Com essa quilometragem já tá na hora mesmo, o amortecimento acaba. '.$r->pick(["O {$two} é bom, só confere o tamanho: eu calço meio número a mais por causa do inchaço do pé em treino longo.", "O {$two} é uma boa pedida, mas prova antes se puder. Cada pé é um pé.", "Já corri com o {$two} e achei firme, só fica atento ao drop se você pisa mais no calcanhar."])),
            self::A('Boa dica! Vi uma promoção online, mas fico na dúvida se compro assim mesmo.'),
            self::B('Eu iria numa loja pra experimentar primeiro e, se achar mais barato online, compra depois. Dica de ouro.'),
            self::img('b', 'shoes_gear', "O meu aqui, já com {$months} meses de uso", 'f', 'img'),
            self::dep('a', 'Hahaha o seu tá mais gasto que o meu 😅 Vou provar amanhã então.', 'img'),
            self::A("Fui na loja e levei o {$two}! Obrigad{$ao} pela dica.", 'x'),
            self::B('Agora é amaciar com treinos curtos antes do longão, tá? E me conta o que achou.'),
            self::A($r->pick(['Pode deixar! Primeiras impressões: muito macio, mas ainda tô me acostumando.', 'Combinado! Já fiz 5 km de teste e o joelho nem reclamou.']), 'd'),
        ];

        return $turns;
    }

    /** Conquista da pessoa (texto pronto: "10 km em 52:41"). */
    private static function achievement(array $p, ShowcaseRng $r): array
    {
        $group = self::group($p);
        if ($group === 'bike') {
            $km = $r->int(45, 110);
            $speed = round(60 / $p['pace'] * $r->float(1.0, 1.06), 1);
            $minutes = (int) round($km / $speed * 60);

            return ['text' => "{$km} km em ".intdiv($minutes, 60).'h'.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).", média de {$speed} km/h", 'race' => false, 'km' => $km];
        }

        if ($p['sport'] === 'trail') {
            $km = $r->int(12, 28);

            return ['text' => "{$km} km de trilha com ".($km * $r->int(35, 60)).' m de subida', 'race' => false, 'km' => $km];
        }

        $km = match (self::rank($p)) {
            0 => $r->pick([3, 5, 5]),
            1 => $r->pick([5, 5, 10, 10]),
            default => $r->pick([10, 10, 21]),
        };
        if ($group === 'walk') {
            $km = $r->pick([3, 5, 6, 8]);
        }
        $seconds = (int) round($p['pace'] * 60 * $km * $r->float(0.94, 0.99));

        return ['text' => "{$km} km em ".self::duration($seconds), 'race' => $km >= 10 && $group === 'run', 'km' => $km];
    }

    private static function pr(array $c, ShowcaseRng $r): array
    {
        [$a, $b, $ao, $bo, $af, $bf] = [$c['a'], $c['b'], $c['ao'], $c['bo'], $c['af'], $c['bf']];
        $shares = $r->chance(0.6);
        $x = $shares ? $a : $b;
        $achievement = self::achievement($x, $r);
        $text = $achievement['text'];
        $bike = self::group($x) === 'bike';

        if ($shares) {
            $turns = [
                self::A($r->pick(["Gente, não acredito!! Acabei de fechar {$text} 🔥🔥", "{$bf}, olha só: {$text}! Recorde pessoal 😭", "Bati meu recorde hoje! {$text}. Ainda tô tremendo kkk"])),
                self::B($r->pick(['QUE ISSO!!! Vi no app agora, parabéns demais 👏👏👏', 'Uau, que marca! Parabéns, merece demais!', 'Eita! Tá voando, hein? Parabéns 🔥']), 'f'),
                self::A($bike ? $r->pick(['Peguei vento a favor na volta, ajudou bastante kkk. Mas a perna respondeu bem.', 'Fui sem pressa até o km 30 e depois abri. A perna respondeu muito bem.']) : $r->pick(['Era uma meta que eu perseguia faz meses. Segurei no começo e deixei pra acelerar no final.', 'Saí conservador e fui soltando a cada quilômetro. No final ainda tinha gás!', 'Treinei isso nas últimas semanas, tiros às quintas e longão no domingo. Valeu a pena.'])),
                self::B($r->pick(['Estratégia certa. E você tem treinado firme, não foi sorte.', 'Isso é fruto de constância, você tem sido disciplinad'.$ao.'.', 'Dá pra ver a evolução no seu perfil, tá tudo muito bem feito.'])),
                self::A($r->pick(["Obrigad{$ao} por me incentivar, sério. Foram muitas manhãs difíceis.", 'Sua dica de ritmo constante ajudou demais, de verdade.'])),
                self::B($r->pick(['Imagina! Agora comemora, mas descansa: dois dias leves antes de voltar a puxar.', 'Aproveita e dá uma folga pro corpo, recuperação também é treino.'])),
                self::A($r->pick(['Pode deixar 😂 Hoje é só pizza.', 'Hoje é só sofá e comida boa kkk'])),
            ];
            if ($achievement['race']) {
                $turns[] = self::img('a', 'medal_finish', 'A medalha de hoje 🏅', 'n', 'img');
                $turns[] = self::dep('b', 'Ficou linda! Dá vontade de correr essa prova no ano que vem.', 'img');
            }
            $turns[] = self::B('Quando for a próxima prova, me chama que eu vou junto.', 'd');
            $turns[] = self::A('Fechado!');

            return $turns;
        }

        return [
            self::A("Vi seu treino de hoje no feed: {$text}! Que ritmo é esse?! 😮"),
            self::B('Hahaha foi uma tentativa, nem acreditei quando vi o relógio!', 'f'),
            self::A('Tentativa de quê, de quebrar recorde? 😂'),
            self::B("Quase isso! Acordei inspirad{$bo}."),
            self::A('Me conta o que você mudou, quero fazer igual.'),
            self::B('Honestamente? Dormi bem, comi direito e fiz um aquecimento mais caprichado. Nada de mágica.'),
            self::A('Mágica nenhuma, é treino. Parabéns de verdade!'),
            self::B('Valeu! Quando é o próximo treino juntos?'),
            self::A('Assim que sua perna deixar kkk. Te chamo no fim de semana.', 'n'),
        ];
    }

    private static function goalText(array $p): string
    {
        if (in_array('moderator', $p['traits'], true)) {
            return 'melhorar meu ritmo nos 10 km';
        }

        return mb_strtolower(mb_substr($p['goal'], 0, 1)).mb_substr($p['goal'], 1);
    }

    private static function plano(array $c, ShowcaseRng $r): array
    {
        [$a, $b, $ao, $af, $bf] = [$c['a'], $c['b'], $c['ao'], $c['af'], $c['bf']];
        $days = $r->pick([3, 3, 4]);
        $document = self::planDocument($r, $a['level']);

        return [
            self::A("Oi {$bf}, tudo bem? Posso te pedir uma ajuda com planilha de treino?"),
            self::B('Claro! Me conta, qual é o objetivo?', 'f'),
            self::A('Meu objetivo é '.self::goalText($a).". Hoje faço uns {$a['weekly_km']} km por semana, mas sem muita lógica."),
            self::B('Quantos dias por semana você consegue treinar de verdade?'),
            self::A($r->pick(['3, talvez 4 se eu acordar cedo kkk', "Uns {$days}, dependendo do trabalho."])),
            self::B('Então fica com 3 fixos: um rodagem leve, um com tiros curtos e o longão no fim de semana. Aumenta o longão só 1 km por semana, no máximo.'),
            self::A('Faz sentido. Você tem algum modelo pronto que usa?'),
            self::doc('b', 'Separei uma planilha simples aqui, dá uma olhada. Dá pra ajustar depois.', $document, 'n'),
            self::dep('a', "Recebi! Muito obrigad{$ao}, vou começar na segunda.", 'doc'),
            self::B('Qualquer coisa me chama. E respeita os dias de descanso, é aí que o corpo melhora.'),
            self::A('Primeira semana feita! Doeu um pouco a panturrilha, é normal?', 'x'),
            self::B('No começo é sim. Alonga, hidrata, e se a dor ficar aguda, para e procura um profissional.'),
            self::A('Fechado. Semana que vem te conto como foi.'),
        ];
    }

    /** @return array{name: string, title: string, lines: list<string>} */
    public static function planDocument(ShowcaseRng $r, string $level): array
    {
        [$name, $title, $weeks, $longStart, $easy] = match ($level) {
            'iniciante' => ['Planilha 5K - 8 semanas.pdf', 'Plano 5K - 8 semanas (iniciante)', 8, 3, 3],
            'intermediário' => ['Planilha 10K - 10 semanas.pdf', 'Plano 10K - 10 semanas', 10, 6, 5],
            default => ['Plano meia maratona - 12 semanas.pdf', 'Plano meia maratona - 12 semanas', 12, 10, 7],
        };

        $step = match ($level) {
            'iniciante' => 0.4,
            'intermediário' => 0.5,
            default => 1.0,
        };

        $lines = ['Rodagem leve = conversando sem esforço. Tiros = esforço forte, com trote de recuperação.', ''];
        for ($week = 1; $week <= $weeks; $week++) {
            $long = $longStart + ($week - 1) * $step - ($week % 4 === 0 ? 2 : 0);
            $shots = $r->pick(['6 x 400 m', '5 x 600 m', '4 x 800 m', '8 x 300 m']);
            $lines[] = sprintf('Semana %d - longão de %s km', $week, rtrim(rtrim(number_format(max($long, 2), 1, ',', ''), '0'), ','));
            $lines[] = sprintf('    Ter: rodagem de %d km leve | Qui: %s (trote de 90 s) | Fim de semana: longão', $easy, $shots);
        }
        $lines[] = '';
        $lines[] = 'Seg, Qua e Sex: descanso ou fortalecimento (agachamento, prancha, panturrilha). Beba água e durma bem.';

        return ['name' => $name, 'title' => $title, 'lines' => $lines];
    }

    private static function inscricao(array $c, ShowcaseRng $r): array
    {
        [$a, $b, $ao, $bo, $bf] = [$c['a'], $c['b'], $c['ao'], $c['bo'], $c['bf']];
        $km = $r->pick([5, 10, 10, 21]);
        $city = $r->pick([$a['city'], $b['city'], 'Curitiba', 'Florianópolis', 'Porto Alegre']);
        $race = match ($km) {
            21 => "Meia Maratona de {$city}",
            10 => "10K de {$city}",
            default => "5K de {$city}",
        };
        $price = match ($km) {
            21 => $r->pick([160, 180, 195, 210]),
            10 => $r->pick([120, 130, 145]),
            default => $r->pick([90, 100, 110]),
        };
        $days = $r->pick([7, 10, 15]);

        return [
            self::A("Oi {$bf}! Tenho uma inscrição da {$race} que não vou conseguir usar, tô repassando. Te interessa?"),
            self::B('Opa, interessa sim! Qual a distância e o valor?', 'f'),
            self::A("É a de {$km} km, kit com camiseta e medalha. Paguei R$ {$price}, passo pelo mesmo valor."),
            self::B('A organização permite transferência de titularidade?'),
            self::A("Permite sim, até {$days} dias antes da prova. Tem um formulário no site deles. Eu faço a minha parte e você confirma seus dados."),
            self::B('Fechado então! Só me passa o número do pedido pra eu conferir lá.'),
            self::A('Mando por aqui assim que eu achar o e-mail da confirmação.', 'n'),
            self::B('Conseguiu achar?', 'x'),
            self::A('Achei! Já preenchi o formulário do meu lado, agora é com você.'),
            self::B("Recebi o e-mail da organização, tudo certo! Te devolvo o valor agora. Obrigad{$bo}!", 'd'),
            self::A('Perfeito, recebido! Boa prova, quero ver o tempo 🏃'),
        ];
    }

    private static function lesao(array $c, ShowcaseRng $r): array
    {
        [$a, $b, $ao] = [$c['a'], $c['b'], $c['ao']];
        [$part, $cause] = $r->pick([
            ['canela', 'canelite, em geral por aumento rápido de volume ou tênis gasto'],
            ['joelho', 'excesso de impacto ou fraqueza de glúteo, é bem comum'],
            ['panturrilha', 'sobrecarga, principalmente depois de aumentar o ritmo ou o volume'],
            ['tendão de Aquiles', 'sobrecarga no tendão, que não perdoa quando a gente força'],
        ]);
        $article = in_array($part, ['canela', 'panturrilha'], true) ? 'na' : 'no';
        $side = $r->pick($part === 'canela' || $part === 'panturrilha' ? ['direita', 'esquerda'] : ['direito', 'esquerdo']);
        $bike = self::group($a) === 'bike';
        $activity = $bike ? 'pedal' : 'longão';

        return [
            self::A("Tô com uma dor chata {$article} {$part} {$side}, desde o {$activity} de domingo 😕"),
            self::B($r->pick(['Dói durante ou só depois?', 'Poxa, que chato! Dói na hora de treinar ou só depois?'])),
            self::A('Durante, principalmente nos primeiros quilômetros. Depois alivia um pouco.'),
            self::B("Hum. Eu pararia uns dias e passaria gelo, uns 15 minutos. Pode ser {$cause}."),
            self::A($bike ? 'Aumentei o volume nas últimas semanas, sim... e fiquei sem revisar a bike.' : 'Aumentei o volume nas últimas semanas, sim... e o tênis já tem uns 700 km.'),
            self::B('Aí tá explicado kkk. Reduz o volume, revê o equipamento e fortalece panturrilha e glúteo. Se não melhorar em uma semana, vale ver um ortopedista ou fisio do esporte.'),
            self::A('Vou fazer isso. Detesto ficar parad'.$ao.', mas é melhor do que me machucar de vez.'),
            self::B('Exato. Parar 5 dias agora é melhor que parar 2 meses depois.'),
            self::A($r->pick(['Voltei a treinar! 20 minutos leves e sem dor 🙏', 'Fui no fisio, era só sobrecarga mesmo. Já posso voltar aos poucos!']), 'x'),
            self::B('Boooa! Vai com calma na volta, nada de tentar recuperar o tempo perdido.'),
        ];
    }

    private static function prova(array $c, ShowcaseRng $r): array
    {
        [$a, $b, $ao, $bo, $bf] = [$c['a'], $c['b'], $c['ao'], $c['bo'], $c['bf']];
        $km = $r->pick([10, 10, 21]);
        $city = $r->pick([$a['city'], $b['city'], 'Rio de Janeiro', 'Curitiba', 'Brasília']);
        $race = $km === 21 ? "Meia de {$city}" : "10K de {$city}";
        $time = self::duration((int) round(max($a['pace'], $b['pace']) * 60 * $km * $r->float(0.96, 1.02)));

        $turns = [
            self::A("Fechei a inscrição da {$race}! Você vai?"),
            self::B('Ainda não, mas tô pensando! Qual lote você pegou?', 'f'),
            self::A('O segundo, ainda tem vaga. Sobe de preço na semana que vem.'),
            self::B('Fechei agora! Vamos juntos então 🔥', 'n'),
            self::A($c['same'] ? 'Combina de pegar o kit juntos na sexta? A retirada fecha cedo.' : 'Vou viajar na véspera, e você? Se der, a gente se encontra na retirada do kit.'),
            self::B($c['same'] ? 'Bora. E na hora da prova, a gente larga junto?' : 'Vou chegar na sexta à noite. Marcamos no kit no sábado de manhã.'),
            self::A('Largamos juntos, mas se um aparecer muito bem, o outro deixa ir sem culpa kkk.'),
            self::B('Hahaha combinado. Meta: '.$time.'?'),
            self::A('Bom demais. Vamos treinar pra isso.'),
            self::img('a', 'medal_finish', 'Missão cumprida! 🏅', 'x', 'img'),
            self::dep('b', "Foi demais! Tempo oficial {$time}, exatamente como planejamos.", 'img'),
            self::dep('a', 'Prova perfeita. Na próxima a gente se inscreve no primeiro lote kkk', 'img'),
        ];

        return $turns;
    }

    private static function amigos(array $c, ShowcaseRng $r): array
    {
        [$a, $b, $ao, $bo, $af, $bf] = [$c['a'], $c['b'], $c['ao'], $c['bo'], $c['af'], $c['bf']];
        $variant = $r->pick(['longao', 'cafe', 'clima', 'playlist', 'meia', 'feriado']);

        return match ($variant) {
            'longao' => [
                self::A('E aí, sobreviveu ao longão de ontem? 😅'),
                self::B('Mal consigo descer escada kkkk', 'f'),
                self::A('Eu fiquei no sofá o dia todo, pedi até lanche pra não levantar'),
                self::B('Merecido! Depois do longão pode tudo'),
                self::A('Hoje é só alongamento e Netflix'),
                self::B('Mesma coisa. Amanhã a gente volta a ser gente'),
                self::A('Hahaha 🤣 vamos nessa'),
                self::B('Semana que vem tem mais um?'),
                self::A('Só se tiver café da manhã depois'),
                self::B('Fechado, eu pago o pão de queijo 🧀'),
            ],
            'cafe' => [
                self::A('Café da manhã pós-treino: tapioca com ovo, mamão e café. Vida de atleta kkk'),
                self::img('a', 'food_healthy', 'Meu pós-treino de hoje 😋', 'b', 'img'),
                self::dep('b', 'Que fome! Tem receita ou é na base do improviso?', 'img'),
                self::B('Eu tô aqui comendo pão com café, nada saudável kkk', 'n'),
                self::A('Hahaha, pelo menos você correu antes!'),
                self::B('Isso é verdade. Fiz 8 km hoje, tô feliz'),
                self::A('Boaaa! Eu só consegui 5, mas foi no sol forte'),
                self::B('Mesmo assim vale. O que importa é não parar'),
                self::A('Isso aí! Amanhã a gente compara os tempos 😄'),
            ],
            'clima' => [
                self::A('Choveu a manhã toda aqui, desculpa perfeita pra não correr kkk'),
                self::B('Aqui tá um calor absurdo, 6h da manhã e já tava suando só de sair de casa 🥵', 'f'),
                self::A('Pelo menos você saiu, né? Eu só olhei pela janela'),
                self::B('Saí, mas voltei mais cedo. Fiz só 6 km'),
                self::A('Seis já é ótimo! Dia ruim, treino curto, conta do mesmo jeito'),
                self::B('É isso. Amanhã dizem que melhora'),
                self::A('Se melhorar eu vou. Prometo!'),
                self::B('Vou cobrar, hein? 😂'),
            ],
            'playlist' => [
                self::A('Me indica uma playlist boa pra correr? A minha enjoou'),
                self::B('Tô numa de rock dos anos 2000, ajuda a segurar o ritmo kkk', 'f'),
                self::A('Rock acelera a gente demais, depois eu estouro no começo'),
                self::B('Verdade! Aí eu uso podcast nos longões, passa mais rápido'),
                self::A('Boa! Qual podcast?'),
                self::B('Um de histórias de superação. Nos 15 km eu esqueço que estou correndo'),
                self::A('Vou testar no domingo então'),
                self::B('Depois me conta! E se achar uma playlist boa, me passa'),
                self::A('Combinado 🎧'),
            ],
            'meia' => [
                self::A('Me indica uma meia boa pra corrida? Tô com bolha de novo 😩'),
                self::B('Meia sem costura e de tecido que não prende suor, faz toda diferença', 'f'),
                self::A('A minha é de algodão mesmo kkk'),
                self::B('Aí tá o problema! Algodão molha e esfolha. Troca por uma sintética, ajuda muito.'),
                self::A('Vou trocar então. Me passa a marca que você usa?'),
                self::B('Uso uma de poliamida, achei em loja de corrida. Dura bastante'),
                self::A('Fechou, vou comprar duas pra rodar bem'),
                self::B('Boa! E passa um pouco de vaselina nos dedos antes dos longões'),
                self::A('Obrigad'.$ao.' pela dica! Esses detalhes fazem diferença mesmo'),
            ],
            default => [
                self::A('O que você vai fazer no feriado? Pensando em viajar?'),
                self::B('Ainda não decidi. Queria fugir pra algum lugar com trilha, mas tá caro', 'f'),
                self::A('Eu vou ficar por aqui mesmo. Quero aproveitar pra fazer um longão sem pressa'),
                self::B('Boa! Longão sem relógio olhando é outra coisa'),
                self::A('Verdade. Quer ir junto, se ficar por aqui?'),
                self::B('Vou ver como fica a programação e te falo, pode ser?'),
                self::A('Pode sim, sem compromisso!'),
                self::B('Combinado. Qualquer coisa te mando mensagem na véspera 😉'),
            ],
        };
    }

    private static function checkin(array $c, ShowcaseRng $r): array
    {
        [$a, $b, $af, $bf] = [$c['a'], $c['b'], $c['af'], $c['bf']];
        $unit = self::group($b) === 'bike' ? 'pedalando' : (self::group($b) === 'walk' ? 'caminhando' : 'correndo');

        return [
            self::A("Cadê você, {$bf}? Sumiu! Como tá o treino por aí?"),
            self::B("Corrido, mas tô conseguindo manter uns {$b['weekly_km']} km por semana {$unit}. E você?", 'n'),
            self::A("Tô em uns {$a['weekly_km']} km. Tentando ser mais constante, o trabalho tem pesado"),
            self::B('Entendo demais. O que me ajuda é deixar o treino marcado na agenda como se fosse reunião'),
            self::A('Boa ideia, vou copiar! E sua meta, como tá? '.$r->pick(['Ainda no foco?', 'Falta pouco?'])),
            self::B('Meta: '.self::goalText($b).'. Estou no caminho, mas ainda falta bastante'),
            self::A('Vai dar certo! Qualquer coisa, me conta que eu torço junto'),
            self::B('Valeu! E você, vai se inscrever em alguma prova esse semestre?'),
            self::A('Tô namorando uma de 10K. Se eu me inscrever, te aviso'),
            self::B('Me avisa mesmo! Pode ser que eu te acompanhe 😄'),
        ];
    }

    private static function desafio(array $c, ShowcaseRng $r): array
    {
        [$a, $b, $af, $bf] = [$c['a'], $c['b'], $c['af'], $c['bf']];
        $goal = $r->pick([60, 80, 100, 120]);
        $week = (int) ceil($goal / 4);
        $aDone = max(2, (int) round($a['weekly_km'] * $r->float(0.5, 0.9)));
        $bDone = max(2, (int) round($b['weekly_km'] * $r->float(0.4, 0.8)));

        return [
            self::A("Vi que abriu o desafio de {$goal} km do mês aqui no Ora Run. Bora entrar?"),
            self::B('Quantos quilômetros por semana dá?', 'f'),
            self::A("Uns {$week} km por semana. Se a gente se cobrar, sai tranquilo."),
            self::B($r->pick(['Hmm, vai exigir disciplina. Mas topo! Preciso de um motivo pra sair do sofá kkk', 'Bora! Vai ser bom pra manter o foco nos próximos treinos.'])),
            self::A('Hahaha, é exatamente esse o plano. Vamos nos cobrar pelo chat!'),
            self::B('Fechado. Já me inscrevi aqui'),
            self::A('Boa! Vamos ver quem chega primeiro nos 50%'),
            self::B('Opa, tem aposta? 😂'),
            self::A('Quem perder paga o café. Fechado?'),
            self::B('Fechado!'),
            self::A("Já fiz {$aDone} km essa semana, e você?", 'x'),
            self::B("Tô correndo atrás... fiz {$bDone} km até agora. Mas tô dentro da meta!"),
            self::A('Vai que vai! 💪'),
        ];
    }

    private static function foto(array $c, ShowcaseRng $r): array
    {
        [$a, $b, $af, $bf] = [$c['a'], $c['b'], $c['af'], $c['bf']];
        $place = $r->pick(self::PLACES[$a['city']] ?? ['parque']);
        $category = $r->pick(['scenery_sunrise', 'chat_photo', 'run_road']);
        $caption = match ($category) {
            'scenery_sunrise' => $r->pick(['Cheguei cedo e peguei isso 🌅', 'Nascer do sol de hoje, compensa acordar cedo']),
            'run_road' => $r->pick(['Olha o visual do treino de hoje 😍', 'Foto do trajeto de hoje, tava lindo']),
            default => $r->pick(['Não resisti e tirei uma foto no meio do treino', 'Olha o que eu vi hoje por aqui 😄']),
        };

        return [
            self::img('a', $category, $caption, 'b', 'img'),
            self::B($r->pick(['Que lugar lindo! Onde é isso?', 'Nossa, que cenário! Onde você tava?']), 'f'),
            self::A("Foi lá no {$place}. Vale muito acordar cedo por isso."),
            self::B('Fiquei com vontade de ir. Se eu passar aí, você me leva?'),
            self::A('Levo sim! A gente faz o treino e termina com café, combinado?'),
            self::B('Perfeito 😍', 'f'),
            self::A($r->pick(['Aviso quando tiver uma data boa.', 'Te chamo assim que fechar o fim de semana.'])),
        ];
    }

    private static function fan(array $c, ShowcaseRng $r): array
    {
        [$a, $b, $ao, $bf] = [$c['a'], $c['b'], $c['ao'], $c['bf']];
        $question = $r->pick([
            ['Como você faz pra manter a constância quando bate a preguiça?', 'Eu deixo a roupa de treino separada na noite anterior e combino com alguém. Quando tem compromisso com outra pessoa, a preguiça perde. E nos dias ruins eu aceito fazer só 20 minutos: quase sempre eu continuo.'],
            ['Como você divide os treinos da semana?', 'Faço três dias de corrida (um leve, um de qualidade e um longão), força duas vezes e um dia de descanso total. O descanso é tão importante quanto o treino, viu?'],
            ['Como melhorar o ritmo sem me machucar?', 'Paciência. Aumenta um pouquinho de cada vez e faz treino de força. Metade da evolução vem de ficar sem lesão. E dorme bem, que é aí que o corpo responde.'],
        ]);

        return [
            self::A(in_array('new_account', $a['traits'], true)
                ? "Oi {$bf}! Acabei de entrar no Ora Run e já tô seguindo seus treinos, sou muit{$ao} fã! 😍 Posso tirar uma dúvida?"
                : "Oi {$bf}! Acompanho seus treinos faz tempo, sou muit{$ao} fã! 😍 Posso tirar uma dúvida?"),
            self::B('Oi! Fico muito feliz, pode sim 😊', 'n'),
            self::A($question[0]),
            self::B($question[1], 's'),
            self::A("Que resposta incrível, obrigad{$ao}! Vou aplicar já nessa semana."),
            self::B('Me conta depois como foi! Vou olhar seus treinos no app 💪'),
            self::A($r->pick(['Combinado! Vou marcar você nos próximos.', 'Pode deixar! Vou te mostrar a evolução.']), 'x'),
            self::B('Fico no aguardo, e qualquer dúvida é só chamar.'),
        ];
    }

    private static function suporte(array $c, ShowcaseRng $r): array
    {
        [$a, $b, $ao, $af, $bf] = [$c['a'], $c['b'], $c['ao'], $c['af'], $c['bf']];
        $question = $r->pick([
            ['como faço pra sair de um clube? Entrei num que não tem a ver comigo', 'Abre a página do clube e procura a opção de sair. Você pode voltar quando quiser, tá? Se o problema for com alguém do grupo, me conta que eu vejo com a equipe.'],
            ['como faço pra criar uma atividade manual? Esqueci de ligar o GPS hoje', 'Dá pra registrar a atividade manualmente, informando distância, tempo e data. Fica no mesmo menu de registro de atividades. Depois ela aparece no seu histórico normalmente.'],
            ['vi um comentário ofensivo num post. Como denuncio?', 'O botão de denunciar fica no menu do comentário ou da publicação. Pode denunciar sem medo: a equipe analisa e a pessoa não é avisada de quem denunciou.'],
            ['como bloqueio uma pessoa que fica me mandando mensagem?', 'Abre a conversa e, no menu, tem a opção de bloquear. Depois disso ela não consegue mais te enviar mensagens. Se quiser, também pode denunciar, que a equipe avalia.'],
        ]);

        return [
            self::A("Oi {$bf}, tudo bem? Uma dúvida: {$question[0]}?"),
            self::B('Oi! Tudo bem sim 😊 Deixa eu te explicar.', 'n'),
            self::B($question[1], 'b'),
            self::A("Entendi! Obrigad{$ao}, ajudou muito."),
            self::B('Fico feliz! Qualquer coisa me chama por aqui, tá?'),
            self::A('Pode deixar. Gostei muito da comunidade do app.', 'f'),
            self::B('Que bom ler isso! A ideia é essa mesmo, um lugar acolhedor pra todo mundo correr 🧡'),
        ];
    }

    private static function boasvindas(array $c, ShowcaseRng $r): array
    {
        [$a, $b, $af, $bf] = [$c['a'], $c['b'], $c['af'], $c['bf']];

        return [
            self::A("Oi, {$bf}! Aqui é a {$af}, da moderação do Ora Run. Seja bem-vinda 🧡"),
            self::A('Passei pra dizer que, se tiver qualquer dúvida sobre o app, é só me chamar.', 'b'),
            self::B('Oi! Que simpatia, obrigada! Tô começando agora, nunca corri direito 😅', 'n'),
            self::A('Todo mundo começa assim! Qual é seu objetivo?'),
            self::B('Descobrir se corrida é pra mim, sinceramente kkk. Por enquanto só consigo uns 10 minutos seguidos'),
            self::A('Já é um ótimo começo! Dica: alterna 1 minuto de corrida com 2 de caminhada e vai aumentando aos poucos.'),
            self::B('Isso eu consigo! Vou tentar amanhã cedo'),
            self::A('Perfeito. E olha os clubes de iniciantes na aba de clubes, tem gente muito acolhedora.'),
            self::B('Vou olhar hoje à noite. Valeu mesmo!', 'd'),
            self::A('Imagina! Qualquer coisa estou por aqui 😊'),
        ];
    }

    // -- Conversas com o dono (super-admin). A fala `b` é sempre o dono: texto neutro de gênero. ----------------------

    private static function ownerModeradora(array $c, ShowcaseRng $r): array
    {
        $af = $c['af'];

        return [
            self::A("Oi! Aqui é a {$af}, da moderação do Ora Run. Passando pra dar boas-vindas e ver se está tudo certo por aí 😊"),
            self::B("Oi {$af}! Valeu, tá tudo ótimo por aqui.", 'n'),
            self::A('Que bom! Qualquer dúvida sobre clubes, desafios ou privacidade, pode me chamar.'),
            self::B('Tô explorando os clubes agora. Como faço pra achar um perto de mim?'),
            self::A('Na aba de clubes tem a busca por cidade e por esporte. Os mais ativos aparecem primeiro. Se preferir, comece por um grupo pequeno, fica mais fácil conhecer o pessoal.'),
            self::B('Boa, vou olhar hoje à noite.'),
            self::A('Combinado! E se aparecer qualquer comentário ou mensagem estranha, é só denunciar que a equipe analisa.'),
            self::B('Fechado, valeu pelo carinho!'),
        ];
    }

    private static function ownerFeedback(array $c, ShowcaseRng $r): array
    {
        return [
            self::A('Oi! Passando pra perguntar como tem sido sua experiência com o app. Estamos coletando sugestões da comunidade.'),
            self::B('Tá muito bom. Só senti falta de ver o ritmo médio no resumo da semana.', 'n'),
            self::A('Anotado! Vou passar pra equipe de produto. Obrigada por contribuir 🙏'),
            self::A('Ah, e logo abre um desafio novo de distância no app. Fica de olho nas notificações!', 'n'),
            self::A('Se quiser, posso te avisar assim que abrir 😉', 'b'),
        ];
    }

    private static function ownerColab(array $c, ShowcaseRng $r): array
    {
        $af = $c['af'];

        return [
            self::A("Oi! Tudo bem? Aqui é a {$af}, vi seu perfil no Ora Run e curti seus treinos 👏"),
            self::B("Oi {$af}! Acompanho seus treinos faz tempo, valeu por chamar!", 'n'),
            self::A('Que legal! Estou organizando um treino aberto no sábado de manhã, ritmo tranquilo pra quem quiser aparecer. Posso te passar o local?'),
            self::B('Pode sim, tô dentro!'),
            self::A('Perfeito! Vou criar o evento no app e te marco. Saída às 6h30 com aquecimento, uns 8 km leves e um café pra fechar ☕'),
            self::B('Fechado. Posso levar alguém junto?'),
            self::A('Claro, quanto mais gente melhor!'),
            self::A('Acabei de criar o evento, dá uma olhada quando puder 😊', 'd'),
            self::A('Se puder confirmar presença por lá, ajuda a organizar o espaço pro café 🙌', 'b'),
        ];
    }

    private static function ownerDica(array $c, ShowcaseRng $r): array
    {
        return [
            self::B("Oi {$c['af']}, tudo bem? Acompanho seus treinos e queria uma dica: como você organiza a semana?"),
            self::A('Oi! Que bom falar com você 😊 Eu divido em dois treinos de qualidade, um longão e o resto leve. Força duas vezes por semana, sem falta.', 'n'),
            self::B('E o descanso, como você encaixa?'),
            self::A('Um dia totalmente parada e o dia seguinte ao longão bem leve. Parece pouco, mas é o que me deixa inteira pra treinar forte.'),
            self::B('Faz sentido. Tenho errado nisso, treino direto sem parar.'),
            self::A('É um erro comum! Experimenta ficar duas semanas assim e me conta se sentir diferença no ritmo.', 's'),
            self::B('Vou testar. Valeu demais pela dica!'),
            self::A('Imagina! Se quiser, me marca nos treinos que eu dou uma olhada 😉'),
        ];
    }

    private static function ownerTreino(array $c, ShowcaseRng $r): array
    {
        $pace = self::pace($c['a']['pace'] + 0.2);

        return [
            self::A('E aí! Bora correr sábado cedo? Tô precisando de companhia pra não dar mole kkk'),
            self::B('Bora! Que horas?', 'f'),
            self::A('Umas 6h30, antes de esquentar.'),
            self::B('Fechado. Qual ritmo você vai?'),
            self::A("Tranquilo, uns {$pace}/km, sem pressão. Uns 8 km."),
            self::B('Perfeito pra mim.'),
            self::A('Beleza! Leva água que eu levo uma banana pra gente dividir depois kkk'),
            self::B('Hahaha combinado'),
            self::A('Que treino bom! Semana que vem tem de novo?', 'x'),
            self::B('Com certeza!'),
            self::A('Vou ver se chamo mais gente então 💪'),
        ];
    }

    private static function ownerTenis(array $c, ShowcaseRng $r): array
    {
        [$one, $two] = $r->pickMany(self::RUN_SHOES, 2);

        return [
            self::B('Oi! Você usa qual tênis pra rodagem? Tô precisando trocar o meu.'),
            self::A("Uso o {$one} faz uns meses, tô gostando bastante. O seu já tem quanto?", 'n'),
            self::B('Passou dos 700 km, já tá cansado.'),
            self::A("Então tá na hora mesmo! Eu olharia o {$two} também. Mas prova antes, cada pé é um pé."),
            self::B('Boa, vou numa loja ver.'),
            self::img('a', 'shoes_gear', 'O meu aqui, com alguns quilômetros já', 'f', 'img'),
            self::dep('b', 'Esse tá conservado! O meu tá bem pior kkk', 'img'),
            self::A('Hahaha, depois me conta qual você levou!', 'n'),
        ];
    }

    private static function ownerPr(array $c, ShowcaseRng $r): array
    {
        $achievement = self::achievement($c['a'], $r);

        return [
            self::A("Gente, não acredito!! Acabei de fechar {$achievement['text']} 🔥"),
            self::B('Vi no app agora, parabéns demais! 👏', 'f'),
            self::A('Era meta de meses! Segurei no começo e acelerei no final.'),
            self::B('Estratégia certa. Merece muito!'),
            self::A('Valeu! Hoje é só pizza 😂'),
            self::B('Merecidíssimo!'),
        ];
    }

    private static function ownerProva(array $c, ShowcaseRng $r): array
    {
        $a = $c['a'];
        $race = $r->pick(["10K de {$a['city']}", "Meia Maratona de {$a['city']}"]);

        return [
            self::A("Tô pensando em fechar a inscrição da {$race}. Você topa ir junto?"),
            self::B('Quando é? Preciso ver a agenda.', 'n'),
            self::A('Daqui a uns 2 meses. Dá tempo de treinar com calma.'),
            self::B('Então tô dentro! Me manda o link de inscrição.'),
            self::A('Mando aqui, só preciso achar. Já aviso quando fechar.', 'n'),
            self::B('Beleza! Vou montar uma planilha de treino.'),
            self::A('Perfeito. Se quiser, divido a minha também.', 'x'),
        ];
    }

    private static function ownerAmigos(array $c, ShowcaseRng $r): array
    {
        $variants = [
            [
                self::A('E aí, sobreviveu ao longão de ontem? 😅'),
                self::B('Mal consigo descer escada kkkk', 'f'),
                self::A('Eu fiquei no sofá o dia todo kkk'),
                self::B('Merecido! Depois do longão pode tudo'),
                self::A('Semana que vem tem mais um?'),
                self::B('Só se tiver café da manhã depois'),
                self::A('Fechado, eu pago o pão de queijo 🧀'),
            ],
            [
                self::A('Choveu a manhã toda aqui, desculpa perfeita pra não correr kkk'),
                self::B('Aqui tá um calor absurdo, 6h da manhã e já tava suando 🥵', 'f'),
                self::A('Pelo menos você saiu, né? Eu só olhei pela janela'),
                self::B('Saí, mas fiz só 6 km'),
                self::A('Seis já é ótimo! Dia ruim, treino curto, conta do mesmo jeito'),
                self::B('É isso. Amanhã a gente compensa'),
            ],
            [
                self::A('Me indica uma playlist boa pra correr? A minha enjoou'),
                self::B('Tô numa de rock dos anos 2000, ajuda a segurar o ritmo kkk', 'f'),
                self::A('Rock acelera demais, depois eu estouro no começo'),
                self::B('Verdade! Nos longões eu uso podcast, passa mais rápido'),
                self::A('Boa! Vou testar no domingo 🎧'),
                self::B('Depois me conta o que achou'),
            ],
            [
                self::A('Café da manhã pós-treino: tapioca com ovo, mamão e café. Vida de atleta kkk'),
                self::B('Que fome! Eu aqui comendo pão com café, nada saudável kkk', 'n'),
                self::A('Pelo menos você correu antes!'),
                self::B('Isso é verdade. Fiz 8 km hoje, tô feliz'),
                self::A('Boaaa! Eu fiz só 5, no sol forte'),
                self::B('Mesmo assim vale. O que importa é não parar'),
                self::A('Isso aí! Amanhã a gente compara os tempos 😄'),
            ],
        ];

        return $variants[crc32($c['a']['slug']) % count($variants)];
    }

    // -- Utilitários -----------------------------------------------------------------------------------------------

    private static function A(string $text, ?string $gap = null): array
    {
        return self::turn('a', $text, $gap);
    }

    private static function B(string $text, ?string $gap = null): array
    {
        return self::turn('b', $text, $gap);
    }

    private static function turn(string $who, string $text, ?string $gap): array
    {
        return ['w' => $who, 't' => $text] + ($gap !== null ? ['g' => $gap] : []);
    }

    /** Fala com foto (some inteira se a conversa não tiver imagens). */
    private static function img(string $who, string $category, string $caption, ?string $gap, string $dep): array
    {
        return self::turn($who, $caption, $gap) + ['img' => $category, 'dep' => $dep];
    }

    /** Fala com documento (some inteira se a conversa não tiver documentos). */
    private static function doc(string $who, string $text, array $document, ?string $gap): array
    {
        return self::turn($who, $text, $gap) + ['doc' => $document, 'dep' => 'doc'];
    }

    /** Fala que só existe se o anexo anterior existir. */
    private static function dep(string $who, string $text, string $dep): array
    {
        return self::turn($who, $text, null) + ['dep' => $dep];
    }

    private static function firstName(string $name): string
    {
        return explode(' ', trim($name))[0];
    }

    /** Ritmo em min/km no formato "5:30". */
    private static function pace(float $pace): string
    {
        $minutes = (int) floor($pace);
        $seconds = (int) round(($pace - $minutes) * 60);

        return $minutes.':'.str_pad((string) $seconds, 2, '0', STR_PAD_LEFT);
    }

    /** Duração em texto de corredor: "52:41" ou "1h47". */
    private static function duration(int $seconds): string
    {
        if ($seconds >= 3600) {
            return intdiv($seconds, 3600).'h'.str_pad((string) intdiv($seconds % 3600, 60), 2, '0', STR_PAD_LEFT);
        }

        return str_pad((string) intdiv($seconds, 60), 2, '0', STR_PAD_LEFT).':'.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT);
    }
}

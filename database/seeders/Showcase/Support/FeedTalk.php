<?php

namespace Database\Seeders\Showcase\Support;

use Database\Seeders\Showcase\ShowcaseRng;

/**
 * Comentários, respostas e enquetes do showcase (módulo Feed). Textos neutros quanto a gênero (quem comenta é
 * sorteado entre as personas), em pt-BR natural; a única exceção é `{obg}`, trocado por obrigado/obrigada.
 */
final class FeedTalk
{
    /** Comentários comuns por tipo de post (quando o modelo do post não traz comentários próprios). */
    private const BANKS = [
        'tip' => [
            'Salvei aqui pra testar.',
            'Boa dica! Estava precisando ouvir isso.',
            'Faz sentido demais, valeu por compartilhar.',
            'Também faço assim e funciona.',
            'Concordo em parte: no meu caso foi diferente, mas vale testar.',
            'Anotado! Vou aplicar no treino de quinta.',
            'Dica de ouro, tinha esquecido disso.',
            'Quem dera eu tivesse lido isso no começo.',
            'Mandou bem de explicar com simplicidade.',
            'Testei semana passada e senti diferença já no segundo treino.',
            'Vou mandar pro pessoal do meu grupo.',
            'Essa eu nunca tinha ouvido, vou pesquisar mais.',
        ],
        'help' => [
            'Passei por algo parecido. Dá uma segurada nos treinos por uns dias e vê como o corpo responde.',
            'Vale ouvir um fisioterapeuta, sério. Resolvi uma coisa assim em duas sessões.',
            'Já tentou reduzir o volume da semana em uns 20%? No meu caso foi a primeira coisa que ajudou.',
            'Descansa sem culpa. Dois dias parado não apagam meses de treino.',
            'Força aí! Nada que descanso e um bom acompanhamento não resolvam.',
            'Também tenho isso de vez em quando. Melhora com paciência.',
            'Se persistir, procura um médico do esporte. Não vale arriscar.',
            'Boa pergunta, também queria saber. Acompanhando por aqui.',
        ],
        'question' => [
            'Eu mudo bastante, depende do dia e do cansaço.',
            'Pra mim o que funciona é manter a regularidade, o resto é detalhe.',
            'Boa pergunta! Acompanhando pra ver as respostas.',
            'Testei duas semanas de cada jeito. No fim, o melhor foi o que coube na minha rotina.',
            'Não tem resposta certa, mas eu faço do jeito mais simples e funciona.',
            'Também fico na dúvida com isso. Anotando as dicas.',
            'Aqui é assim: testo, anoto e ajusto na semana seguinte.',
            'Depende do seu objetivo. Qual é a sua meta agora?',
        ],
        'gear' => [
            'Também uso e recomendo.',
            'Qual o preço, mais ou menos? Fiquei curioso.',
            'Estou de olho nisso há semanas. Como está o conforto?',
            'Combinação clássica 😄',
            'Isso aí é paixão, não dá pra negar.',
            'Boa escolha! Cuida bem que dura bastante.',
            'Eu demorei a investir, mas valeu cada centavo.',
        ],
        'food' => [
            'Que lindo! Já deu fome aqui.',
            'Receita, por favor 😋',
            'Também treinei hoje e meu café da manhã foi bem menos bonito que esse.',
            'Boa combinação! Vou copiar.',
            'Comida de campeão, sem dúvida.',
            'Isso que é recuperação bem feita.',
        ],
        'plain' => [
            'Tamo junto!',
            'Isso aí!',
            'É isso 💪',
            'Que dia bonito pra treinar!',
            'Boa, e ainda foi mesmo com sono, o que conta em dobro.',
            'Que vontade de sair correndo agora.',
            'Treino feito é treino ganho.',
            'Mesma vibe por aqui, hoje também fui cedo.',
            'Que máximo!',
            'Dia assim é o melhor tipo de treino.',
            'Concordo com cada palavra.',
            'Adorei! Dá vontade de aparecer junto no próximo.',
        ],
        'meetup' => [
            'Quero ir da próxima vez!',
            'Que turma boa!',
            'Perdi essa, mas na próxima eu apareço.',
            'Ótimo treino, gente. A foto ficou linda!',
            'Esses encontros fazem toda a diferença na rotina.',
            'Se marcarem, eu levo mais um amigo.',
            'Parece que foi demais. Vou ficar de olho nos próximos.',
        ],
        'rant' => [
            'Calma, né? Cada um tem seu ritmo e todo mundo começou de algum lugar.',
            'Não concordo. Corrida é pra todo mundo, independente do ritmo.',
            'Esse tom não ajuda ninguém. Dá pra discordar sem diminuir os outros.',
            'Respeito sua opinião, mas isso aí foi exagero.',
            'Já ouvi esse tipo de comentário quando comecei. Não é legal.',
            'Tem um ponto, mas o jeito de falar poderia ser outro.',
        ],
        'poll' => [
            'Votei! Curioso pra ver o resultado.',
            'Difícil escolher só uma opção 😅',
            'Estava esperando uma enquete assim!',
            'Votei na minha opção, mas entendo quem foi pela outra.',
            'Bom tema! Pelo visto a maioria pensa parecido.',
            'Gostei da pergunta, vai render conversa.',
            'Eu mudei de opinião duas vezes antes de votar.',
        ],
        'notice' => [
            'Valeu pelo aviso!',
            'Combinado, tudo certo por aqui.',
            'Comunidade boa é assim mesmo. Valeu, Cláudia!',
            'Boa iniciativa, ajuda a manter o clima legal.',
            'Lido e entendido. Bora treinar!',
        ],
    ];

    private const CONGRATS_OPEN = ['Parabéns', 'Que orgulho', 'Arrasou', 'Mandou muito bem', 'Que máximo', 'Sensacional', 'Show de bola', 'Uau', 'Isso aí', 'Merece demais'];

    private const CONGRATS_TAIL = [
        'Constância é isso 👏',
        'Foi muito bem treinado.',
        'Vai fundo que vem mais por aí.',
        'Inspiração pra quem está começando.',
        'Acompanho seu progresso desde o começo e é lindo de ver.',
        'Agora é comemorar com um café da manhã caprichado.',
        'O corpo responde a quem insiste.',
        'Que evolução!',
        'Já pode escolher a próxima prova 😄',
        'Isso aqui me deu ânimo pro treino de amanhã.',
    ];

    /** Respostas do autor do post, por tipo de comentário recebido (agradecimento serve para todos). */
    private const OWNER_REPLIES = [
        'thanks' => [
            '{obg}, {first}! Ajuda muito ler isso.',
            'Valeu, {first}! Vamos juntos na próxima.',
            'Hahaha é isso mesmo, {first}!',
            'Fico feliz que tenha gostado 🙌',
            '{obg} pela força, {first}!',
            '{obg} pelo carinho, {first} 😊',
            'Tamo junto, {first}!',
        ],
        'congrats' => [
            '{obg}, {first}! Foi na raça 😅',
            'Valeu, {first}! Agora é buscar a próxima.',
            '{obg}, {first}! Seu apoio ajuda demais.',
            'Nem acredito ainda, {first}. {obg}!',
        ],
        'advice' => [
            'Boa, {first}! Vou testar e conto como foi.',
            'Valeu pela dica, {first}, anotei aqui.',
            'Pode deixar que atualizo por aqui quando resolver!',
            'Faz sentido, {first}. Vou tentar essa semana.',
            '{obg}, {first}! Era exatamente o que eu precisava ouvir.',
        ],
        'meetup' => [
            'Combinado, {first}! Quando marcar o próximo eu aviso.',
            'Vai ser bom ter você junto, {first}!',
        ],
    ];

    private const FOLLOW_UPS = [
        'Valeu pela resposta 🙌',
        'Tamo junto!',
        'Fechado então!',
        'Show, fico no aguardo.',
        'Boa! Depois me conta como foi.',
    ];

    private const MEETUP_FOLLOW_UPS = ['Quando for, me avisa que vou junto.', 'Haha, bora marcar.'];

    private const AGREEMENTS = [
        'Concordo com você, {first}.',
        'Também acho!',
        'Exatamente isso.',
        'Boa observação, {first}.',
        'Mesma situação aqui.',
        'Verdade, já passei por isso.',
        'Isso mesmo, {first}. Eu faria igual.',
    ];

    /** Comentários com foto: tipo do post => [categoria da foto, textos]. */
    private const PHOTO_COMMENTS = [
        'gear' => ['shoes_gear', ['O meu é esse aqui, já passou dos 500 km e continua firme.', 'Olha o meu par de treino, já bem usado.', 'Tenho esse também, olha só como está depois de uns meses.']],
        'food' => ['food_healthy', ['O meu de hoje foi parecido, olha só.', 'Fiz uma versão dessa e ficou assim.']],
        'meetup' => ['event_meetup', ['Dia desses foi assim por aqui, a turma toda reunida.', 'Foto do nosso último encontro, tá aí a prova.']],
        'plain' => ['run_road', ['Meu treino de hoje foi neste mesmo clima, olha.', 'Bati essa foto na saída do treino, mesma vibe.']],
    ];

    /** Comentários sobre o conteúdo curto dos posts comuns. */
    public static function genericComment(ShowcaseRng $rng, string $kind, string $first): string
    {
        if (in_array($kind, ['pr', 'achievement', 'race_report'], true)) {
            $text = $rng->pick(self::CONGRATS_OPEN);
            $text .= $rng->chance(0.6) ? ', '.$first.'!' : '!';
            $tail = $rng->chance(0.75) ? ' '.$rng->pick(self::CONGRATS_TAIL) : '';

            return $text.$tail;
        }

        $bank = self::BANKS[$kind] ?? self::BANKS['plain'];
        $text = $rng->pick($bank);
        if ($rng->chance(0.12)) {
            $text = $first.', '.lcfirst($text);
        }
        if ($rng->chance(0.12) && ! str_contains($text, '😄') && preg_match('/[.!]$/u', $text) === 1) {
            $text .= ' '.$rng->pick(['👏', '🙌', '🔥', '😄', '💪']);
        }

        return $text;
    }

    public static function ownerReply(ShowcaseRng $rng, string $first, string $ownerGender, string $kind = 'plain'): string
    {
        $group = match ($kind) {
            'pr', 'achievement', 'race_report' => 'congrats',
            'help', 'question', 'tip', 'gear' => 'advice',
            'meetup' => 'meetup',
            default => 'thanks',
        };
        $text = $rng->chance(0.3) ? $rng->pick(self::OWNER_REPLIES['thanks']) : $rng->pick(self::OWNER_REPLIES[$group]);

        return strtr($text, ['{first}' => $first, '{obg}' => $ownerGender === 'female' ? 'Obrigada' : 'Obrigado']);
    }

    /** Respostas do autor de um post ríspido a quem discordou (tom defensivo, sem ofensa pesada). */
    public static function defensiveReply(ShowcaseRng $rng, string $first): string
    {
        return strtr($rng->pick([
            'Falei o que penso, {first}. Se incomodou, é um direito de quem lê.',
            'Opinião é opinião. Ninguém é obrigado a concordar.',
            'Não disse que ninguém pode treinar, só que cada coisa tem seu nome.',
            'Se fosse comigo, eu queria ouvir a verdade, {first}.',
            'Vocês levam tudo pro pessoal. Era só um desabafo.',
        ]), ['{first}' => $first]);
    }

    public static function followUp(ShowcaseRng $rng, string $kind = 'plain'): string
    {
        return $rng->pick($kind === 'meetup' ? [...self::FOLLOW_UPS, ...self::MEETUP_FOLLOW_UPS] : self::FOLLOW_UPS);
    }

    public static function agreement(ShowcaseRng $rng, string $first): string
    {
        return strtr($rng->pick(self::AGREEMENTS), ['{first}' => $first]);
    }

    /**
     * Categoria da foto e texto de um comentário com imagem para o tipo de post, ou null se o tipo não comporta.
     *
     * @return array{0: string, 1: string}|null
     */
    public static function photoComment(ShowcaseRng $rng, string $kind): ?array
    {
        $entry = self::PHOTO_COMMENTS[$kind] ?? null;
        if ($entry === null) {
            return null;
        }

        return [$entry[0], $rng->pick($entry[1])];
    }

    /**
     * Enquetes (posts do tipo poll). `author` é o slug; `days` = dias atrás da criação; `end` = null (sem prazo),
     * `['ago' => dias]` (encerrada) ou `['in' => dias]` (aberta, termina daqui a N dias).
     *
     * @return list<array<string, mixed>>
     */
    public static function polls(): array
    {
        return [
            [
                'author' => 'claudia.ribeiro', 'days' => 34, 'end' => null, 'mandatory' => true, 'multiple' => false, 'feed' => 'community',
                'title' => 'Você leu as regras da comunidade?',
                'description' => 'Confirmação rápida: as regras estão no aviso fixado da moderação. Respeito, apoio e nenhum conteúdo ofensivo. Responda para a gente saber que ficou claro.',
                'options' => ['Li e concordo' => 82, 'Li, mas tenho dúvidas' => 13, 'Ainda não li' => 5], 'turnout' => 0.92,
            ],
            [
                'author' => 'fernanda.bastos', 'days' => 24, 'end' => ['ago' => 17], 'mandatory' => false, 'multiple' => false, 'feed' => 'community',
                'title' => 'Qual o melhor horário pra correr?',
                'description' => 'Estou montando um treino aberto e quero ver onde a galera se encaixa.',
                'options' => ['Antes das 6h' => 16, 'Entre 6h e 8h' => 34, 'No almoço' => 8, 'No fim da tarde' => 28, 'À noite' => 14], 'turnout' => 0.9,
            ],
            [
                'author' => 'rafael.moreira', 'days' => 9, 'end' => ['in' => 4], 'mandatory' => false, 'multiple' => false, 'feed' => 'community',
                'title' => 'Tênis com placa de carbono vale o preço?',
                'description' => '',
                'options' => ['Vale, a diferença é real' => 20, 'Só pra quem faz prova' => 42, 'Não vale, é marketing' => 18, 'Nunca usei' => 20], 'turnout' => 0.85,
            ],
            [
                'author' => 'mariana.alves', 'days' => 6, 'end' => ['in' => 8], 'mandatory' => false, 'multiple' => false, 'feed' => 'personal',
                'title' => 'Música ou silêncio nos treinos?',
                'description' => 'Debate de domingo: com fone ou sem fone?',
                'options' => ['Música sempre' => 38, 'Podcast' => 16, 'Silêncio' => 32, 'Depende do dia' => 14], 'turnout' => 0.7,
            ],
            [
                'author' => 'lucas.pimentel', 'days' => 13, 'end' => null, 'mandatory' => false, 'multiple' => false, 'feed' => 'community', 'sport' => 'trail',
                'title' => 'Bastão de trilha: usa ou não usa?',
                'description' => 'Pergunta pra quem faz subida longa.',
                'options' => ['Uso sempre' => 20, 'Só em subida longa' => 45, 'Nunca usei' => 25, 'Tenho, mas deixo em casa' => 10], 'turnout' => 0.8,
            ],
            [
                'author' => 'camila.duarte', 'days' => 21, 'end' => ['ago' => 14], 'mandatory' => false, 'multiple' => false, 'feed' => 'community',
                'title' => 'Já desistiu de uma corrida no meio do caminho?',
                'description' => 'Pode ser sincero, aqui ninguém julga.',
                'options' => ['Várias vezes' => 34, 'Uma ou duas' => 40, 'Nunca desisti' => 26], 'turnout' => 0.9,
            ],
            [
                'author' => 'juliana.menezes', 'days' => 4, 'end' => ['in' => 20], 'mandatory' => false, 'multiple' => true, 'feed' => 'community',
                'title' => 'Quais provas vocês querem fazer em 2027?',
                'description' => 'Dá pra marcar mais de uma opção.',
                'options' => ['Uma meia maratona' => 30, 'Uma maratona' => 12, 'Uma prova de 10 km' => 34, 'Uma prova de trilha' => 14, 'Só 5 km, sem pressão' => 20], 'turnout' => 0.85,
            ],
            [
                'author' => 'thiago.cavalcanti', 'days' => 2, 'end' => ['in' => 5], 'mandatory' => false, 'multiple' => false, 'feed' => 'community', 'sport' => 'ciclismo',
                'title' => 'Pedal de sábado: qual horário?',
                'description' => 'Estou organizando a saída do fim de semana.',
                'options' => ['5h30' => 27, '6h30' => 45, 'Depois das 8h' => 28], 'turnout' => 0.8,
            ],
        ];
    }
}

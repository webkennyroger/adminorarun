<?php

namespace Database\Seeders\Showcase\Support;

use Database\Seeders\Showcase\ShowcaseRng;

/**
 * Textos do módulo Activities (pt-BR): títulos, descrições, comentários e respostas. Só listas próprias e o gerador
 * determinístico (nada de faker, que não existe em produção).
 */
final class ActivitiesTexts
{
    public const WEEKDAYS = [1 => 'segunda', 2 => 'terça', 3 => 'quarta', 4 => 'quinta', 5 => 'sexta', 6 => 'sábado', 7 => 'domingo'];

    private const TITLES = [
        'easy' => ['Rodagem leve', 'Corrida leve', 'Trote tranquilo', 'Rodagem de base', 'Treino fácil', 'Rodagem em ritmo confortável', 'Corridinha de {dow}', 'Rodagem de {dow}', 'Rodagem + soltura', 'Corrida de {dow}', 'Rodagem solta'],
        'easy_morning' => ['Corrida antes do trabalho', 'Rodagem antes do expediente', 'Corrida de madrugada antes da correria'],
        'easy_noon' => ['Corrida na hora do almoço', 'Rodagem de almoço', 'Corridinha no intervalo'],
        'easy_night' => ['Corrida noturna', 'Corrida depois do trabalho', 'Rodagem à noite', 'Corrida para espairecer depois do expediente'],
        'recovery' => ['Rodagem de recuperação', 'Regenerativo', 'Soltando as pernas', 'Trote de recuperação', 'Corrida bem leve pós-longão', 'Regenerativo de {dow}'],
        'tempo' => ['Tempo run de {km} km', 'Treino de ritmo', 'Ritmo de prova', 'Tempo run', 'Ritmo forte', 'Treino de limiar', 'Rodagem com bloco de ritmo'],
        'intervals' => ['Intervalado {n}x{w}', 'Tiros {n}x{w}', 'Treino de tiros {n}x{w}', '{n}x{w} com trote de recuperação', 'Intervalado de {dow}: {n}x{w}'],
        'progressive' => ['Progressivo de {km} km', 'Rodagem progressiva', 'Progressivo', 'Rodagem com final forte'],
        'fartlek' => ['Fartlek', 'Fartlek no parque', 'Fartlek de {dow}', 'Fartlek {n} tiros'],
        'long' => ['Longão de {dow}', 'Longão de {km} km', 'Treino longo', 'Longão', 'Longão do fim de semana'],
        'long_group' => ['Longão com a galera', 'Longão em grupo', 'Treino longo com a turma'],
        'easy_group' => ['Rodagem com a turma', 'Corrida em dupla', 'Treino com o pessoal', 'Rodagem com a galera de {dow}'],
        'trail' => ['Trilha matinal', 'Trail com subida', 'Trail run', 'Treino de subidas', 'Morro acima', 'Trail de {dow}', 'Trilha com muita subida'],
        'trail_long' => ['Longão na trilha', 'Trail longo', 'Trilhão de {dow}', 'Trail de {km} km'],
        'hike' => ['Trilha {at}', 'Caminhada na trilha', 'Trilha de {dow}'],
        'walk' => ['Caminhada matinal', 'Caminhada leve', 'Caminhada de {dow}', 'Passeio ativo', 'Caminhada de fim de tarde', 'Caminhada antes do trabalho', 'Caminhada com o cachorro', 'Meus passos de hoje'],
        'walk_fast' => ['Caminhada rápida', 'Caminhada em ritmo forte', 'Caminhada com pique'],
        'walk_long' => ['Caminhada longa de {dow}', 'Caminhadão', 'Caminhada de {km} km'],
        'walk_group' => ['Caminhada com as amigas', 'Caminhada com a turma', 'Caminhada em grupo'],
        'bike' => ['Pedal leve', 'Pedal da manhã', 'Pedal de {dow}', 'Pedal tranquilo', 'Giro de bike', 'Pedal de recuperação'],
        'bike_ritmo' => ['Pedal de ritmo', 'Treino de cadência', 'Pedal forte', 'Pedal com blocos de esforço'],
        'bike_long' => ['Longão de bike', 'Pedal longo de {dow}', 'Pedal de {km} km', 'Pedalão de {dow}'],
        'bike_group' => ['Pedal com o pessoal', 'Pedal em grupo', 'Pedal de {dow} com a turma'],
        'treadmill' => ['Esteira na academia', 'Esteira - rodagem', 'Esteira (chuva hoje)', 'Esteira leve', 'Esteira com inclinação'],
        'gym' => ['Treino de força', 'Musculação - pernas', 'Musculação - superiores', 'Fortalecimento + core', 'Treino A - inferiores', 'Academia de {dow}', 'Força para corredores'],
    ];

    private const DESCRIPTIONS = [
        'easy' => [
            'Rodagem tranquila, só para soltar as pernas.',
            'Acordei sem vontade nenhuma, mas depois dos primeiros 2 km o corpo agradeceu.',
            'Ritmo de papo, dava para conversar o tempo todo.',
            'Dia de manter a constância. Missão cumprida ✅',
            'Pernas pesadas hoje, mas fui até o fim.',
            'Garoou um pouco no meio, até que foi gostoso.',
            'Calor de rachar, tive que parar duas vezes para beber água.',
            'Primeiro treino depois de uma semana corrida no trabalho. Foi bom voltar.',
            'Testando o tênis novo. Confortável até agora!',
            'Frio gostoso, dava vontade de continuar.',
            'Sem relógio olhando para o ritmo, só curtindo.',
            'Corri ouvindo um podcast e nem vi o tempo passar.',
        ],
        'easy_beginner' => [
            'Alternei 4 min correndo e 1 min andando, como o plano pede.',
            'Consegui correr 10 minutos sem parar! Pode parecer pouco, mas para mim foi muito.',
            'Fui devagarzinho, o importante é não desistir.',
            'Deu vontade de parar no km 2, mas segurei e terminei.',
            'Hoje foi mais fácil que ontem. Evolução!',
            'Cansei, mas fiquei feliz de ter saído de casa.',
        ],
        'recovery' => ['Perna ainda pesada do longão, então foi só para circular o sangue.', 'Trote curtinho, de recuperação mesmo.', 'Dia de baixa intensidade. Descanso ativo.'],
        'tempo' => [
            'Bloco de ritmo mais firme do que eu esperava. Fechei nos números do plano.',
            'Quebrou no último quilômetro, mas segurei o pace.',
            'Aquecimento, bloco forte e desaquecimento. Treino redondo.',
            'Dia bom de perna. O ritmo de prova está ficando mais natural.',
        ],
        'progressive' => ['Comecei bem solto e fui apertando a cada quilômetro. Terminei forte.', 'Progressivo é meu treino preferido, o final sempre dá aquela sensação boa.'],
        'intervals' => [
            'Tiros mais fortes que o planejado, as últimas repetições foram de matar.',
            'Segui a planilha à risca, com trote de recuperação entre os tiros.',
            'Pista cheia hoje, tive que desviar um pouco, mas o treino saiu.',
            'Intervalado dói, mas é o que faz a gente ficar mais rápido.',
            'Os primeiros tiros saíram leves; os últimos, só no coração.',
        ],
        'fartlek' => ['Fartlek no improviso: acelerava até o próximo poste e voltava a trotar.', 'Treino divertido, a variação de ritmo faz o tempo passar rápido.'],
        'long' => [
            'Longão feito! Os últimos 3 km foram bem sofridos, mas fechei firme.',
            'Hidratação a cada 5 km e um gel perto da metade. Funcionou direitinho.',
            'Terminei cansado e feliz. Café da manhã merecido ☕',
            'Treino longo é o que mais me ensina sobre paciência.',
            'Saí cedo para pegar a sombra e foi a decisão certa.',
            'Passei dos 15 km e ainda tinha pernas. Evolução real!',
        ],
        'group' => [
            'Com companhia o tempo passa muito mais rápido!',
            'Treino em dupla rende demais, um puxa o outro.',
            'Parada para a foto de sempre, depois café com pão de queijo 😄',
            'Combinamos o ritmo pelo mais lento e foi perfeito.',
        ],
        'race' => [
            'Prova linda, clima ótimo e a galera animada. Medalha no peito 🏅',
            'Melhor tempo da vida! Treino valeu cada madrugada.',
            'Larguei mais forte do que devia e paguei no final, mas cruzei a linha de chegada sorrindo.',
            'Emoção de largada não tem preço. Já estou de olho na próxima.',
            'Foi sofrido, mas terminar já é vitória. 🏅',
        ],
        'trail' => [
            'Subida de arrasar, mas a vista lá em cima compensou tudo.',
            'Chão molhado e barro, atenção redobrada nas descidas.',
            'Trilha vazia e silêncio total. Terapia pura.',
            'Cruzei com um bando de micos no caminho 🐒',
            'Subi caminhando nas partes mais íngremes, como manda o manual.',
            'Descida técnica, concentração total nas pedras soltas.',
        ],
        'walk' => [
            'Caminhada com o cachorro, ele puxou o tempo todo 😄',
            'Meta dos 10 mil passos batida antes do almoço!',
            'Bom dia! Já vi o sol nascer hoje.',
            'Dia bonito demais para ficar em casa.',
            'Fui devagar, aproveitando para colocar os pensamentos em ordem.',
            'Passei na padaria na volta, ninguém é de ferro 🥐',
            'Caminhar antes do trabalho muda o humor do dia inteiro.',
        ],
        'bike' => [
            'Vento contra na volta, mas valeu o pedal.',
            'Pedal tranquilo com o grupo, parada para o café no meio do caminho ☕',
            'Furou o pneu e perdi uns 10 minutos trocando a câmara.',
            'Cadência firme, mantive uns 90 rpm na maior parte.',
            'Estrada liberada cedinho, é um luxo.',
            'Sol forte, queimei os braços mesmo com protetor.',
            'Subidinha chata no final, mas dá para encarar.',
        ],
        'treadmill' => ['Chuva forte lá fora, então fui para a esteira.', 'Esteira com 1% de inclinação para simular a rua.', 'Esteira é chata, mas é o que tem hoje. Missão cumprida.'],
        'gym' => ['Treino de força é inegociável para quem corre.', 'Agachamento, afundo e prancha. As pernas amanhã vão cobrar.', 'Dia de academia: foco em estabilidade e core.', 'Descendo a lenha no leg press e sentindo que está valendo.'],
    ];

    private const PRAISE = [
        'Boa! 🔥', 'Mandou bem demais!', 'Que ritmo, parabéns!', 'Show! 👏', 'Arrasou!', 'Consistência é tudo, parabéns!', 'Top demais 💪',
        'Isso aí, bora!', 'Que treino bonito!', 'Orgulho de acompanhar sua evolução', 'Muito bom!', 'Inspiração pura 🙌', 'Voando, hein?!',
        'Bela corrida!', 'Boa, continua assim!', 'Parabéns pela dedicação!', '👏👏👏', 'Tá ficando forte, hein', 'Que máquina!', 'Maravilha!',
        'Gostei demais', 'Bora que bora!', 'Esse pace tá lindo', 'Tá voando mesmo, hein 😮', 'Parabéns!!', 'Que energia boa 💛', 'Já estou com preguiça só de ler 😂',
    ];

    private const PRAISE_BY_TYPE = [
        'race' => ['Parabéns pela prova! 🏅', 'Medalha merecida!!', 'Que tempo incrível, parabéns!', 'Orgulho! Foi sofrido, mas valeu, né?', 'Arrasou na prova!', 'Que prova linda, parabéns!'],
        'long' => ['Longão pesado, hein? Boa!', 'Respeito por essa distância!', 'Que disciplina, longão nesse horário...', 'Impressionante essa distância!', 'Isso que é constância, parabéns'],
        'intervals' => ['Tiros assim eu só olho de longe 😅', 'Que intervalado forte!', 'Esse treino é de respeito, hein', 'Parabéns pela coragem de fazer tiro!'],
        'tempo' => ['Ritmo firme demais!', 'Que bloco de ritmo bonito', 'Tá afiado!'],
        'trail' => ['Que subida! Respeito demais', 'Trilha é outro nível, parabéns', 'Quanta elevação, hein! 🏔️', 'Que cenário!'],
        'bike' => ['Que pedal! 🚴', 'Pernas de aço!', 'Boa velocidade média, parabéns', 'Pedal bonito demais', 'Que distância, hein! 🚴‍♂️'],
        'walk' => ['Caminhar faz bem demais, parabéns!', 'Constância é o segredo 👏', 'Que bom ver você ativa assim!', 'Boa, cada passo conta!'],
        'photo' => ['Que foto linda!', 'Cenário perfeito', 'Que visual!', 'Foto top!', 'Que lugar lindo, hein', 'Amei a foto 😍'],
        'beginner' => ['Cada dia melhor, continua!', 'Que orgulho da sua evolução!', 'Você está indo muito bem, não para!', 'Começo difícil, mas a recompensa vem 💪'],
        'group' => ['Que turma boa! 😄', 'Treino em grupo é outra coisa, né?', 'Bora marcar o próximo!', 'Quero ir na próxima também!'],
        'morning' => ['Acordar cedo assim é para poucos, parabéns!', 'Já acabou o treino e eu ainda nem levantei 😂', 'Que disposição de madrugada!'],
    ];

    /** Pergunta do comentário => possíveis respostas do autor. `{hour}` vira a hora típica do treino. */
    private const QUESTIONS = [
        ['Qual tênis você está usando?', ['Estou de Pegasus, tem me servido bem!', 'Esse é o meu de rodagem, já tem uns 400 km 😅', 'É um tênis de treino mais amortecido, depois te passo o modelo.']],
        ['Esse trajeto é perto de onde? Quero conhecer', ['Começa pelo portão principal, é só seguir a pista!', 'Fica no começo do parque, bem fácil de achar. Bora marcar!', 'É bem central, vale a pena. Te mando a localização.']],
        ['Como foi a hidratação?', ['Levei o cinto com 500 ml e foi suficiente.', 'Parei em dois bebedouros pelo caminho.', 'Levei uma garrafinha na mão, o calor pediu.']],
        ['Vai correr amanhã também?', ['Amanhã é descanso, o corpo pede 😂', 'Vou sim, rodagem leve!', 'Depende de como as pernas acordarem.']],
        ['Que horas você sai para treinar?', ['Saio por volta das {hour}h, antes do movimento.', 'Cedinho, umas {hour}h.', 'Fico entre {hour}h e uma e pouco, depende do dia.']],
        ['Me chama na próxima! Quero treinar junto', ['Combinado! Te aviso por mensagem 😉', 'Bora! Fim de semana fica bom?', 'Fechado, vai ser divertido!']],
        ['Como está o corpo depois desse treino?', ['Cansado, mas bem. Amanhã a gente vê 😅', 'Só um pouco de dor na panturrilha, nada grave.', 'Tranquilo, alonguei bastante depois.']],
        ['Quanto tempo de descanso entre os tiros?', ['Dois minutos de trote bem leve.', 'Fiz 1 min de trote e já partia de novo.', 'Dependia da série, nas últimas dei um pouco mais.']],
        ['Usa algum gel durante o longão?', ['Um gel perto da metade, mais água.', 'Só água mesmo, até 15 km eu aguento.', 'Levo um de carboidrato e tomo no km 10.']],
    ];

    private const BIKE_QUESTIONS = [
        ['Pegou vento contra na volta?', ['Demais! Os últimos 10 km foram só força de vontade.', 'Pegou, sim, mas valeu o treino de força 😅']],
        ['Qual a pressão que você usa nos pneus?', ['Uns 95 libras na frente e 100 atrás.', 'Calibro em 90 e funciona bem para esse piso.']],
        ['Vai ter pedal no fim de semana?', ['Sábado cedinho, se quiser vir junto!', 'Domingo, saída às 6h. Aparece!']],
    ];

    private const AUTHOR_REPLIES = [
        'Valeu! 🙌', 'Valeu pelo apoio!', 'Haha, foi sofrido, mas saiu', 'Tamo junto! 🔥', 'Valeu demais, isso motiva', 'Brigadão!', 'Valeu, bora pra próxima!', 'Fico feliz que gostou 😄', 'Vamos que vamos!',
    ];

    private const AUTHOR_REPLIES_FEMALE = ['Obrigada!! 😊', 'Obrigada pela força! 💛', 'Obrigada, vamo que vamo! 💪', 'Ai, valeu demais 💛'];

    private const AUTHOR_REPLIES_MALE = ['Obrigado!! 😊', 'Obrigado pela força!', 'Obrigado, vamo que vamo! 💪'];

    private const FOLLOW_UPS = ['Combinado! 👍', 'Show, valeu!', 'Até lá então 😄', 'Fechou!', 'Beleza, obrigado!', 'Perfeito, valeu pela dica!', '👏'];

    /** Título do treino. `$vars`: dow, km, n, at. */
    public static function title(ShowcaseRng $rng, string $key, array $vars): string
    {
        $title = $rng->pick(self::TITLES[$key]);

        return self::fill($title, $vars);
    }

    /** Se o título já nomeia o lugar? Para o chamador decidir se acrescenta o sufixo. */
    public static function description(ShowcaseRng $rng, string $key): string
    {
        return $rng->pick(self::DESCRIPTIONS[$key]);
    }

    /**
     * Comentário de um seguidor: `[texto, respostas possíveis do autor]` (respostas vazias = elogio simples).
     *
     * @param  list<string>  $tags  contexto do treino (race, long, intervals, tempo, trail, bike, walk, photo, beginner, group, morning)
     * @return array{0: string, 1: list<string>}
     */
    public static function comment(ShowcaseRng $rng, array $tags, string $at, bool $bike, string $hour): array
    {
        $roll = $rng->float(0, 1, 4);

        if ($roll < 0.13) {
            [$question, $answers] = $rng->pick($bike ? [...self::BIKE_QUESTIONS, ...self::QUESTIONS] : self::QUESTIONS);

            return [$question, array_map(fn (string $a) => str_replace('{hour}', $hour, $a), $answers)];
        }

        if ($roll < 0.2 && $at !== '') {
            return [$rng->pick(['Saudade de correr '.$at.'!', 'Adoro esse lugar, bom demais', 'Quero voltar a treinar '.$at.' logo', 'Esse percurso é lindo demais']), []];
        }

        if ($roll < 0.7) {
            $pool = [];
            foreach ($tags as $tag) {
                foreach (self::PRAISE_BY_TYPE[$tag] ?? [] as $text) {
                    $pool[] = $text;
                }
            }
            if ($pool !== []) {
                return [$rng->pick($pool), []];
            }
        }

        return [$rng->pick(self::PRAISE), []];
    }

    public static function authorReply(ShowcaseRng $rng, string $gender): string
    {
        $pool = [...self::AUTHOR_REPLIES, ...($gender === 'female' ? self::AUTHOR_REPLIES_FEMALE : self::AUTHOR_REPLIES_MALE)];

        return $rng->pick($pool);
    }

    public static function followUp(ShowcaseRng $rng): string
    {
        return $rng->pick(self::FOLLOW_UPS);
    }

    /** @param  array<string, string|int>  $vars */
    private static function fill(string $text, array $vars): string
    {
        foreach ($vars as $key => $value) {
            $text = str_replace('{'.$key.'}', (string) $value, $text);
        }

        return $text;
    }
}

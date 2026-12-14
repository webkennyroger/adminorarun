<?php

namespace Database\Seeders\Showcase\Support;

/**
 * Textos dos posts do showcase (módulo Feed). Dados puros, em pt-BR natural; os `{tokens}` são trocados pelo módulo
 * com os dados da persona (cidade, meta, ritmo, tempos coerentes com o nível dela).
 *
 * Cada modelo é `[tipo, categoria da foto|null, texto, opções]`; as opções são `title`, `tag` (o texto marca outra
 * pessoa em `{tag}`), `g` (`f`/`m`: só para esse gênero) e `c` (comentários específicos para esse post).
 * Tipos: plain, tip, help, question, achievement, pr, race_report, gear, food, meetup.
 *
 * Tokens: {city} {goal} {pace} {t5k} {t10k} {t21k} {long} {km} {km4} {i1k} {kmh} {tag}.
 */
final class FeedCorpus
{
    /**
     * @param  array<string, mixed>  $opts
     * @return array{kind: string, photo: ?string, text: string, title: ?string, tag: bool, g: ?string, c: list<string>}
     */
    private static function e(string $kind, ?string $photo, string $text, array $opts = []): array
    {
        return [
            'kind' => $kind,
            'photo' => $photo,
            'text' => $text,
            'title' => $opts['title'] ?? null,
            'tag' => $opts['tag'] ?? false,
            'g' => $opts['g'] ?? null,
            'c' => $opts['c'] ?? [],
        ];
    }

    /**
     * Piscinas de modelos por grupo: any (qualquer esporte), run, run_beginner, run_mid, run_adv, cycling, trail, walk,
     * influencer.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public static function pools(): array
    {
        return [
            'any' => self::anyPool(),
            'run' => self::runPool(),
            'run_beginner' => self::beginnerPool(),
            'run_mid' => self::midPool(),
            'run_adv' => self::advancedPool(),
            'cycling' => self::cyclingPool(),
            'trail' => self::trailPool(),
            'walk' => self::walkPool(),
            'influencer' => self::influencerPool(),
        ];
    }

    /**
     * Posts com função especial, em ordem fixa (a persona dona de cada um é decidida no módulo).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function specials(): array
    {
        return [
            // Avisos oficiais da moderadora.
            'notice_welcome' => self::e('notice', null, 'Bem-vindas e bem-vindos à comunidade Ora Run! O combinado aqui é simples: respeito, apoio e nenhuma comparação de ritmo entre quem está começando e quem corre há anos. Viu algo que passou do limite? Use a opção Denunciar no menu do post que a gente analisa. Bons treinos a todos!', ['title' => 'Aviso da moderação: regras da comunidade']),
            'notice_photos' => self::e('notice', null, 'Lembrete rápido sobre fotos de prova: antes de publicar, confira se aparecem pessoas que talvez não queiram a imagem na internet, principalmente crianças. Na dúvida, corte ou escolha outra foto. Obrigada por cuidar da comunidade!', ['title' => 'Lembrete sobre fotos de provas']),
            // Conteúdo ríspido (leve) que serve de alvo para denúncias.
            'rant_pace' => self::e('rant', null, 'Sinceramente? Pace acima de 6:00 por km não é corrida, é caminhada acelerada. Tem gente postando treino de 3 km a 8:00 e querendo aplauso, e o feed fica poluído com isso. Respeito esforço, mas vamos chamar as coisas pelo nome.', [
                'c' => [
                    'Calma, né? Todo mundo começou de algum lugar, inclusive você.',
                    'Esse tom não ajuda ninguém. Dá pra discordar sem diminuir o treino dos outros.',
                    'Eu corro a 4:50 e acho essa opinião exagerada. Quem vai pra rua já está na frente de quem ficou no sofá.',
                    'Tem um ponto sobre cada um ter seu ritmo, mas o jeito de falar foi desnecessário.',
                    'Aqui o aviso da moderação pede respeito. Releia, por favor.',
                ],
            ]),
            'rant_bike' => self::e('rant', null, 'Cansei de ciclista sem noção na ciclovia de {city}. Passa a 40 km/h entre pedestre e corredor e ainda reclama quando alguém atravessa. Essa gente devia perder o direito de usar o espaço, só atrapalha todo mundo.', [
                'c' => [
                    'Generalizar não resolve. Tem ciclista educado e corredor que ocupa a pista toda, os dois lados erram.',
                    'Concordo que tem gente irresponsável, mas falar que devem perder o direito de usar o espaço é demais.',
                    'Eu pedalo todo fim de semana e aviso sempre que vou passar. Não coloca todo mundo no mesmo saco.',
                    'O problema é a falta de sinalização, não os ciclistas. Reclama com a prefeitura.',
                ],
            ]),
            // Posts antigos da conta banida.
            'banned_1' => self::e('rant', null, 'A organização da prova de domingo foi uma vergonha: largada atrasada, sem água no km 7 e medalha de plástico. Quem paga inscrição pra isso é otário, e vou dizer isso a quem quiser ouvir.', ['title' => 'Prova de domingo']),
            'banned_2' => self::e('rant', null, "Interessante como todo mundo aqui só quer 'comunidade acolhedora'. Acolhedor é eu poder dizer o que penso sem receber sermão de moderador. Quem não gostou, pode me deixar de seguir."),
            // Conta suspensa.
            'suspended_1' => self::e('plain', 'walking', 'Voltei a caminhar hoje depois de duas semanas parada. Devagar e sempre, 4 km no parque e o corpo agradecendo.'),
            // Conta nova.
            'newbie' => self::e('help', null, 'Oi, pessoal! Sou nova por aqui e comecei a correr semana passada (muito mal, rs). Alguma dica pra quem está começando do zero? Tenho medo de exagerar e me machucar logo no início.', [
                'title' => 'Cheguei agora!',
                'c' => [
                    'Bem-vinda! O segredo é alternar: 1 minuto correndo, 2 andando. Vai aumentando devagar.',
                    'Seja muito bem-vinda! Corre devagar, de verdade devagar, e não se compara com ninguém.',
                    'Bem-vinda à comunidade! Qualquer dúvida é só chamar por aqui, a galera é gente boa.',
                    'Dica de ouro: tênis confortável e três treinos por semana, nada além disso no começo.',
                    'Aqui ninguém julga! Começa com 20 minutos e sem meta de ritmo. A constância vem primeiro.',
                ],
            ]),
            // Diário privado do ciclista de perfil fechado.
            'private_1' => self::e('plain', null, 'Diário de treino: subi a serra hoje em 1h41. Ainda longe da meta de 1h30, mas já cortei 4 minutos desde junho. A perna doeu na parte final, vou reforçar a musculação.'),
            'private_2' => self::e('plain', null, 'Pedal de recuperação de 40 km a 24 km/h. Quem pedala forte todo dia não evolui, só se cansa. Aprendi isso do jeito mais difícil.'),
            'private_3' => self::e('plain', null, 'Troquei a corrente e as pastilhas hoje. Gastei mais do que queria, mas a bike voltou a ficar silenciosa. Próximo passo: testar a subida de novo no domingo.'),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function anyPool(): array
    {
        return [
            self::e('plain', 'scenery_sunrise', 'Acordar às 5h30 dói, mas o céu de hoje valeu cada minuto de sono perdido ☀️'),
            self::e('question', null, 'Pergunta pro grupo: vocês treinam em jejum ou comem alguma coisa antes? Já testei de tudo e ainda não sei o que funciona melhor pra mim.', [
                'c' => [
                    'Eu como uma banana e tomo café. Em jejum, depois dos 40 minutos eu já começo a derreter.',
                    'Depende da duração! Até 1h vou em jejum tranquilo, acima disso preciso de carboidrato antes.',
                    'Jejum só no treino leve de segunda. No resto, torrada com mel e vai.',
                    'Testa duas semanas de cada jeito e anota como se sentiu. Foi o que me ajudou a decidir.',
                ],
            ]),
            self::e('tip', null, 'Dica que ninguém dá: pese-se antes e depois do treino longo. Cada quilo perdido é um litro de líquido que devia ter sido reposto. Mudou meu jeito de me hidratar.', [
                'title' => 'Hidratação de verdade',
                'c' => [
                    'Nunca tinha pensado nisso, vou testar no longão de domingo.',
                    'Faz todo sentido. No calor eu perdia quase 1,5 kg e achava que estava bem hidratado.',
                    'Boa! A nutricionista me ensinou isso: repor uns 150% do que perdeu nas horas seguintes.',
                ],
            ]),
            self::e('help', null, 'Gente, faz duas semanas que não consigo manter a rotina de treino por causa do trabalho. Como vocês fazem pra não perder o ritmo quando a vida aperta?', [
                'c' => [
                    'Treino curto é melhor que nenhum treino. 20 minutos já mantêm o hábito vivo.',
                    'Deixo a roupa separada na noite anterior. Parece bobagem, mas me tira da cama.',
                    'Marca na agenda como se fosse reunião. O que não está na agenda não acontece.',
                    'Eu troco o dia, mas nunca pulo a semana inteira. Perdi um treino? Faço dois dias depois.',
                ],
            ]),
            self::e('food', 'food_healthy', 'Café da manhã pós-treino de hoje: ovo mexido, mamão e um pão integral. Simples e resolve 🍳'),
            self::e('food', 'food_healthy', 'Marmita da semana pronta! Frango desfiado, arroz com lentilha e muito legume. Domingo de preparo é domingo bem investido.'),
            self::e('gear', 'shoes_gear', 'Troquei de tênis depois de uns 700 km e o joelho agradeceu na hora. Se o seu passou dos 600 km, fica a dica.', [
                'c' => [
                    'Eu uso um app pra contar os quilômetros do tênis, ajuda a não esquecer.',
                    '700 km é pouco, o meu aguentou 900 e depois paguei com dor na canela. Nunca mais.',
                    'Qual modelo você pegou? Tô procurando um com mais amortecimento.',
                ],
            ]),
            self::e('plain', null, 'Segunda-feira. Treino feito antes do expediente começar. Hoje ninguém me segura 💪'),
            self::e('plain', null, 'Choveu a madrugada inteira e eu fui assim mesmo. Poça, lama e a sensação de ter vencido o sofá.'),
            self::e('tip', null, 'Semana passada dormi 5 horas por noite e meus treinos desabaram. Essa semana voltei às 7h30 de sono e o corpo respondeu na hora. Sono também é treino.', ['title' => 'Sono também é treino']),
            self::e('question', null, 'Alguém aqui usa relógio com GPS ou só o celular mesmo? Estou na dúvida se vale o investimento.', [
                'c' => [
                    'Celular no braço me serve até hoje. Relógio só vale se você gosta de ver dados em tempo real.',
                    'Comprei um relógio básico ano passado e foi o melhor custo-benefício. A bateria dura bem.',
                    'Se faz treino longo ou trilha, o relógio poupa a bateria do celular e é mais prático.',
                ],
            ]),
            self::e('achievement', null, 'Completei 30 dias seguidos treinando pelo menos 20 minutos por dia. Não foi sobre ritmo, foi sobre aparecer. Orgulho 🥹'),
            self::e('plain', null, 'Domingo de treino e almoço em família. Combinação perfeita.'),
            self::e('tip', null, 'Dez minutos de mobilidade antes de treinar. Desde que comecei a fazer, parei de sentir aquela rigidez nos primeiros quilômetros.', ['title' => 'Aquecimento não é perda de tempo']),
            self::e('meetup', 'event_meetup', 'Treino de domingo em dupla com {tag}. Conversa fiada, café depois e a sensação de que a semana começa bem ☕', ['tag' => true]),
            self::e('meetup', 'run_group', 'Sábado de treino com {tag} e mais gente da turma. Cada um no seu ritmo, mas todo mundo no mesmo café depois.', ['tag' => true]),
            self::e('plain', null, 'Hoje saí pra treinar com {tag}, que me arrastou da cama às 6h. Dívida de gratidão (e de café).', ['tag' => true]),
            self::e('question', null, 'Vocês treinam ouvindo música ou preferem o silêncio? Descobri que sem fone eu escuto a respiração e consigo ajustar melhor o ritmo.', [
                'c' => [
                    'Música no começo, silêncio no fim. Quando cansa, o fone atrapalha mais que ajuda.',
                    'Podcast! Treino longo passa voando quando o assunto é bom.',
                    'Sem fone na rua, por segurança. Em esteira aí sim, música alta.',
                ],
            ]),
            self::e('plain', null, 'Quem mais já esqueceu a garrafa de água e se arrependeu no meio do treino? Levanta a mão 🙋'),
            self::e('plain', 'scenery_sunrise', '{city} amanhece diferente quando a gente sai cedo. Nenhuma foto faz justiça, mas tentei.'),
            self::e('help', null, 'Estou com bolha no pé de novo. Já troquei a meia, já passei vaselina... alguém tem alguma dica que funcione de verdade?', [
                'c' => [
                    'Meia sem costura fez toda a diferença pra mim. Procura as de tecido técnico, não de algodão.',
                    'Vaselina nos dedos e no calcanhar antes de sair. E confere se o tênis não está folgado: o pé deslizando causa bolha.',
                    'Fita micropore nos pontos de atrito é um truque velho que ainda funciona.',
                ],
            ]),
            self::e('plain', null, 'Dia de descanso também é dia de treino. Treino de ficar quieto. Estou aprendendo, juro.'),
            self::e('tip', null, 'Alongar depois, não antes. Parei de alongar a frio antes do treino e minha panturrilha parou de reclamar.'),
            self::e('meetup', 'event_meetup', 'Quem vem no treino coletivo de sábado? Saída às 6h30 da praça, ritmo confortável pra todo mundo e café da manhã depois.', [
                'c' => [
                    'Eu vou! Posso levar uma amiga que está começando?',
                    'Conta comigo, só preciso lembrar de dormir cedo na sexta.',
                    'Perdi o último por causa do trabalho. Dessa vez eu vou.',
                ],
            ]),
            self::e('food', 'food_healthy', 'Descobri que banana com pasta de amendoim 40 minutos antes do treino me dá energia sem pesar. Alguém mais já testou?'),
            self::e('question', null, 'Quantos dias por semana vocês treinam? Estou em 4 e às vezes acho que é demais, às vezes acho pouco.', [
                'c' => [
                    'Três pra mim, dois fortes e um leve. Mais que isso e eu começo a ter dor.',
                    'Cinco, mas um deles é só caminhada de recuperação. Conta como treino?',
                    'Depende da fase. Perto de prova eu subo, depois dou uma semana de folga.',
                    'Quatro é um bom número. Se a recuperação está em dia, continua.',
                ],
            ]),
            self::e('plain', null, 'Aquele dia em que o treino não rende, a gente faz mesmo assim e termina agradecendo por ter ido.'),
            self::e('plain', null, 'Treino de hoje foi um desastre. Perna pesada, cabeça longe, vento contra. Mas registrei no app porque regularidade é o que conta, não o dia bom.'),
            self::e('tip', null, 'Se você está começando e sente dor de cabeça depois do treino, a causa mais provável é falta de água ou de comida. Já passei por isso e resolveu com um copo de água antes e um lanche leve depois.'),
            self::e('plain', 'stretching_recovery', 'Hoje foi dia de rolinho de espuma e alongamento. A tal da recuperação ativa, que eu levava na brincadeira, está me salvando.'),
            self::e('plain', 'gym_strength', 'Musculação duas vezes por semana mudou meu treino. Menos dor, mais firmeza. Quem ainda acha que musculação atrapalha, vem conversar.'),
            self::e('plain', 'gym_strength', 'Dia de perna na academia. Amanhã eu sei que vou descer escada de lado 😅'),
            self::e('plain', null, 'Alguém mais tem aquela música que só toca quando você chega no último quilômetro e dá um gás extra? A minha acabou de tocar.'),
            self::e('achievement', null, 'Primeira vez que treino cinco dias na semana sem dor nenhuma. O corpo finalmente está aprendendo.'),
            self::e('help', null, 'Preciso de dica de playlist pra treino longo! Cansei das mesmas músicas e estou ficando sem repertório.', [
                'c' => [
                    'Procura as playlists de treino com batida constante, entre 160 e 170 batidas por minuto. Ajudam a manter o passo.',
                    'Eu monto uma por fase: aquecimento calmo, meio animado, final com as que me emocionam.',
                    'Podcast de história é minha salvação nos longões. Esqueci até que estava correndo.',
                ],
            ]),
            self::e('plain', 'scenery_sunrise', 'Sol nascendo e eu aqui, treino feito e café na mão. A cidade ainda nem acordou.'),
            self::e('food', 'food_healthy', 'Tapioca com ovo e abacate depois do treino de hoje. Quem inventou o fim de semana livre pra comer bem merece uma estátua.'),
            self::e('plain', null, 'Sexta-feira é meu dia preferido de treinar. Sem pressa, sem relógio e com a sensação de fim de semana chegando.'),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function runPool(): array
    {
        return [
            self::e('plain', 'shoes_gear', 'Kit de véspera de prova montado: número, alfinete, gel e a camiseta da sorte. A ansiedade faz parte da brincadeira 😬'),
            self::e('help', null, 'Sábado é prova de 10 km e acordei com um incômodo na parte de trás da coxa. Vale arriscar ou é melhor descansar? Não quero transformar uma dorzinha em lesão.', [
                'c' => [
                    'Se for só tensão leve e sumir ao aquecer, dá pra ir sem forçar. Se doer no aquecimento, não corre.',
                    'Eu arrisquei uma vez e fiquei dois meses sem correr. Na dúvida, descansa. Prova tem todo mês.',
                    'Faz um teste leve amanhã: 15 minutos trotando. Se a dor aparecer, você já tem a resposta.',
                    'Gelo hoje, descanso amanhã e vê como acorda no sábado. E sem inventar de forçar o ritmo.',
                ],
            ]),
            self::e('tip', null, 'Largada de prova de rua: posicionem-se pelo ritmo de vocês. Quem sai na frente do seu pace atropela e é atropelado. Já levei cotovelada de gente ansiosa e já fui a pessoa ansiosa, então falo com carinho.', ['title' => 'Largada de prova']),
            self::e('plain', 'run_group', 'Treino coletivo de sábado com a turma toda. Doze pessoas, três ritmos e a mesma risada no final. É por isso que eu corro.'),
            self::e('gear', 'shoes_gear', 'Primeiros 5 km com o tênis novo. Macio, estável e com aquele cheirinho de novo que vale metade da motivação.'),
            self::e('plain', 'run_road', 'Treino de ritmo com {tag}: foi puxando o grupo e eu tentando acompanhar. Não acompanhei, mas valeu cada metro.', ['tag' => true]),
            self::e('question', null, 'Qual foi o pior perrengue que vocês já passaram durante uma prova? O meu: esqueci o chip e tive que voltar duas quadras correndo antes da largada 😅', [
                'c' => [
                    'O cadarço desamarrou no km 3 e eu terminei com um pé só apertado. Nunca mais.',
                    'Choveu torrencialmente numa meia maratona e a meia encharcou. Bolha em cinco dedos.',
                    'Errei o percurso em uma corrida pequena e fiz 11 km em vez de 10. E fiz meu melhor tempo, vai entender.',
                    'Larguei sem tomar água e passei mal no km 6. Moral: hidratação começa no dia anterior.',
                ],
            ]),
            self::e('achievement', 'medal_finish', 'Mais uma medalha pra coleção! Não foi a prova mais rápida da vida, mas foi a mais divertida, com a turma toda reunida.'),
            self::e('race_report', 'run_race', 'Relato da prova de domingo: largada pontual, percurso plano e muita gente torcendo na avenida. Segurei o ritmo na primeira metade e só acelerei no último quilômetro. Cruzei a linha com as pernas tremendo e um sorriso enorme. Foi a primeira vez que fiz uma prova com estratégia e funcionou.', ['title' => 'Relato de prova']),
            self::e('plain', 'scenery_sunrise', 'Correr em {city} às 6h da manhã tem outro astral. Pouco carro, muito sol e a cidade ainda de pijama.'),
            self::e('tip', null, 'Quem treina de manhã cedo: separe o tênis e a roupa na noite anterior. Parece bobagem, mas elimina uma decisão quando o despertador toca e a preguiça fala mais alto.'),
            self::e('question', null, 'Dúvida de longão: vocês levam gel ou comem algo sólido? Vou fazer {long} km no domingo e não quero passar mal no final.', [
                'c' => [
                    'Gel a cada 40 minutos depois da primeira hora. Antes disso, só água.',
                    'Eu levo bala de goma. Barato, fácil de abrir e funciona igual.',
                    'Teste no treino, nunca na prova. O estômago de cada um reage de um jeito.',
                    'Banana pequena antes e um gel na metade. Pra distância curta, nem precisa de mais.',
                ],
            ]),
            self::e('plain', 'stretching_recovery', 'Dia de pós-treino com rolinho, alongamento e sofá. A recuperação também faz parte do plano.'),
            self::e('plain', null, 'Treino intervalado na pista hoje: 6 x 400 m. Na quinta repetição meu pulmão pediu música de despedida, mas terminei.'),
            self::e('pr', 'medal_finish', 'Melhor tempo no 5 km essa semana: {t5k}. Faltavam poucos segundos pra bater meu recorde havia meses e hoje foi.'),
            self::e('help', null, 'Alguém aqui treina com asma? Sinto o peito apertar quando o clima está seco, principalmente nos primeiros 10 minutos. Já falei com o médico, mas queria ouvir quem convive com isso.', [
                'c' => [
                    'Aquecimento longo e leve ajudou muito no meu caso. Dez minutos trotando bem devagar antes de acelerar.',
                    'Uso a bombinha 15 minutos antes, como o pneumologista orientou. Mudou tudo.',
                    'Em dia seco, corro com um lenço leve cobrindo o nariz e a boca. Esquenta o ar que entra.',
                ],
            ]),
            self::e('plain', 'run_road', 'Hoje tá perfeito pra correr: nublado, 21 graus e sem vento. Dia de bater recorde, dizem.'),
            self::e('tip', null, 'Pergunta que me fizeram essa semana: quanto descansar depois de uma prova? Minha regra: um dia leve a cada 3 km de prova em ritmo forte, no mínimo. Dez km de prova, três dias leves.', ['title' => 'Recuperação pós-prova']),
            self::e('gear', null, 'O que vocês fazem com tênis velho? Tenho três pares aposentados na sala e não tenho coragem de jogar fora. Cada um carrega um pedaço de história 😂'),
            self::e('plain', 'run_group', 'Corrida em {city} no fim de tarde: pôr do sol, galera animada e o corpo esquecendo que trabalhou o dia inteiro.'),
            self::e('achievement', null, 'Fechei a semana com 4 treinos, que era a meta. Pouca coisa pra quem vê de fora, muita coisa pra quem sabe como foi o mês.'),
            self::e('question', null, 'Alguém sabe de uma corrida boa pra fazer em {city} no próximo mês? Quero uma prova pra me dar motivo de treinar com mais foco.', [
                'c' => [
                    'Costuma ter corrida de rua nos fins de semana nos parques. Vale conferir o calendário da federação estadual.',
                    'Pergunta no grupo da sua assessoria, sempre rola indicação de prova pequena e bem organizada.',
                    'Prefiro as provas menores: menos tumulto na largada e retirada de kit rápida.',
                ],
            ]),
            self::e('food', 'food_healthy', 'Pós-longão aqui: vitamina de banana com aveia e um ovo cozido. Proteína e carboidrato na primeira hora de recuperação fazem diferença no dia seguinte.'),
            self::e('plain', null, 'Choveu, ventou e tinha uma poça gigante na esquina. Corri mesmo assim. O melhor treino é o que a gente não queria fazer.'),
            self::e('meetup', 'event_meetup', 'Quem vai ao encontro de corredores do domingo? Café, treino leve e foto pra eternizar. Quem puder trazer alguém novo, melhor ainda!'),
            self::e('plain', 'run_road', 'Corrida de {long} km hoje, sem relógio, sem meta. Só pra lembrar por que comecei.'),
            self::e('gear', 'shoes_gear', 'Dúvida: vale ter dois pares de tênis e alternar? Já li opiniões dos dois lados e quero ouvir quem usa.', [
                'c' => [
                    'Alternar prolonga a vida útil do amortecimento e variar o estímulo ajuda o pé. Uso dois e não volto atrás.',
                    'Se o orçamento permitir, vale. Se não, um par bom e trocado a tempo já resolve.',
                    'Tenho um pra treino e outro pra prova. O de prova fica guardado, só sai no domingo.',
                ],
            ]),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function beginnerPool(): array
    {
        return [
            self::e('achievement', null, 'Hoje corri 20 minutos sem parar pela primeira vez!! Faz dois meses que eu só alternava corrida e caminhada. Chorei um pouquinho no último minuto, não vou mentir.'),
            self::e('help', null, 'Meu maior desafio é o fôlego. Com 5 minutos de corrida já estou com a boca seca e o coração na garganta. Isso é normal pra quem está começando?', [
                'c' => [
                    'Totalmente normal! Diminui o ritmo até conseguir conversar enquanto corre. Parece lento demais, mas é o certo.',
                    'O corpo leva uns dois meses pra se adaptar. Continua alternando corrida e caminhada que o fôlego vem.',
                    'No começo ajudou muito respirar pelo nariz e pela boca ao mesmo tempo, sem tentar controlar demais.',
                    'Eu também era assim. Hoje faço 8 km. Paciência é o segredo.',
                ],
            ]),
            self::e('question', null, 'Qual tênis vocês recomendam pra iniciante que vai correr 10k? Não quero gastar demais, mas também não quero me machucar.', [
                'title' => 'Qual tênis para 10k?',
                'c' => [
                    'Procura um com bom amortecimento e meio número a mais que o sapato do dia a dia. O pé incha na corrida.',
                    'Vai numa loja especializada e faz o teste de pisada. Muda tudo.',
                    'Não precisa do mais caro. Um modelo de entrada com amortecimento decente resolve até os 10 km.',
                    'Pega o que for confortável na hora, sem esperar amaciar. Tênis que aperta nos primeiros 2 minutos vai judiar depois.',
                ],
            ]),
            self::e('plain', null, 'Hoje completei 3 km sem parar. Pra quem corre 10, é pouco. Pra quem não corria nada há 6 meses, é uma vitória enorme.'),
            self::e('help', null, 'Fiz 8 km no domingo (meu maior até agora) e desde ontem o joelho direito dói na lateral quando desço escada. Alguém já passou por isso? Devo parar ou continuar leve?', [
                'title' => 'Dor no joelho depois do longão',
                'c' => [
                    'Parece a banda iliotibial. Aconteceu comigo quando aumentei a distância rápido demais. Uma semana de descanso e fortalecer o glúteo resolveu.',
                    'Procura um fisioterapeuta antes de insistir. Dor lateral no joelho depois de aumentar o volume costuma ser sobrecarga.',
                    'Reduzi o volume pela metade por duas semanas e fiz exercícios de fortalecimento. Voltou ao normal.',
                    'Não corre com dor. Descansa, gelo, e se passar de uma semana, médico.',
                ],
            ]),
            self::e('plain', null, 'Primeira semana cumprindo os três treinos do plano. Cansaço bom, daqueles que dão orgulho.'),
            self::e('achievement', null, 'Faz seis meses que comecei. Hoje abri o app, olhei o histórico e quase chorei. No começo eu não aguentava 10 minutos.'),
            self::e('achievement', null, 'Hoje treinei com {tag} pela primeira vez e consegui manter 25 minutos sem parar, de tanto que a conversa ajudou.', ['tag' => true]),
            self::e('question', null, 'Quanto tempo vocês levaram pra correr 5 km sem parar? Estou na sexta semana de plano e ainda alterno corrida e caminhada.', [
                'c' => [
                    'Levei uns três meses. E quando consegui, nem percebi: foi num treino qualquer.',
                    'Dois meses e meio, mas eu treinava só duas vezes por semana. Se treinar mais, vai mais rápido.',
                    'Não tem prazo certo. O importante é não pular as semanas do plano.',
                ],
            ]),
            self::e('gear', 'shoes_gear', 'Comprei meu primeiro tênis de corrida de verdade. Passei 40 minutos na loja testando e saí sentindo que agora eu era corredor.'),
            self::e('achievement', 'run_race', 'Fui à minha primeira corrida de rua: 5 km em {t5k}. Fiquei entre os últimos da turma e zero vergonha: foi a melhor manhã do mês.'),
            self::e('plain', null, 'Dia 12 do desafio de correr todos os dias nem que seja 15 minutos. Hoje a perna reclamou, mas fui.'),
            self::e('help', null, 'Alguém tem dica pra manter a motivação quando o corpo inteiro dói depois do treino? Só estou há três semanas nisso e já bateu vontade de desistir.', [
                'c' => [
                    'Essa dor passa, juro. A terceira semana é a pior, a quarta já é bem melhor.',
                    'Marca um treino com alguém. Quando tem compromisso, a preguiça perde.',
                    'Tira foto do primeiro treino e compara daqui a dois meses. Foi o que me segurou.',
                ],
            ]),
            self::e('tip', null, 'O que aprendi nas primeiras semanas: correr devagar é correr certo. Quando abaixei o ritmo, consegui ficar mais tempo e o treino virou prazer.', ['title' => 'Correr devagar']),
            self::e('question', null, 'Posso correr de manhã sem tomar café? Tenho medo de passar mal, mas também de enjoar se comer antes.', [
                'c' => [
                    'Pra treino curto, dá. Passando de 40 minutos eu já como uma banana antes.',
                    'Eu tomo só café com leite e um pão. Se for correr muito cedo, uma fruta.',
                    'Testa e vê como seu corpo reage. Cada um é de um jeito.',
                ],
            ]),
            self::e('food', 'food_healthy', 'Café da manhã de domingo pós-corrida: tapioca com ovo e suco de laranja. Mereci.'),
            self::e('pr', null, 'Hoje fiz meu primeiro 5k completo correndo, em {t5k}. Sem parar. Não ganhei medalha, mas me dei um sorvete de presente 🍦'),
            self::e('help', null, 'Estou com câimbra na panturrilha sempre que passo de 20 minutos. Já tomei banana, água, tudo. O que mais pode ser?', [
                'c' => [
                    'Pode ser sobrecarga mesmo. Aumenta o tempo aos poucos e fortalece a panturrilha fora do treino.',
                    'Alongar a panturrilha depois do treino ajudou muito. E trocar a meia de compressão também.',
                    'Se continuar, vale um exame de sangue pra ver sódio e magnésio. Comigo era falta de magnésio.',
                ],
            ]),
            self::e('plain', 'run_group', 'Primeiro treino com um grupo. Fiquei com medo de ficar pra trás, mas esperaram e ainda me incentivaram o caminho todo. Que turma!'),
            self::e('tip', null, 'Pra quem está começando: meça a evolução em minutos correndo, não em quilômetros. Foi o que me tirou da frustração.', ['title' => 'Evolução de iniciante']),
            self::e('plain', null, 'Quem disse que correr é chato nunca correu ouvindo a playlist certa. Meu ritmo melhorou 20 segundos por quilômetro só com isso.'),
            self::e('plain', 'scenery_sunrise', 'Fiz o trajeto de sempre, mas hoje o sol estava nascendo e tudo ficou bonito. Corri com um sorriso bobo no rosto.'),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function midPool(): array
    {
        return [
            self::e('pr', 'medal_finish', 'Quebrei meu recorde nos 10 km: {t10k}. Faltava coragem na segunda metade e hoje ela apareceu.'),
            self::e('question', null, 'Alguém aqui já estagnou no ritmo por meses? Treino 4x por semana, faço tiros e longões, mas não saio de {pace} por km. O que vocês mudaram pra destravar?', [
                'c' => [
                    'Pra mim o que destravou foi força: musculação duas vezes por semana por três meses e o ritmo caiu 10 segundos.',
                    'Vê se você não está fazendo todos os treinos no mesmo ritmo. A maioria dos meus é leve e dois são fortes.',
                    'Descansa mais. Quando estagnei, estava treinando demais e recuperando de menos.',
                    'Troca o estímulo: sobe ladeira, faz fartlek, muda de percurso. O corpo se adapta rápido.',
                ],
            ]),
            self::e('tip', null, 'Treino de 30 minutos que me ajuda muito: 10 de aquecimento, 10 x (1 minuto forte + 1 leve) e 5 de desaquecimento. Dá pra fazer em qualquer rua.', ['title' => 'Fartlek pra quem tem pouco tempo']),
            self::e('race_report', 'run_race', 'Relato dos 10 km de domingo: {t10k}. Os primeiros cinco foram tranquilos, entre o sétimo e o oitavo deu aquela crise, mas o povo na rua empurrou. Cruzar a linha ouvindo meu nome no alto-falante dá arrepio.', ['title' => 'Relato dos 10 km']),
            self::e('help', null, 'Pessoal, estou com dor na parte da frente da canela quando corro mais de 5 km. Li que pode ser canelite. Quem já teve e como resolveu?', [
                'c' => [
                    'Tive canelite no ano passado. Reduzi o volume, fortaleci a musculatura da frente da perna e troquei o tênis.',
                    'Verifica a pisada e o desgaste do tênis. Comigo o problema era o par velho.',
                    'Gelo depois do treino e evita asfalto duro por uns dias. Se não melhorar, ortopedista.',
                    'Aumentei o volume rápido demais e paguei com canelite. A regra dos 10% por semana existe por um motivo.',
                ],
            ]),
            self::e('gear', null, 'Quem corre com cinto de hidratação? Estou testando um pra longões e ainda não decidi se atrapalha ou ajuda.', [
                'c' => [
                    'Uso pra mais de 15 km. Pra distância menor, prefiro as mãos livres.',
                    'Me incomodou o balanço no começo, depois acostumei. Vale apertar bem.',
                    'Eu prefiro parar em ponto de água. Cinto me dá assadura.',
                ],
            ]),
            self::e('plain', null, 'Quinta-feira de tiro: 5 x 1.000 m em torno de {i1k} com 2 minutos de descanso. Terminei de pernas moles e sorriso aberto.'),
            self::e('question', null, 'Treinar de manhã ou à noite? Meu desempenho é melhor à tarde, mas só consigo correr às 6h por causa do trabalho. Será que importa?', [
                'c' => [
                    'O corpo se adapta. No começo é pesado, depois de umas semanas a manhã vira o melhor horário.',
                    'Importa pouco. Se a prova for de manhã, treinar de manhã até ajuda.',
                    'Acorda 20 minutos antes e faz um aquecimento mais longo. Faz diferença.',
                ],
            ]),
            self::e('achievement', null, 'Terminei o mês com {km4} km no total. Nunca tinha chegado a essa quilometragem. A regularidade está rendendo.'),
            self::e('gear', 'shoes_gear', 'Alternar tênis de treino e de prova faz diferença? Tenho um par velho pro dia a dia e um novo só pro domingo.'),
            self::e('plain', 'run_road', 'Rodagem de {long} km hoje, ritmo confortável. Terminei sem aquela sensação de morte que eu tinha seis meses atrás. Progresso é isso.'),
            self::e('tip', null, 'Aprendi do jeito difícil: hidratar durante treino de mais de 60 minutos não é opcional. Hoje levo água e faço pequenos goles a cada 20 minutos.'),
            self::e('plain', 'stretching_recovery', 'Dia de recuperação: rolinho, alongamento e muita água. O corpo agradece e a perna volta fresca pro treino de amanhã.'),
            self::e('food', 'food_healthy', 'Café da manhã de longão: pão com pasta de amendoim, banana e café preto. Uma hora antes de sair, sem falta.'),
            self::e('meetup', 'run_group', 'Treino coletivo hoje com {tag} e mais uns cinco da turma. Todo mundo no mesmo ritmo, sem pressa e com muita conversa. Quem corre acompanhado nunca mais volta ao solitário.', ['tag' => true]),
            self::e('question', null, 'Quantos km por semana vocês fazem pra um 10k decente? Estou em {km} e não sei se está bom, pouco ou demais.', [
                'c' => [
                    'Pra 10k, entre 30 e 40 km já dá um bom resultado, desde que tenha um treino forte e um longo.',
                    'Qualidade pesa mais que quantidade. Tenho colegas que fazem menos que você e correm mais.',
                    'Se você está se recuperando bem, está bom. Se vive sem energia, é demais.',
                ],
            ]),
            self::e('plain', 'scenery_sunrise', 'Treino de hoje: nascer do sol, parque vazio e zero pressa. Quando a rotina deixa, a corrida de manhã é a melhor terapia.'),
            self::e('pr', null, 'Melhor tempo no 5 km: {t5k}. Faz meses que eu perseguia isso. Corri com o relógio no pulso e a cabeça em outro lugar. Funcionou.'),
            self::e('plain', null, 'Longão de domingo debaixo de chuva fina: {long} km. Não troco esse tipo de treino por nada.'),
            self::e('help', null, 'Aceito sugestões de treino de força pra corredor. Não tenho muito tempo, uns 25 minutos duas vezes por semana. O que priorizar?', [
                'c' => [
                    'Agachamento, avanço, ponte de glúteo e prancha. O básico resolve.',
                    'Foco em glúteo e panturrilha. Elevação de panturrilha com um pé só é ótima.',
                    'Prefira exercícios unilaterais, que simulam melhor a corrida: afundo, step-up, agachamento búlgaro.',
                ],
            ]),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function advancedPool(): array
    {
        return [
            self::e('tip', null, 'Limiar não é correr até morrer. São 20 a 30 minutos em um ritmo confortavelmente duro, que você seguraria por uma hora numa prova. Faço duas vezes por semana na fase de construção e aprendi a respeitar o descanso depois.', ['title' => 'Treino de limiar']),
            self::e('question', null, 'Tênis com placa de carbono: alguém notou ganho real no 10k ou é placebo caro? Estou pensando em investir.', [
                'c' => [
                    'Senti ganho de uns 5 a 8 segundos por km no mesmo esforço. Pra prova vale, pra treino não.',
                    'Comigo foi mais conforto do que velocidade. A perna chega mais inteira no fim.',
                    'Testei em dois modelos e um deles me deu dor no tornozelo. Experimenta antes de comprar.',
                ],
            ]),
            self::e('plain', null, 'Semana de polimento antes da prova: volume cai 40%, intensidade fica. A sensação de perna leve é estranha depois de tanto treino. Confie no processo.'),
            self::e('tip', null, 'Erro mais comum em treino de tiro: sair forte demais no primeiro e murchar no último. Planeje o último tiro e faça os primeiros 2 a 3 segundos mais lentos. Consistência vence heroísmo.', ['title' => 'Treino de tiros']),
            self::e('pr', 'medal_finish', '10 km em {t10k}. Foram oito semanas de treino específico e uma de ajuste fino. Compartilho porque a gente costuma postar só a foto da chegada e esquece do processo.'),
            self::e('achievement', null, 'Maior volume semanal até hoje: {km} km. O segredo não foi correr mais, foi dormir melhor e comer direito.'),
            self::e('gear', 'shoes_gear', 'Pesei meu tênis de treino e o de prova: a diferença é de 60 g. Será que dá pra sentir no pé? Eu sinto, pelo menos na cabeça.'),
            self::e('plain', 'run_road', 'Longão de {long} km, os últimos 5 em ritmo de prova. Gosto de acabar o treino no limite, mas sabendo que dava mais.'),
            self::e('help', null, 'Como vocês lidam com a ansiedade pré-prova? Mesmo depois de tantas, ainda acordo às 3h e fico olhando o teto.', [
                'c' => [
                    'Faço uma rotina fixa: mesmo café, mesma roupa, mesmo aquecimento. Reduz as variáveis.',
                    'Respiração 4-7-8 antes de dormir. Parece bobagem, mas ajuda.',
                    'Aceito a ansiedade como combustível. Ela só vira problema quando você tenta eliminá-la.',
                ],
            ]),
            self::e('question', null, 'Quem treina com cinta de frequência cardíaca no peito e quem usa o relógio no pulso? Notei diferenças grandes nos treinos intervalados.', [
                'c' => [
                    'Cinta é mais precisa em intervalado. No pulso, o relógio demora a acompanhar.',
                    'Uso os dois e confio mais na cinta quando a frequência varia rápido.',
                    'No treino contínuo o relógio resolve. No tiro, só a cinta.',
                ],
            ]),
            self::e('plain', null, 'Treino de pista hoje: 8 x 800 m, média de {i1k} por km. Quando o relógio piscou o último tiro, a sensação foi indescritível.'),
            self::e('tip', null, 'Não deixe a recuperação ao acaso. Meu planejamento tem tantos dias leves quanto fortes e uma semana de ajuste a cada quatro. Mudou minha relação com lesão.', ['title' => 'Recuperação planejada']),
            self::e('meetup', 'run_group', 'Longão coletivo com {tag}: {long} km, ritmo constante e conversa o tempo todo. Quando a gente corre junto, o tempo some.', ['tag' => true]),
            self::e('race_report', 'run_race', 'Relato dos 10 km de ontem: {t10k}. Saí conservador, passei o quinto no alvo e soltei no oitavo. A parte difícil é a cabeça entre o sexto e o sétimo, e dessa vez ela colaborou.', ['title' => 'Relato dos 10 km']),
            self::e('food', 'food_healthy', 'Carboidrato simples na véspera de prova: macarrão com molho de tomate, frango e arroz. Sem inventar nada, sem novidade antes da prova.'),
            self::e('question', null, 'Vocês fazem rodagem em esteira em dia de chuva forte ou preferem correr na rua? Eu odeio esteira, mas estou cedendo.', [
                'c' => [
                    'Chuva leve eu corro na rua. Forte, esteira com inclinação de 1%.',
                    'Esteira é treino de cabeça. Ajuda a controlar o ritmo, mas é chata demais.',
                    'Prefiro rua mesmo com chuva, só cuido com poça e faixa pintada.',
                ],
            ]),
            self::e('pr', 'medal_finish', 'Meia maratona em {t21k}. Foi um bom tempo e eu nem estava confiante. Aprendi que treino sólido segura mesmo em dia ruim.'),
            self::e('plain', null, 'Sexta-feira de descanso. Parece fácil, mas é o treino mais difícil da minha semana. Deixa o corpo absorver.'),
            self::e('plain', 'stretching_recovery', 'Rotina de recuperação que está funcionando: banho gelado nas pernas, rolinho por 10 minutos e 8 horas de sono. Simples assim.'),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function cyclingPool(): array
    {
        return [
            self::e('plain', 'cycling', 'Pedal de sábado: 62 km, média de {kmh} km/h e uma subida que quase me derrubou. O café da manhã na padaria no meio do caminho valeu tudo.'),
            self::e('question', null, 'Dúvida de bike: sapatilha com taco ou pedal comum? Estou com {km} km por semana e acho que é hora de investir.', [
                'c' => [
                    'Sapatilha melhora a pedalada e a eficiência. Mas no começo, treina em lugar sem trânsito pra não cair parado.',
                    'Pedal com encaixe mudou meu pedal. Sinto muito menos fadiga na perna depois de 80 km.',
                    'Se pedala só por prazer, o pedal comum resolve. Se quer ganhar ritmo, vai de sapatilha.',
                ],
            ]),
            self::e('tip', null, 'Em pelotão, o segredo é manter a distância e avisar buraco, parada e pedestre. Pedal seguro é aquele em que todo mundo volta pra casa.', ['title' => 'Pedal em grupo']),
            self::e('help', null, 'Dor nas costas depois de pedais longos: alguém já passou por isso? Acho que é regulagem da bike, mas não sei por onde começar.', [
                'c' => [
                    'Faz uma avaliação de postura (bike fit). Mudou minha vida: sela uns 2 cm mais baixa e a dor sumiu.',
                    'Fortalecer o core resolveu pra mim. Prancha três vezes por semana.',
                    'Confere a altura e o recuo da sela e o tamanho da mesa. Pequenos ajustes fazem diferença.',
                ],
            ]),
            self::e('achievement', 'cycling', 'Pedal de 100 km no domingo: 4h30 em movimento, 900 m de subida acumulada e um furo de pneu aos 70. Missão cumprida.'),
            self::e('gear', 'cycling', 'Limpei e lubrifiquei a corrente hoje. Parece pouca coisa, mas a bike agradece cada quilômetro. Tem gente que só lembra quando o barulho vira insuportável.'),
            self::e('plain', 'scenery_sunrise', 'Nascer do sol no pedal: 5h40, estrada vazia, pneu zumbindo. Nenhuma academia dá isso.'),
            self::e('question', null, 'Quanto vocês pedalam por semana pra manter o condicionamento sem se destruir? Fiz {km} km semana passada e o corpo ficou destruído.', [
                'c' => [
                    'Entre 100 e 150 km, divididos em quatro dias. Um deles bem leve.',
                    'Quando passa de 150 km eu começo a perder qualidade. Prefiro menos quilômetros e mais intensidade.',
                    'Acompanha a frequência cardíaca de repouso. Se subir, é sinal de descanso.',
                ],
            ]),
            self::e('plain', null, 'Hoje foi só um rolê leve de recuperação: 30 km a 20 km/h, conversando. Sem ego, que ninguém é de ferro.'),
            self::e('meetup', 'cycling', 'Pedal em dupla com {tag}: 70 km, café no meio e uma estrada deserta. Não troco por nada.', ['tag' => true]),
            self::e('tip', null, 'Calibre os pneus sempre antes de sair. Perdi tempo achando que a bike estava pesada quando só estava murcha. Dica boba, mas salva pedal.'),
            self::e('plain', 'scenery_sunrise', 'Subida da serra feita! Quarenta minutos de ladeira e aquela vista no topo. Quem pedala sabe o que é.'),
            self::e('question', null, 'Qual capacete vocês usam? Quero trocar o meu, que tem uns cinco anos e já está com a espuma machucada.', [
                'c' => [
                    'Capacete tem validade, uns cinco anos. Troca mesmo, é a peça mais importante do pedal.',
                    'Experimenta na loja e escolhe o que não aperta a testa. Conforto vale mais que o design.',
                    'Prefiro os com boa ventilação, no calor do verão faz muita diferença.',
                ],
            ]),
            self::e('achievement', null, 'Fechei o mês com {km4} km pedalados. Quase desisti duas vezes, mas voltei. Pedal é sobre voltar.'),
            self::e('plain', 'cycling', 'Choveu forte antes da saída, mas o céu abriu e o pedal foi lindo. Estrada molhada tem cheiro bom.'),
            self::e('plain', 'cycling', 'Pedal de domingo com {tag}: 55 km, parada no mirante e muito papo. Devia ter acontecido antes.', ['tag' => true]),
            self::e('food', 'food_healthy', 'Depois de 90 km: pão, ovo, abacate e meia melancia. Nem lembro o que eu comi, só lembro que estava delicioso.'),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function trailPool(): array
    {
        return [
            self::e('plain', 'run_trail', 'Trilha de domingo: 18 km, 900 m de subida acumulada e uma cachoeira no meio do caminho pra recarregar. Voltei com lama até a orelha e o coração cheio.'),
            self::e('question', null, 'Bastão de trilha: usa ou não usa? Estou relutando há meses, mas as subidas longas estão me matando.', [
                'c' => [
                    'Uso só nas subidas longas e guardo na mochila na parte plana. Poupa muito a perna.',
                    'Demorei a usar, mas na ultra o bastão foi essencial. Treina com ele antes da prova.',
                    'Em trilha técnica atrapalha. Em subida aberta, ajuda demais.',
                ],
            ]),
            self::e('tip', null, 'Em descida técnica: olhos de 3 a 4 passos à frente, passos curtos, joelhos flexionados. Eu olhava pro pé e caía todo domingo. Quando mudei, a trilha ficou fluida.', ['title' => 'Descida técnica']),
            self::e('gear', 'shoes_gear', 'Tênis de trilha com sola agressiva faz toda a diferença no barro. Não adianta insistir com o de rua. Meu tornozelo agradece.'),
            self::e('help', null, 'Primeira trilha longa daqui a duas semanas (27 km). O que vocês levam na mochila? Não quero carregar peso demais nem passar sede.', [
                'c' => [
                    'Água (1,5 L), duas barrinhas, um gel, corta-vento, apito e celular com bateria cheia.',
                    'Levo também sal: o calor da subida tira muito eletrólito.',
                    'Mapa offline baixado, porque o sinal some no meio. Já salvou meu dia uma vez.',
                    'Leva meias extras se houver travessia de rio: pé molhado é bolha certa.',
                ],
            ]),
            self::e('plain', 'scenery_sunrise', 'Subida pro mirante às 5h pra ver o nascer do sol. Nuvens embaixo, laranja em cima. Corri 12 km só pra isso.'),
            self::e('achievement', 'run_trail', 'Terminei os 32 km da trilha em 4h35. Foi mais difícil que uma maratona de rua e muito mais bonito.'),
            self::e('plain', 'run_trail', 'Trail com amigos: três horas de trilha, zero pressa e muitas fotos. Corrida de trilha é uma boa desculpa pra passear.'),
            self::e('question', null, 'Alguém conhece um bom lugar pra correr trilha perto de {city}? Quero algo de 10 a 15 km, com bastante subida.', [
                'c' => [
                    'Tem uma trilha de uns 12 km saindo do parque principal, com subida forte no meio. Pergunta pro pessoal da assessoria local.',
                    'Procura grupos de trilheiros na região. Quase sempre alguém marca saída aos sábados.',
                    'Evita ir sem companhia no começo. Conhecer o terreno antes faz diferença.',
                ],
            ]),
            self::e('tip', null, 'Em subidas longas, caminhar rápido com as mãos nos joelhos é mais eficiente que correr. Economiza energia pra parte plana.', ['title' => 'Subida longa']),
            self::e('plain', null, 'Choveu a noite toda e a trilha estava um barro só. Cortei o percurso pela metade, voltei sem um arranhão e com o coração leve. Segurança primeiro.'),
            self::e('meetup', 'run_trail', 'Treino de trilha com {tag}: abriu o caminho, eu cuidei do ritmo. 14 km de pura alegria.', ['tag' => true]),
            self::e('gear', null, 'Mochila de hidratação ou colete: testei os dois e a diferença está no balanço. Um balança demais, o outro fica colado no corpo.'),
            self::e('food', 'food_healthy', 'Pós-trilha: caldo de feijão com arroz e uma garrafa de água de coco. Quem inventou isso entendia de recuperação.'),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function walkPool(): array
    {
        return [
            self::e('plain', 'walking', 'Caminhada de manhã no parque: 5 km em 50 minutos, passarinhos cantando e a mente leve. Não troco por nada.'),
            self::e('achievement', null, 'Cumpri a meta de 10 mil passos por dia durante 30 dias seguidos! No começo eu ficava em 4 mil, hoje passo dos 12 mil sem perceber.'),
            self::e('question', null, 'Qual é a melhor hora do dia pra caminhar? Eu sou da manhã, mas uma vizinha jura que depois do jantar faz mais efeito.', [
                'c' => [
                    'A que você consegue manter todo dia. A melhor hora é a que cabe na sua rotina.',
                    'Manhã cedo, antes do calor. Mas depois do jantar ajuda na digestão.',
                    'Eu faço as duas: 20 minutos de manhã e 30 de noite.',
                ],
            ]),
            self::e('tip', null, 'Caminhar com bom calçado é tudo. Passei meses com um tênis velho achando que a dor nos pés era da idade. Troquei e sumiu.', ['title' => 'Calçado certo']),
            self::e('help', null, 'Comecei a caminhar há três semanas e sinto dor na parte de baixo do calcanhar logo cedo. Alguém já passou por isso?', [
                'c' => [
                    'Pode ser fascite plantar. Alongar a planta do pé e a panturrilha antes de levantar da cama ajuda.',
                    'Palmilha e calçado com bom amortecimento resolveram pra mim. Procura um ortopedista pra ter certeza.',
                    'Gelo e rolar uma garrafa gelada embaixo do pé por 5 minutos. Funcionou comigo em duas semanas.',
                ],
            ]),
            self::e('plain', null, 'Chuva fraca e eu de guarda-chuva e tênis. Caminhar na chuva é um prazer subestimado.'),
            self::e('meetup', 'walking', 'Caminhada com {tag} no parque: 6 km de papo e risadas. Mais terapia que muita sessão por aí 😂', ['tag' => true]),
            self::e('achievement', null, 'Primeira vez que consegui caminhar 8 km sem parar. Em março eu cansava com 2. Cada passo conta.'),
            self::e('plain', 'scenery_sunrise', 'Caminhar de manhã cedo tem um silêncio que eu nunca teria descoberto se não tivesse começado. Só a gente e as primeiras luzes.'),
            self::e('question', null, 'Caminhada com peso nos tornozelos: funciona ou é furada? Vi uns vídeos, mas tenho medo de me machucar.', [
                'c' => [
                    'Pra quem caminha, não recomendo. Sobrecarrega o joelho e o tornozelo sem muito ganho.',
                    'Prefira caminhar mais rápido ou em subida. Rende mais e arrisca menos.',
                    'Se quiser peso, uma mochila leve é mais segura.',
                ],
            ]),
            self::e('plain', 'walking', 'O objetivo de hoje era caminhar 5 km. Fiz 6,2 porque o caminho estava bonito. Disciplina às vezes é só se deixar levar.'),
            self::e('tip', null, 'Caminhe em um ritmo em que consiga conversar, mas não cantar. É o ritmo moderado e o que mais traz benefício pro coração.', ['title' => 'Ritmo de caminhada']),
            self::e('food', 'food_healthy', 'Depois da caminhada, suco verde e ovo mexido. Já virei fã do ritual.'),
            self::e('help', null, 'Alguém caminha à noite? Moro em um bairro com pouca iluminação e fico com receio. Como fazem?', [
                'c' => [
                    'Caminho só em avenidas bem iluminadas e uso colete refletivo. Evito fones ou deixo um ouvido livre.',
                    'Combina com um vizinho. Companhia é segurança e ainda rende mais conversa.',
                    'Prefiro de manhã cedo. À noite, só em praça movimentada e sempre avisando alguém.',
                ],
            ]),
            self::e('achievement', 'medal_finish', 'Primeira caminhada de rua de 5 km: fui sem pressa, fiz amizade no percurso e ganhei medalha! Já está pendurada na parede.'),
            self::e('plain', null, 'A caminhada de hoje foi curta, 20 minutos, mas foi o que deu. Dia corrido, mas me recusei a deixar de lado.'),
            self::e('plain', 'walking', 'Caminhada de fim de tarde com {tag}. Combinamos de repetir toda quinta, já está na agenda.', ['tag' => true]),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function influencerPool(): array
    {
        return [
            self::e('tip', null, 'Os erros que mais vejo em quem treina pros 10 km: 1) todo treino no mesmo ritmo; 2) pular o aquecimento; 3) não fazer força; 4) esquecer de dormir; 5) comparar seu ritmo com o de outra pessoa. Qual desses você comete? Confesso que já cometi os cinco.', [
                'title' => '5 erros de quem treina pros 10 km',
                'c' => [
                    'O número 1 sou eu inteiro 😅',
                    'Número 3! Comecei musculação esse mês, tomara que ajude.',
                    'Me pego no 5 toda vez que abro o app.',
                    'Valeu pela lista, vou imprimir e colar na porta.',
                ],
            ]),
            self::e('tip', null, 'Semana-modelo pra quem corre 4x: segunda leve, terça tiros ou ladeira, quinta ritmo moderado, domingo longão. Os outros dias, descanso ou musculação. Ajuste ao seu corpo, não à minha planilha.', ['title' => 'Como montar sua semana de treino']),
            self::e('question', null, 'Sondagem: vocês preferem treino coletivo ou solo? Estou pensando em abrir um treino aberto no fim de semana e queria saber o interesse da galera.', [
                'c' => [
                    'Coletivo, sempre! Treino solo eu desisto na terceira volta.',
                    'Depende do dia. Mas o coletivo me deu constância.',
                    'Se abrir, eu vou!',
                    'Coletivo, mas com ritmos separados, por favor. Já fiquei por último no grupo e não é bom.',
                ],
            ]),
            self::e('achievement', null, 'Mais um bloco de treino terminado. Volume maior, descanso respeitado e zero lesão. Agradeço a todo mundo que corre comigo e que me manda mensagem de apoio.'),
            self::e('plain', 'scenery_sunrise', 'Correr em {city} às 5h45 é um privilégio. Esse silêncio vale um segundo café.'),
            self::e('food', 'food_healthy', 'Receita que repito toda semana depois do longão: arroz, ovo, abacate e suco de laranja com cenoura. Simples, barato e funciona.'),
            self::e('tip', null, 'O comentário mais comum que recebo: meu ritmo é ruim. Ritmo não é bom ou ruim, é seu. A única comparação que vale é com você mesma de seis meses atrás.', ['title' => 'Sobre ritmo']),
            self::e('meetup', 'run_group', 'Obrigada a todo mundo que apareceu no treino aberto de sábado! Vinte e três pessoas, três ritmos e um café coletivo no final. Quero repetir mês que vem.', ['g' => 'f']),
            self::e('race_report', 'run_race', 'Relato da prova de domingo: larguei conservadora, segurei até o km 6 e deixei a perna soltar. Chegar sem quebrar é a melhor sensação.', ['g' => 'f', 'title' => 'Relato de prova']),
            self::e('gear', 'shoes_gear', 'Tênis de treino ou de prova? Pergunta que mais recebo. Resposta curta: o de treino pra construir base e o de prova só nas provas. Resposta longa: depende do seu pé, do orçamento e da sua cabeça.'),
            self::e('help', null, 'Recebo muita mensagem sobre lesão. Resumo: dor que piora ao correr, pare. Dor que melhora aquecendo, observe. Dor que dura mais de 3 dias, procure profissional. Não sou médica, mas respeito o corpo.', ['g' => 'f']),
            self::e('achievement', null, 'Passei dos 1.500 km registrados no app. Faltava pouco, saí hoje pra completar e quase chorei em frente ao relógio. Obrigada por correr essa jornada comigo.', ['g' => 'f']),
        ];
    }
}

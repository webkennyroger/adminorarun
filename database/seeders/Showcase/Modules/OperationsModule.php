<?php

namespace Database\Seeders\Showcase\Modules;

use App\Models\Activity;
use App\Models\Comment;
use App\Models\Post;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\TicketCreated;
use App\Notifications\UserRegistered;
use Carbon\CarbonImmutable;
use Database\Seeders\Showcase\Personas;
use Database\Seeders\Showcase\ShowcaseContext;
use Database\Seeders\Showcase\ShowcaseModule;
use Database\Seeders\Showcase\ShowcaseRng;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * O lado do painel administrativo: chamados de suporte (com respostas da equipe e do usuário), denúncias de
 * conteúdo/usuários, histórico de cobranças fictícias das assinaturas e os avisos do sino do painel (do dono).
 *
 * Nada sai do banco: sem Stripe, sem e-mail, sem push, sem broadcast. Os chamados e as respostas entram por
 * `DB::table()` (o model `Support` troca o `ticket_id` e o painel notificaria), as denúncias também (o controller
 * dispararia `ReportCreated`, que é broadcast) e os avisos são linhas da tabela `notifications`, nunca `notify()`.
 * Nunca cria nem altera `SubscriptionPlan`: só lê os preços dos planos ativos.
 */
class OperationsModule extends ShowcaseModule
{
    private const REPORT_REASONS = ['Spam', 'Conteúdo inadequado', 'Assédio ou bullying', 'Informação falsa', 'Outro'];

    /** Quando as pessoas escrevem para o suporte (peso por hora). */
    private const WRITING_HOURS = [7 => 2, 8 => 3, 9 => 4, 10 => 4, 11 => 3, 12 => 5, 13 => 3, 14 => 3, 15 => 3, 16 => 3, 17 => 3, 18 => 4, 19 => 6, 20 => 6, 21 => 5, 22 => 3];

    /** Quem tem cobrança duplicada (estornada) e quem teve o cartão recusado, ligados aos chamados correspondentes. */
    private const REFUND_SLUG = 'mariana.alves';

    private const FAILED_SLUG = 'matheus.kowalski';

    /**
     * Chamados: `age` = [de, até] dias atrás; `thread` = respostas na ordem, cada uma com o atraso em horas
     * [mín, máx] depois da anterior. Quem responde é a equipe (`staff`) ou a própria pessoa (`user`).
     */
    private const TICKETS = [
        [
            'key' => 'refund', 'slug' => 'mariana.alves', 'status' => 'resolved', 'priority' => 'high', 'age' => [8, 24],
            'subject' => 'Cobrança em duplicidade no cartão',
            'message' => 'Oi, pessoal. Vi duas cobranças iguais da assinatura mensal na fatura do cartão, no mesmo dia. Podem verificar? Não quero pagar em dobro.',
            'thread' => [
                ['staff', [1, 6], 'Olá, {nome}! Obrigado por avisar. Localizamos duas cobranças da mensalidade no mesmo dia, e uma delas realmente foi em duplicidade. Já pedimos o estorno da cobrança extra.'],
                ['user', [2, 12], 'Obrigada pela rapidez! Em quanto tempo o valor volta para o cartão?'],
                ['staff', [3, 10], 'O estorno já foi solicitado e costuma aparecer em até duas faturas, dependendo do banco. A assinatura segue ativa normalmente. Se o valor não aparecer, é só responder por aqui.'],
                ['user', [4, 20], 'Perfeito, já vi o estorno lançado na fatura. Pode encerrar, obrigada!'],
            ],
        ],
        [
            'key' => 'annual-renewal', 'slug' => 'rafael.moreira', 'status' => 'closed', 'priority' => 'low', 'age' => [22, 38],
            'subject' => 'Quando renova meu plano anual?',
            'message' => 'Assinei o plano anual lá atrás e queria saber a data exata da renovação e se vocês enviam nota ou recibo. Preciso comprovar a despesa com a assessoria esportiva.',
            'thread' => [
                ['staff', [2, 14], 'Olá, {nome}! A renovação acontece na mesma data da contratação, um ano depois, e você recebe um aviso por e-mail alguns dias antes. Sobre o comprovante: o recibo de cada cobrança é enviado ao e-mail da conta no dia do pagamento. Se precisar de uma segunda via, é só pedir por aqui.'],
                ['user', [3, 20], 'Show, achei o recibo na caixa de entrada. Valeu!'],
                ['staff', [2, 9], 'Que bom! Vamos encerrar o chamado, mas se precisar de qualquer coisa é só abrir outro. Bons treinos!'],
            ],
        ],
        [
            'key' => 'password', 'slug' => 'camila.duarte', 'status' => 'resolved', 'priority' => 'high', 'age' => [28, 40],
            'subject' => 'Não consigo entrar depois de trocar de celular',
            'message' => 'Troquei de celular e agora o app diz que a senha está incorreta, mas tenho certeza de que é a mesma. Tentei o "esqueci a senha" e o e-mail de redefinição não chega, já olhei no spam e na aba de promoções.',
            'thread' => [
                ['staff', [1, 8], 'Olá, {nome}! Vimos que os e-mails de redefinição estavam sendo barrados temporariamente pelo seu provedor. Enviamos um novo link agora. Pode conferir a caixa de entrada e o spam e nos dizer se chegou?'],
                ['user', [1, 6], 'Chegou! Consegui redefinir a senha e entrar. Obrigada!'],
                ['staff', [1, 5], 'Ótimo! Vamos marcar como resolvido. Se acontecer de novo, é só nos chamar.'],
            ],
        ],
        [
            'key' => 'gpx', 'slug' => 'lucas.pimentel', 'status' => 'pending', 'priority' => 'medium', 'age' => [4, 9],
            'subject' => 'Importei um GPX e a distância ficou errada',
            'message' => 'Importei o arquivo GPX da minha trilha de domingo e o app mostrou 11,2 km, mas o relógio marcou 14,6 km. O tempo e o ganho de elevação ficaram certos. Tem como corrigir?',
            'thread' => [
                ['staff', [2, 16], 'Olá, {nome}! Obrigado pelo detalhe. Em trilhas com muitas curvas fechadas, o GPX exportado às vezes tem menos pontos e a distância calculada fica menor que a do relógio. Pode nos dizer o modelo do relógio e se a gravação estava em modo inteligente ou a cada segundo?'],
                ['user', [3, 22], 'É um Garmin Forerunner 255, gravação inteligente. Vou exportar de novo o arquivo original e mando por aqui.'],
                ['staff', [2, 10], 'Perfeito, isso ajuda bastante. Estamos analisando o arquivo e avisamos aqui assim que tivermos um retorno.'],
            ],
        ],
        [
            'key' => 'delete-account', 'slug' => 'beatriz.nogueira', 'status' => 'pending', 'priority' => 'medium', 'age' => [3, 8],
            'subject' => 'Solicitação de exclusão da minha conta e dos meus dados',
            'message' => 'Gostaria de excluir minha conta e todos os dados associados (atividades, fotos e mensagens), conforme a LGPD. Podem me confirmar como fica o procedimento?',
            'thread' => [
                ['staff', [2, 12], 'Olá, {nome}! Registramos o seu pedido. A exclusão é definitiva: removemos atividades, fotos, mensagens e vínculos com outros atletas, e não é possível recuperar depois. Para confirmar que o pedido é seu, pode responder aqui com "confirmo a exclusão"? Se quiser guardar algo, dá para exportar seus dados antes.'],
            ],
        ],
        [
            'key' => 'bike-time', 'slug' => 'thiago.cavalcanti', 'status' => 'pending', 'priority' => 'high', 'age' => [5, 12],
            'subject' => 'Pedal de 3h aparece com 1h12 no app',
            'message' => 'Fiz um pedal de 62 km no sábado e o app registrou só 1h12 de duração, com velocidade média absurda (51 km/h). O ciclocomputador marcou 3h05. Parece que o app parou de contar quando bloqueei a tela.',
            'thread' => [
                ['staff', [1, 9], 'Olá, {nome}! Sentimos pelo problema. Pelo que você descreve, a gravação pode ter sido pausada pelo sistema com a tela bloqueada. Qual o modelo do celular e a versão do Android ou iOS? E a economia de bateria estava ativada para o app?'],
                ['user', [2, 14], 'Galaxy S23, Android 14. A economia de bateria estava no modo "otimizado", acho que é o padrão.'],
                ['staff', [3, 20], 'Obrigado! Isso bate com o que estamos investigando: alguns aparelhos suspendem o app em segundo plano. Enquanto corrigimos, desative a otimização de bateria para o Ora Run nas configurações do Android. Vamos manter o chamado aberto e avisar quando houver uma atualização.'],
            ],
        ],
        [
            'key' => 'splits', 'slug' => 'juliana.menezes', 'status' => 'closed', 'priority' => 'low', 'age' => [20, 34],
            'subject' => 'Sugestão: mostrar as parciais por quilômetro',
            'message' => 'Adoro o app! Fica uma sugestão: mostrar as parciais (splits) por km depois do treino, com o pace de cada uma. Ajuda muito a ver onde eu abro demais.',
            'thread' => [
                ['staff', [3, 20], 'Oi, {nome}! Obrigado pela sugestão, ela é muito pedida por quem treina com controle de ritmo. Registramos na nossa lista de melhorias e avisamos por aqui quando houver novidade.'],
                ['user', [2, 16], 'Fico no aguardo, valeu!'],
                ['staff', [2, 12], 'Combinado! Vamos encerrar o chamado, mas a sugestão continua registrada.'],
            ],
        ],
        [
            'key' => 'praise', 'slug' => 'felipe.araujo', 'status' => 'closed', 'priority' => 'low', 'age' => [12, 30],
            'subject' => 'Só passando para elogiar',
            'message' => 'Não é um problema, é um elogio: usei vários apps nos últimos anos e o Ora Run é o que melhor mostra a evolução do meu ritmo. Quebrei meu recorde de 10 km semana passada acompanhando tudo por aqui. Parabéns ao time!',
            'thread' => [
                ['staff', [2, 18], 'Oi, {nome}! Que mensagem boa de receber, muito obrigado! Parabéns pelo novo recorde nos 10 km. Vamos compartilhar o elogio com o time. Bons treinos!'],
            ],
        ],
        [
            'key' => 'city', 'slug' => 'larissa.fontes', 'status' => 'resolved', 'priority' => 'low', 'age' => [30, 42],
            'subject' => 'Cidade antiga ainda aparece nas sugestões de clubes',
            'message' => 'Mudei de Joinville para Florianópolis e já troquei a cidade no perfil, mas as sugestões de clubes continuam mostrando só os de Joinville.',
            'thread' => [
                ['staff', [3, 22], 'Olá, {nome}! A cidade do seu perfil está correta. As sugestões de clubes também levam em conta o local das suas últimas atividades, então devem se ajustar nas próximas corridas. Se quiser acelerar, deixe a localização ativada durante o treino.'],
                ['user', [4, 30], 'Entendi, faz sentido! Depois do treino de hoje já apareceram os clubes daqui.'],
                ['staff', [1, 6], 'Que bom! Vamos marcar como resolvido. Boas corridas na ilha!'],
            ],
        ],
        [
            'key' => 'notifications', 'slug' => 'gustavo.ferraz', 'status' => 'open', 'priority' => 'medium', 'age' => [0, 1],
            'subject' => 'Não recebo aviso de curtidas e comentários',
            'message' => 'Desde ontem não chega mais nenhuma notificação de curtida ou comentário, mas vejo tudo quando abro o app. Já conferi nas configurações do celular e está tudo ligado.',
            'thread' => [],
        ],
        [
            'key' => 'weight', 'slug' => 'patricia.lacerda', 'status' => 'resolved', 'priority' => 'low', 'age' => [15, 28],
            'subject' => 'Erro ao salvar o peso no perfil',
            'message' => 'Quando toco em salvar o perfil aparece "erro ao salvar" toda vez que mudo o peso. Só acontece com o peso, o resto salva normalmente.',
            'thread' => [
                ['staff', [2, 16], 'Olá, {nome}! Conseguimos reproduzir: o campo estava recusando valores com vírgula (por exemplo, 68,5). Pode tentar com ponto (68.5)? Já abrimos a correção.'],
                ['user', [2, 14], 'Com ponto funcionou! Obrigada.'],
                ['staff', [1, 8], 'Ótimo! A correção sai em uma próxima atualização. Vamos marcar como resolvido.'],
            ],
        ],
        [
            'key' => 'join-club', 'slug' => 'andre.vasconcelos', 'status' => 'resolved', 'priority' => 'low', 'age' => [24, 40],
            'subject' => 'Como entro em um clube de corrida da minha cidade?',
            'message' => 'Sou iniciante e queria correr com um grupo aqui em Goiânia. Vi que o app tem clubes, mas não achei como entrar. Pode me explicar?',
            'thread' => [
                ['staff', [2, 14], 'Olá, {nome}! Na aba de clubes, busque pelo nome ou pela cidade, abra o clube e toque em "Participar". Nos clubes fechados, o pedido fica pendente até um administrador aprovar. Boa corrida!'],
                ['user', [3, 26], 'Achei um aqui da minha região e já pedi para entrar. Valeu!'],
            ],
        ],
        [
            'key' => 'map-crash', 'slug' => 'renata.monteiro', 'status' => 'open', 'priority' => 'high', 'age' => [1, 2],
            'subject' => 'App fecha sozinho ao abrir o mapa da atividade',
            'message' => 'Toda vez que abro uma caminhada gravada e toco no mapa, o app fecha. Começou depois da atualização de ontem.',
            'thread' => [
                ['staff', [1, 5], 'Olá, {nome}! Obrigado por avisar. Qual o modelo do seu celular e a versão do sistema? Se puder, diga também se acontece com todas as atividades ou só com algumas.'],
                ['user', [1, 8], 'Moto G54, Android 14. Acontece com todas, até as mais antigas.'],
            ],
        ],
        [
            'key' => 'cancel', 'slug' => 'tatiane.mendes', 'status' => 'pending', 'priority' => 'medium', 'age' => [6, 13],
            'subject' => 'Como cancelar a assinatura antes da próxima cobrança?',
            'message' => 'Vou pausar os treinos por uns meses por causa de uma cirurgia e não queria ser cobrada na renovação. Como cancelo? Não achei a opção.',
            'thread' => [
                ['staff', [2, 18], 'Olá, {nome}! Desejamos uma ótima recuperação. O cancelamento vale a partir do fim do período já pago, então você continua com os recursos premium até lá. Se preferir, cancelamos por aqui: basta confirmar respondendo esta mensagem.'],
            ],
        ],
        [
            'key' => 'failed-card', 'slug' => 'matheus.kowalski', 'status' => 'resolved', 'priority' => 'medium', 'age' => [6, 20],
            'subject' => 'Cobrança recusada, já troquei o cartão',
            'message' => 'Recebi um aviso de que a cobrança da assinatura foi recusada. O cartão antigo venceu e já cadastrei outro. Ela vai tentar de novo sozinha ou preciso fazer alguma coisa?',
            'thread' => [
                ['staff', [2, 5], 'Olá, {nome}! Isso mesmo: o banco recusou a renovação porque o cartão antigo estava vencido. Com o novo cartão cadastrado, fazemos uma nova tentativa automática nos próximos dias, sem custo extra e sem você perder o acesso premium.'],
                ['user', [2, 6], 'Beleza, aguardo então.'],
                ['staff', [1, 2], 'A nova tentativa foi aprovada no cartão novo e a assinatura está em dia. Vamos marcar como resolvido!'],
            ],
        ],
        [
            'key' => 'segment', 'slug' => 'vinicius.rezende', 'status' => 'open', 'priority' => 'medium', 'age' => [0, 2],
            'subject' => 'Meu tempo no segmento da Pampulha não apareceu',
            'message' => 'Corri o contorno da Lagoa da Pampulha hoje cedo e o segmento "Volta da Pampulha" não aparece no ranking nem dentro da atividade. O GPS estava normal, a rota ficou certinha no mapa.',
            'thread' => [],
        ],
        [
            'key' => 'photo-upload', 'slug' => 'sabrina.lopes', 'status' => 'closed', 'priority' => 'medium', 'age' => [25, 44],
            'subject' => 'Foto não carrega ao publicar no feed',
            'message' => 'Tento postar a foto da corrida e fica carregando até dar erro. Com uma foto menor às vezes vai.',
            'thread' => [
                ['staff', [2, 16], 'Olá, {nome}! Verificamos e existe um limite de tamanho no envio de imagens: fotos muito pesadas podem falhar em conexão fraca. Tente enviar no Wi-Fi ou com a foto em tamanho reduzido. Já registramos para melhorar a mensagem de erro.'],
                ['user', [3, 24], 'No Wi-Fi funcionou. Valeu!'],
                ['staff', [2, 10], 'Que bom! Vamos encerrar o chamado por aqui.'],
            ],
        ],
        [
            'key' => 'export', 'slug' => 'rodrigo.teixeira', 'status' => 'open', 'priority' => 'low', 'age' => [0, 2],
            'subject' => 'Sugestão: exportar todas as atividades em GPX ou CSV',
            'message' => 'Treino há anos e queria baixar o histórico completo em GPX ou CSV para analisar em planilha. Existe essa opção ou dá para incluir?',
            'thread' => [],
        ],
    ];

    /** Textos de denúncia por tipo e motivo (`{autor}` = primeiro nome de quem foi denunciado). */
    private const REPORT_DETAILS = [
        'post' => [
            'Spam' => ['Post de propaganda com link de venda, parece mais anúncio do que treino.', 'É a terceira vez que {autor} publica o mesmo anúncio. Só divulgação, nada de corrida.'],
            'Conteúdo inadequado' => ['O texto tem palavrões e provocações que não combinam com a comunidade.', 'A foto e a legenda me pareceram impróprias para um app de esporte.'],
            'Informação falsa' => ['Está passando informação errada sobre dieta e suplementos como se fosse regra para todo mundo.', 'Dá a entender que remédio para emagrecer substitui treino. Pode prejudicar quem está começando.'],
            'Assédio ou bullying' => ['Faz piada com o corpo e o ritmo de outros corredores, o que constrange quem está começando.'],
            'Outro' => ['O post usa a foto de uma prova como se fosse de {autor}, mas ela circula na internet há tempos.', 'Acho que esse conteúdo não deveria estar visível para todo mundo.'],
        ],
        'comment' => [
            'Spam' => ['Comentário repetido em vários posts oferecendo seguidores e um link externo.'],
            'Conteúdo inadequado' => ['Comentário agressivo, com ofensas pessoais a quem postou.'],
            'Assédio ou bullying' => ['Comentário debochando do pace de outra pessoa no post dela. Já é a segunda vez.', 'Fica provocando a pessoa em todo post. Ela já pediu para parar.'],
            'Informação falsa' => ['Comentário afirmando que treinar em jejum todo dia é seguro para qualquer pessoa, sem nenhum cuidado.'],
            'Outro' => ['Comentário fora de contexto que só serve para criar confusão no post.'],
        ],
        'activity' => [
            'Informação falsa' => ['O pace dessa atividade é impossível para uma corrida a pé, parece ter sido feita de bicicleta ou de carro, e ela entra no ranking dos segmentos.'],
            '*' => ['Essa atividade parece ter dados que não batem com o percurso.'],
        ],
    ];

    public function name(): string
    {
        return 'operations';
    }

    public function dependsOn(): array
    {
        return ['users', 'feed', 'activities'];
    }

    public function run(ShowcaseContext $ctx): void
    {
        $payments = $this->planPayments($ctx);
        $this->insertPayments($ctx, $payments['rows']);

        $tickets = $this->createTickets($ctx, $payments['marks']);
        $this->createReports($ctx);
        $this->createPanelNotifications($ctx, $tickets);
    }

    // -- Assinaturas: histórico de cobranças -----------------------------------------------------------------------

    /**
     * Planeja as cobranças (sem tocar no banco): uma por ciclo desde a assinatura fictícia de cada pagante, com o valor
     * do plano ativo do período. Marca também a cobrança duplicada (estornada) e a recusada (seguida de nova tentativa),
     * que os chamados correspondentes usam como referência de data.
     *
     * @return array{rows: list<array<string, mixed>>, marks: array<string, CarbonImmutable>}
     */
    private function planPayments(ShowcaseContext $ctx): array
    {
        $rng = $ctx->rng();
        $now = $ctx->now();

        $prices = [
            'monthly' => SubscriptionPlan::active()->where('billing_period', 'monthly')->orderBy('id')->first(['price', 'currency']),
            'annual' => SubscriptionPlan::active()->whereIn('billing_period', ['yearly', 'annual'])->orderBy('id')->first(['price', 'currency']),
        ];

        $retryHours = $rng->int(3, 20);
        $rows = [];
        $marks = [];
        $users = $ctx->users();

        foreach ($ctx->personas() as $slug => $persona) {
            if (! in_array($persona['plan'], ['monthly', 'annual'], true) || ! $users->has($slug) || ! $prices[$persona['plan']]) {
                continue;
            }

            $subscription = DB::table('subscriptions')->where('stripe_id', 'sub_showcase_'.substr(sha1($slug), 0, 16))->first();
            if (! $subscription) {
                continue;
            }

            $plan = $prices[$persona['plan']];
            $start = CarbonImmutable::parse($subscription->created_at);
            $cycles = [];
            for ($n = 0; ; $n++) {
                $at = $persona['plan'] === 'monthly' ? $start->addMonthsNoOverflow($n) : $start->addYearsNoOverflow($n);
                if ($at->greaterThan($now->subMinutes(5))) {
                    break;
                }
                $cycles[$n] = $at;
            }

            $row = fn (string $key, CarbonImmutable $at, string $status, ?CarbonImmutable $updated = null) => [
                'user_id' => $users[$slug]->id,
                'subscription_id' => $subscription->stripe_id,
                'stripe_payment_id' => 'pi_showcase_'.substr(sha1($slug.'|'.$key), 0, 24),
                'amount' => (int) $plan->price,
                'currency' => $plan->currency ?: 'BRL',
                'status' => $status,
                'invoice_url' => null,
                'created_at' => $at,
                'updated_at' => $updated ?? $at,
            ];

            $failedCycle = null;
            $dupCycle = null;
            if ($slug === self::FAILED_SLUG) {
                $failedCycle = $this->lastCycle($cycles, $now->subDays(4), 1);
            }
            if ($slug === self::REFUND_SLUG) {
                $dupCycle = $this->lastCycle($cycles, $now->subDays(3), 1);
            }

            foreach ($cycles as $n => $at) {
                if ($n === $failedCycle) {
                    // Cartão vencido: a cobrança falha e a nova tentativa, com o cartão novo, passa dias depois.
                    $rows[] = $row('c'.$n.'-failed', $at, 'failed');
                    $retryAt = $at->addDays(3)->addHours($retryHours);
                    $rows[] = $row('c'.$n.'-retry', $retryAt, 'succeeded');
                    $marks['failed'] = $at;
                    $marks['retry'] = $retryAt;

                    continue;
                }

                $rows[] = $row('c'.$n, $at, 'succeeded');

                if ($n === $dupCycle) {
                    // Duas cobranças iguais minutos depois uma da outra; a segunda é estornada quando o chamado é atendido.
                    $dupAt = $at->addMinutes(4);
                    $rows[] = $row('c'.$n.'-dup', $dupAt, 'refunded', $dupAt);
                    $marks['duplicate'] = $dupAt;
                }
            }
        }

        return ['rows' => $rows, 'marks' => $marks];
    }

    /** Último ciclo (índice) cuja data é anterior ao limite e cujo índice é ao menos `$min`. */
    private function lastCycle(array $cycles, CarbonImmutable $limit, int $min): ?int
    {
        $found = null;
        foreach ($cycles as $n => $at) {
            if ($n >= $min && $at->lessThanOrEqualTo($limit)) {
                $found = $n;
            }
        }

        return $found;
    }

    /** @param  list<array<string, mixed>>  $rows */
    private function insertPayments(ShowcaseContext $ctx, array $rows): void
    {
        foreach ($rows as $row) {
            $existing = DB::table('payment_histories')->where('stripe_payment_id', $row['stripe_payment_id'])->value('id');
            if ($existing) {
                $ctx->track('payment_histories', $existing);

                continue;
            }

            $ctx->insertTracked('payment_histories', $row);
        }
    }

    // -- Suporte -----------------------------------------------------------------------------------------------------

    /**
     * Cria os chamados e as respostas. As datas seguem o SLA: primeira resposta da equipe em horário comercial, de 1 a
     * ~20h depois; chamados abertos são recentes e os resolvidos/fechados têm a última resposta da equipe.
     *
     * @param  array<string, CarbonImmutable>  $marks
     * @return list<array{id: int, ticket_id: string, subject: string, status: string, created_at: CarbonImmutable}>
     */
    private function createTickets(ShowcaseContext $ctx, array $marks): array
    {
        $rng = $ctx->rng();
        $now = $ctx->now();
        $users = $ctx->users();
        $staff = $ctx->owner() ?? $users->get('claudia.ribeiro');

        // Quando a data depende da cobrança (chamado sobre estorno / cartão recusado), ela vem do plano de cobranças.
        $anchors = [
            'refund' => isset($marks['duplicate']) ? [$marks['duplicate']->addDay()->addHours(3), null] : null,
            'failed-card' => isset($marks['failed']) ? [$marks['failed']->addHours(8), $marks['retry']->addHour()] : null,
        ];

        $created = [];
        foreach (self::TICKETS as $spec) {
            // Todos os sorteios acontecem antes de qualquer consulta, para o resultado não depender do banco.
            $createdAt = $ctx->moment($spec['age'][1], $spec['age'][0], self::WRITING_HOURS);
            $delays = [];
            foreach ($spec['thread'] as $entry) {
                $delays[] = [$rng->int($entry[1][0], $entry[1][1]), $rng->int(0, 59)];
            }

            $user = $users->get($spec['slug']);
            if (! $user) {
                continue;
            }

            $finalAt = null;
            if ($anchors[$spec['key']] ?? null) {
                [$createdAt, $finalAt] = $anchors[$spec['key']];
            }
            $createdAt = $this->capped($ctx, $createdAt->greaterThan($user->created_at) ? $createdAt : CarbonImmutable::instance($user->created_at)->addHours(2));

            // Linha do tempo: cada resposta depois da anterior; a equipe só responde em horário comercial.
            $thread = [];
            $previous = $createdAt;
            foreach ($spec['thread'] as $i => [$who, , $text]) {
                $at = $previous->addHours($delays[$i][0])->addMinutes($delays[$i][1]);
                if ($who === 'staff') {
                    $at = $this->businessHours($at);
                }
                $at = $this->capped($ctx, $at->lessThan($previous->addMinutes(3)) ? $previous->addMinutes(3) : $at);
                $thread[] = ['who' => $who, 'text' => $text, 'at' => $at];
                $previous = $at;
            }
            if ($finalAt && $thread !== []) {
                $last = array_key_last($thread);
                $thread[$last]['at'] = $this->capped($ctx, $this->businessHours($finalAt->greaterThan($previous) ? $finalAt : $previous));
            }

            $ticketId = 'TICKET-'.strtoupper(substr(sha1('showcase-ticket-'.$spec['key']), 0, 13));
            $supportId = DB::table('supports')->where('ticket_id', $ticketId)->value('id');
            $updatedAt = $thread === [] ? $createdAt : end($thread)['at'];

            if ($supportId) {
                $ctx->track('supports', $supportId);
            } else {
                $supportId = $ctx->insertTracked('supports', [
                    'user_id' => $user->id,
                    'ticket_id' => $ticketId,
                    'subject' => $spec['subject'],
                    'message' => $spec['message'],
                    'status' => $spec['status'],
                    'priority' => $spec['priority'],
                    'created_at' => $createdAt,
                    'updated_at' => $updatedAt,
                ]);
            }

            $firstName = explode(' ', $ctx->persona($spec['slug'])['name'])[0];
            foreach ($thread as $reply) {
                $author = $reply['who'] === 'staff' ? $staff : $user;
                if (! $author) {
                    continue;
                }

                $message = str_replace('{nome}', $firstName, $reply['text']);
                $existing = DB::table('support_replies')->where('support_id', $supportId)->where('message', $message)->value('id');
                if ($existing) {
                    $ctx->track('support_replies', $existing);

                    continue;
                }

                $ctx->insertTracked('support_replies', [
                    'support_id' => $supportId,
                    'user_id' => $author->id,
                    'message' => $message,
                    'attachment' => null,
                    'created_at' => $reply['at'],
                    'updated_at' => $reply['at'],
                ]);
            }

            $created[] = ['id' => (int) $supportId, 'ticket_id' => $ticketId, 'subject' => $spec['subject'], 'status' => $spec['status'], 'created_at' => $createdAt];
        }

        return $created;
    }

    private function capped(ShowcaseContext $ctx, CarbonImmutable $at): CarbonImmutable
    {
        return $at->greaterThan($ctx->now()) ? $ctx->now() : $at;
    }

    /** Equipe responde entre 8h e 20h: fora disso vai para 8h (madrugada) ou 9h do dia seguinte (noite). */
    private function businessHours(CarbonImmutable $at): CarbonImmutable
    {
        if ($at->hour < 8) {
            return $at->setTime(8, $at->minute);
        }
        if ($at->hour >= 20) {
            return $at->addDay()->setTime(9, $at->minute);
        }

        return $at;
    }

    // -- Denúncias ---------------------------------------------------------------------------------------------------

    private function createReports(ShowcaseContext $ctx): void
    {
        $rng = $ctx->rng();
        $users = $ctx->users();
        $slugById = $users->map(fn (User $user) => $user->id)->flip()->all();
        $personas = $ctx->personas();

        $hidden = fn (User $user) => $user->isSuspended();
        $blocks = [];
        foreach (DB::table('blocked_users')->whereIn('user_id', array_keys($slugById))->get(['user_id', 'blocked_user_id']) as $block) {
            $blocks[$block->user_id.':'.$block->blocked_user_id] = true;
        }

        // Alvos existentes agora (os módulos feed/activities rodaram antes): posts e comentários marcados como
        // `reportable` pelo módulo Feed vêm primeiro; atividades só as públicas; sempre de autores demo visíveis.
        $targets = [
            'post' => $this->contentTargets($ctx, 'posts', 'posts', $slugById, $personas, $users),
            'comment' => $this->contentTargets($ctx, 'comments', 'comments', $slugById, $personas, $users),
            'activity' => $this->contentTargets($ctx, 'activities', 'activities', $slugById, $personas, $users),
        ];
        $picked = [
            'post' => $this->pickTargets($rng, $targets['post'], 6),
            'comment' => $this->pickTargets($rng, $targets['comment'], 3),
            'activity' => $this->pickTargets($rng, $targets['activity'], 1),
        ];

        // Quem bloqueou as contas banida/suspensa é quem as denuncia (coerente: bloqueou e denunciou).
        $blockersOf = function (?string $slug) use ($users): array {
            if (! $slug || ! $users->has($slug)) {
                return [];
            }

            return DB::table('blocked_users')->where('blocked_user_id', $users[$slug]->id)->orderBy('id')->pluck('user_id')->map(fn ($id) => (int) $id)->all();
        };
        $banned = Personas::withTrait('banned')[0] ?? null;
        $suspended = Personas::withTrait('suspended')[0] ?? null;
        $bannedBlockers = $blockersOf($banned);

        // Plano das 14 denúncias, na ordem em que são gravadas.
        $plan = [];
        $plan[] = ['kind' => 'user', 'slug' => $banned, 'status' => 'resolved', 'age' => [36, 44], 'reason' => 'Assédio ou bullying', 'details' => 'Depois que comentei no treino dele, ficou me mandando mensagens agressivas e continuou mesmo eu pedindo para parar.', 'prefer' => $bannedBlockers[0] ?? null];
        $plan[] = ['kind' => 'user', 'slug' => $banned, 'status' => 'resolved', 'age' => [30, 38], 'reason' => 'Spam', 'details' => 'Manda o mesmo link de venda de um "plano de treino milagroso" nos comentários de vários atletas.', 'prefer' => $bannedBlockers[1] ?? null];
        $plan[] = ['kind' => 'user', 'slug' => $suspended, 'status' => 'resolved', 'age' => [18, 26], 'reason' => 'Informação falsa', 'details' => 'Oferece planilhas de treino pagas por fora do app e se apresenta como profissional de educação física, mas não encontrei registro dela.', 'prefer' => ($blockersOf($suspended)[0] ?? null)];

        $eligibleUsers = array_values(array_filter($personas, fn ($p) => $p['status'] === 'active' && array_intersect(['influencer', 'moderator', 'new_account', 'private'], $p['traits']) === []));
        $plan[] = ['kind' => 'user', 'slug' => $rng->pick($eligibleUsers)['slug'], 'status' => 'pending', 'age' => [1, 4], 'reason' => 'Informação falsa', 'details' => 'O nome e a foto parecem copiados de outro perfil. Pode ser conta duplicada.', 'prefer' => null];

        $contentSlots = [
            ['post', 'pending', [0, 3], 'Spam'], ['post', 'pending', [2, 7], 'Conteúdo inadequado'], ['post', 'pending', [4, 9], 'Informação falsa'],
            ['post', 'reviewed', [9, 16], 'Assédio ou bullying'], ['post', 'reviewed', [12, 20], 'Spam'], ['post', 'resolved', [16, 28], 'Outro'],
            ['comment', 'pending', [0, 5], 'Assédio ou bullying'], ['comment', 'pending', [3, 8], 'Conteúdo inadequado'], ['comment', 'resolved', [14, 30], 'Spam'],
            ['activity', 'pending', [1, 6], 'Informação falsa'],
        ];
        $counters = ['post' => 0, 'comment' => 0, 'activity' => 0];
        foreach ($contentSlots as [$kind, $status, $age, $reason]) {
            $target = $picked[$kind][$counters[$kind]++] ?? null;
            $plan[] = ['kind' => $kind, 'target' => $target, 'status' => $status, 'age' => $age, 'reason' => $reason, 'details' => null, 'prefer' => null];
        }

        $used = [];
        foreach ($plan as $slot) {
            // Sorteios por denúncia, sempre na mesma ordem.
            $createdAt = $ctx->moment($slot['age'][1], $slot['age'][0], self::WRITING_HOURS);
            $reviewHours = $rng->int(3, 52);
            $reporterPick = $rng->int(0, 9999);
            $detailPick = $rng->int(0, 9999);
            $withDetails = $rng->chance(0.75);

            if ($slot['kind'] === 'user') {
                $reported = $slot['slug'] ? $users->get($slot['slug']) : null;
                if (! $reported) {
                    continue;
                }
                $reportable = null;
                $reportedId = $reported->id;
                $reason = $slot['reason'];
                $details = $slot['details'];
                $contentAt = null;
                $targetKey = 'user:'.$reportedId;
            } else {
                $target = $slot['target'];
                if (! $target) {
                    continue;
                }
                $reportable = $target['type'];
                $reportedId = $target['user_id'];
                $reason = in_array($target['reason'] ?? null, self::REPORT_REASONS, true) ? $target['reason'] : $slot['reason'];
                $firstName = explode(' ', $personas[$slugById[$reportedId] ?? '']['name'] ?? 'a pessoa')[0];
                $details = $target['details'] ?? $this->reportDetails($slot['kind'], $reason, $firstName, $detailPick);
                $details = $withDetails ? $details : null;
                $contentAt = $target['created_at'];
                $targetKey = $slot['kind'].':'.$target['id'];
            }

            $reporter = $this->reporter($users, $hidden, $blocks, $used, $targetKey, $reportedId, $reporterPick, $slot['prefer'] ?? null, $slot['kind'] === 'user' && $slot['status'] === 'resolved' && $slot['prefer']);
            if (! $reporter) {
                continue;
            }
            $used[$reporter->id.'|'.$targetKey] = true;

            // Depois de o conteúdo existir e de a conta de quem denuncia ter sido criada.
            foreach (array_filter([$contentAt, $reporter->created_at]) as $floor) {
                $floor = CarbonImmutable::parse($floor)->addHours(2);
                if ($createdAt->lessThan($floor)) {
                    $createdAt = $floor;
                }
            }
            $createdAt = $this->capped($ctx, $createdAt);
            $updatedAt = $slot['status'] === 'pending' ? $createdAt : $this->capped($ctx, $this->businessHours($createdAt->addHours($reviewHours)));

            $this->insertReport($ctx, [
                'reporter_id' => $reporter->id,
                'reported_user_id' => $reportedId,
                'reported_message_id' => null,
                'reportable_type' => $reportable,
                'reportable_id' => $reportable ? $slot['target']['id'] : null,
                'reason' => $reason,
                'details' => $details,
                'status' => $slot['status'],
                'created_at' => $createdAt,
                'updated_at' => $updatedAt,
            ]);
        }
    }

    private function morphClass(string $kind): string
    {
        $class = match ($kind) {
            'post' => Post::class,
            'comment' => Comment::class,
            default => Activity::class,
        };

        return (new $class)->getMorphClass();
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function insertReport(ShowcaseContext $ctx, array $row): void
    {
        $query = DB::table('reports')->where('reporter_id', $row['reporter_id'])->where('reason', $row['reason']);
        $query = $row['reportable_type']
            ? $query->where('reportable_type', $row['reportable_type'])->where('reportable_id', $row['reportable_id'])
            : $query->where('reported_user_id', $row['reported_user_id'])->whereNull('reportable_type')->whereNull('reported_message_id');

        $existing = $query->value('id');
        if ($existing) {
            $ctx->track('reports', $existing);

            return;
        }

        $ctx->insertTracked('reports', $row);
    }

    private function reportDetails(string $kind, string $reason, string $author, int $pick): string
    {
        $options = self::REPORT_DETAILS[$kind][$reason] ?? self::REPORT_DETAILS[$kind]['*'] ?? self::REPORT_DETAILS['post']['Outro'];

        return str_replace('{autor}', $author, $options[$pick % count($options)]);
    }

    /**
     * Quem denuncia: uma conta visível, que não seja o autor, sem bloqueio com ele (exceto quem bloqueou a conta
     * banida/suspensa, que a denuncia por isso) e que ainda não tenha denunciado o mesmo alvo.
     *
     * @param  Collection<string, User>  $users
     * @param  array<string, true>  $blocks
     * @param  array<string, true>  $used
     */
    private function reporter(Collection $users, callable $hidden, array $blocks, array $used, string $targetKey, int $authorId, int $pick, ?int $prefer, bool $allowBlocked): ?User
    {
        $candidates = $users->filter(function (User $user) use ($hidden, $blocks, $used, $targetKey, $authorId, $allowBlocked) {
            if ($user->id === $authorId || $hidden($user) || isset($used[$user->id.'|'.$targetKey])) {
                return false;
            }

            return $allowBlocked || ! (isset($blocks[$user->id.':'.$authorId]) || isset($blocks[$authorId.':'.$user->id]));
        })->sortBy('id')->values();

        if ($prefer && ($preferred = $candidates->firstWhere('id', $prefer))) {
            return $preferred;
        }

        return $candidates->isEmpty() ? null : $candidates[$pick % $candidates->count()];
    }

    /**
     * Conteúdo denunciável existente: `[id, user_id, created_at, flagged, reason?, details?]`. Só autores demo visíveis
     * e não moderadores; posts e atividades apenas públicos.
     *
     * @param  array<int, string>  $slugById
     * @return list<array<string, mixed>>
     */
    private function contentTargets(ShowcaseContext $ctx, string $table, string $type, array $slugById, array $personas, Collection $users): array
    {
        $ids = array_map('intval', $ctx->tracked($table));
        if ($ids === []) {
            return [];
        }

        $extras = DB::table('showcase_records')->where('table_name', $table)->pluck('extra', 'record_id');
        $kind = ['posts' => 'post', 'comments' => 'comment', 'activities' => 'activity'][$table];

        $rows = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            $columns = ['id', 'user_id', 'created_at'];
            if ($table !== 'comments') {
                $columns[] = 'privacy';
            }
            foreach (DB::table($table)->whereIn('id', $chunk)->get($columns) as $row) {
                $slug = $slugById[(int) $row->user_id] ?? false;
                $author = $slug === false ? null : $users->get($slug);
                $persona = $slug === false ? null : ($personas[$slug] ?? null);
                if (! $author || ! $persona || $author->isSuspended() || in_array('moderator', $persona['traits'], true)) {
                    continue;
                }
                if (isset($row->privacy) && $row->privacy !== 'public') {
                    continue;
                }

                $extra = json_decode((string) ($extras[(string) $row->id] ?? ''), true) ?: [];
                $rows[] = [
                    'id' => (int) $row->id,
                    'type' => $this->morphClass($kind),
                    'user_id' => (int) $row->user_id,
                    'created_at' => $row->created_at,
                    'flagged' => ! empty($extra['reportable']),
                    'reason' => is_string($extra['reason'] ?? null) ? $extra['reason'] : null,
                    'details' => is_string($extra['details'] ?? null) ? $extra['details'] : null,
                ];
            }
        }

        usort($rows, fn ($a, $b) => $a['id'] <=> $b['id']);

        return $rows;
    }

    /**
     * Sorteia até `$count` alvos de autores diferentes, os marcados como `reportable` primeiro.
     *
     * @param  list<array<string, mixed>>  $targets
     * @return list<array<string, mixed>>
     */
    private function pickTargets(ShowcaseRng $rng, array $targets, int $count): array
    {
        $flagged = array_values(array_filter($targets, fn ($t) => $t['flagged']));
        $others = array_values(array_filter($targets, fn ($t) => ! $t['flagged']));

        $picked = [];
        $authors = [];
        foreach ([...$rng->shuffle($flagged), ...$rng->shuffle($others)] as $target) {
            if (count($picked) >= $count) {
                break;
            }
            if (isset($authors[$target['user_id']])) {
                continue;
            }
            $authors[$target['user_id']] = true;
            $picked[] = $target;
        }

        return $picked;
    }

    // -- Avisos do sino do painel (do dono) --------------------------------------------------------------------------

    /**
     * Linhas em `notifications` do dono, no formato exato das classes `TicketCreated` e `UserRegistered` (o que o sino
     * do painel e a lista do app leem). Só linhas no banco: nada de `notify()`, então nada é enviado.
     *
     * @param  list<array{id: int, ticket_id: string, subject: string, status: string, created_at: CarbonImmutable}>  $tickets
     */
    private function createPanelNotifications(ShowcaseContext $ctx, array $tickets): void
    {
        $rng = $ctx->rng();
        $now = $ctx->now();
        $owner = $ctx->owner();

        $items = [];
        foreach ($tickets as $ticket) {
            $readDelay = $rng->int(1, 20);
            if ($ticket['created_at']->lessThan($now->subDays(21))) {
                continue;
            }
            $unread = in_array($ticket['status'], ['open', 'pending'], true) && $ticket['created_at']->greaterThan($now->subDays(10));
            $items[] = [
                'key' => 'ticket-'.$ticket['ticket_id'],
                'type' => TicketCreated::class,
                'data' => (new TicketCreated((object) ['ticket_id' => $ticket['ticket_id'], 'subject' => $ticket['subject']]))->toArray($owner ?? new User),
                'link' => route('support.show', $ticket['id'], false),
                'at' => $ticket['created_at'],
                'read_at' => $unread ? null : $this->capped($ctx, $ticket['created_at']->addHours($readDelay)),
            ];
        }

        $newest = $ctx->users()->sortByDesc(fn (User $user) => $user->created_at)->take(6);
        foreach ($newest as $user) {
            $readDelay = $rng->int(1, 20);
            $at = CarbonImmutable::instance($user->created_at);
            $items[] = [
                'key' => 'register-'.$user->email,
                'type' => UserRegistered::class,
                'data' => (new UserRegistered($user))->toArray($owner ?? new User),
                'link' => null,
                'at' => $at,
                'read_at' => $at->greaterThan($now->subDays(7)) ? null : $this->capped($ctx, $at->addHours($readDelay)),
            ];
        }

        if (! $owner) {
            return;
        }

        foreach ($items as $item) {
            $hash = md5('showcase-notification-'.$item['key']);
            $id = substr($hash, 0, 8).'-'.substr($hash, 8, 4).'-'.substr($hash, 12, 4).'-'.substr($hash, 16, 4).'-'.substr($hash, 20, 12);

            if (! DB::table('notifications')->where('id', $id)->exists()) {
                $data = $item['data'];
                $data['time'] = $item['at']->toIso8601String();
                if ($item['link']) {
                    $data['link'] = $item['link'];
                }

                DB::table('notifications')->insert([
                    'id' => $id,
                    'type' => $item['type'],
                    'notifiable_type' => $owner->getMorphClass(),
                    'notifiable_id' => $owner->id,
                    'data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'read_at' => $item['read_at'],
                    'created_at' => $item['at'],
                    'updated_at' => $item['at'],
                ]);
            }
            $ctx->track('notifications', $id);
        }
    }
}

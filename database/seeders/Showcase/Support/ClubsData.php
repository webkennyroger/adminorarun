<?php

namespace Database\Seeders\Showcase\Support;

/**
 * Conteúdo do módulo Clubs do showcase (dados puros): 14 clubes fictícios com descrição, criador/admins (slugs das
 * personas), afinidade de membros, treinos em grupo (ClubEvent) e posts do clube.
 *
 * Campos de cada clube:
 *  - key (estável, vira a chave do registro), name, category (as categorias que o app oferece: Corrida, Ciclismo,
 *    Trilha, Outros), public, creator, admins, description
 *  - home: cidades de afinidade (vazio = clube nacional; quem mora na região delas também pontua); strict: só moradores
 *    de `home` entram como membros; sports/levels: preferências; women_only; size [min, max]
 *  - age: [min, max] dias desde a criação; cover: categoria da foto de capa
 *  - events: treinos em grupo. `weekday` 1=segunda..7=domingo; `week` 0 = próxima ocorrência, 1 = a seguinte, -1 = a
 *    anterior (já aconteceu); `kind` = training|long|race|social; `cap` = limite de vagas; `full` = vagas esgotadas
 *  - posts: `by` = creator|admin|member; `photo` = categoria da foto (ou null); `days` = [mais antigo, mais recente]
 */
final class ClubsData
{
    /** Cidades da Grande São Paulo/Baixada Santista/Campinas: tratadas como "perto" entre si. */
    public const SAO_PAULO_REGION = ['São Paulo', 'Campinas', 'Santos'];

    /** Macrorregião de cada cidade do elenco: clubes de uma cidade atraem primeiro quem mora perto. */
    public const REGIONS = [
        'São Paulo' => 'SE', 'Campinas' => 'SE', 'Santos' => 'SE', 'Rio de Janeiro' => 'SE', 'Belo Horizonte' => 'SE', 'Vitória' => 'SE',
        'Curitiba' => 'S', 'Porto Alegre' => 'S', 'Florianópolis' => 'S',
        'Recife' => 'NE', 'Salvador' => 'NE', 'Fortaleza' => 'NE',
        'Brasília' => 'CO', 'Goiânia' => 'CO',
        'Manaus' => 'N',
    ];

    /** @return list<array<string, mixed>> */
    public static function clubs(): array
    {
        return [
            [
                'key' => 'maratonistas-42k', 'name' => 'Maratonistas 42K Brasil', 'category' => 'Corrida', 'public' => true,
                'creator' => 'rodrigo.teixeira', 'admins' => ['felipe.araujo', 'otavio.linhares'],
                'description' => "Grupo para quem corre, ou sonha correr, uma maratona completa. Trocamos planilhas, relatos de prova, estratégia de gel e hidratação nos longões e combinamos carona e hospedagem nas grandes maratonas do país (São Paulo, Rio, Curitiba, Porto Alegre).\n\nLongões de 24 a 32 km em ritmo entre 5:30 e 6:30/km. Pergunta boba aqui não existe.",
                'home' => [], 'sports' => ['corrida de rua'], 'levels' => ['avançado', 'elite-amador'], 'level_bonus' => 1.0, 'size' => [22, 26],
                'age' => [140, 165], 'cover' => 'run_race',
                'events' => [
                    ['key' => 'longao-30k', 'title' => 'Longão de 30 km na Lagoa do Taquaral', 'kind' => 'long', 'weekday' => 7, 'week' => 0, 'hour' => 6, 'minute' => 0,
                        'place' => 'Lagoa do Taquaral, Campinas', 'lat' => -22.8826, 'lng' => -47.0508, 'km' => 30, 'pace' => 'Ritmo de maratona: 5:30 a 6:00/km', 'by' => 'creator',
                        'description' => "Último longão grande antes do polimento. Dez voltas na lagoa mais a ida e volta pela Av. Heitor Penteado para fechar os 30 km.\n\nPonto de apoio com água e isotônico no portão 2; traga seu gel. Largada às 6h em ponto."],
                    ['key' => 'longao-24k', 'title' => 'Longão de 24 km com café da manhã', 'kind' => 'long', 'weekday' => 7, 'week' => -2, 'hour' => 6, 'minute' => 30,
                        'place' => 'Lagoa do Taquaral, Campinas', 'lat' => -22.8826, 'lng' => -47.0508, 'km' => 24, 'pace' => 'Ritmo confortável, 6:00 a 6:30/km', 'by' => 'creator',
                        'description' => 'Longão de volume sem pressa. Depois do treino, café da manhã coletivo na saída do parque para trocar ideia sobre as provas do segundo semestre.'],
                ],
                'posts' => [
                    ['by' => 'creator', 'photo' => null, 'days' => [20, 35],
                        'text' => 'Pessoal, calendário do segundo semestre fechado: Maratona de Curitiba, Maratona do Rio e a de Porto Alegre. Quem já tem inscrição me avisa aqui que eu monto a lista para combinar carona e hospedagem 🏃'],
                    ['by' => 'member', 'photo' => 'run_race', 'days' => [3, 12],
                        'text' => 'Fechei meu longão de 32 km no pace de prova e ainda deu para acelerar o último quilômetro em 5:10. Falta só o polimento chegar logo.'],
                    ['by' => 'member', 'photo' => null, 'days' => [1, 8],
                        'text' => 'Dúvida para quem já fez maratona: gel a cada 40 ou a cada 45 minutos? Estou usando de 45 e senti a queda de energia perto dos 30 km.'],
                ],
            ],
            [
                'key' => 'iniciantes-em-movimento', 'name' => 'Iniciantes em Movimento', 'category' => 'Corrida', 'public' => true,
                'creator' => 'aline.carvalho', 'admins' => ['claudia.ribeiro'],
                'description' => "Seus primeiros 5 km sem pressa e sem julgamento. Planilha de 8 semanas alternando caminhada e corrida, dúvidas sobre tênis, dor no joelho e motivação nos dias de preguiça.\n\nTreino coletivo aos sábados no Parque Barigui, em Curitiba, e roda de conversa online o resto da semana. Aqui ninguém fica para trás.",
                'home' => [], 'sports' => ['corrida de rua', 'caminhada'], 'levels' => ['iniciante'], 'level_bonus' => 1.5, 'size' => [24, 28],
                'age' => [110, 150], 'cover' => 'run_group',
                'events' => [
                    ['key' => 'treino-5k', 'title' => 'Treino 5K sem pressa no Barigui', 'kind' => 'training', 'weekday' => 6, 'week' => 0, 'hour' => 7, 'minute' => 30,
                        'place' => 'Parque Barigui, entrada da Av. Cândido Hartmann, Curitiba', 'lat' => -25.4260, 'lng' => -49.3070, 'km' => 5, 'pace' => 'Corre-caminha: 1 min correndo, 1 min andando', 'by' => 'creator', 'cap' => 18, 'full' => true,
                        'description' => "Vagas esgotadas (limite de 18 pessoas para o grupo não ficar espalhado). Fala com a gente no chat do clube se quiser entrar na lista de espera.\n\nTreino de 5 km no esquema corre-caminha. Leve água e chegue 10 minutos antes para o aquecimento."],
                    ['key' => 'treino-3k', 'title' => 'Treino de 3K e roda de conversa sobre tênis', 'kind' => 'training', 'weekday' => 6, 'week' => -1, 'hour' => 7, 'minute' => 30,
                        'place' => 'Parque Barigui, entrada da Av. Cândido Hartmann, Curitiba', 'lat' => -25.4260, 'lng' => -49.3070, 'km' => 3, 'pace' => 'Livre, cada um no seu ritmo', 'by' => 'creator',
                        'description' => 'Treino curto e, no fim, uma conversa sobre como escolher o primeiro tênis de corrida (tipo de pisada, amortecimento e orçamento).'],
                ],
                'posts' => [
                    ['by' => 'creator', 'photo' => null, 'days' => [2, 6],
                        'text' => 'Bem-vindas e bem-vindos de novo! Sábado é treino de 5K corre-caminha no Barigui, 7h30. Vai ter gente de todo ritmo, e quem quiser só caminhar também é muito bem-vindo. Confirma presença no evento 😊'],
                    ['by' => 'member', 'photo' => 'run_group', 'days' => [4, 15],
                        'text' => 'Hoje consegui correr 10 minutos sem parar pela primeira vez. Parece pouco, mas há dois meses eu não aguentava 2! Valeu, grupo 💛'],
                    ['by' => 'member', 'photo' => null, 'days' => [8, 25],
                        'text' => 'Qual tênis vocês recomendam para pisada pronada com orçamento de até R$ 500? Estou na dúvida entre dois modelos de entrada.'],
                ],
            ],
            [
                'key' => 'elas-na-rua', 'name' => 'Elas na Rua', 'category' => 'Corrida', 'public' => true,
                'creator' => 'priscila.andrade', 'admins' => ['fernanda.bastos', 'larissa.fontes'], 'women_only' => true,
                'description' => "Comunidade de corredoras de todo o Brasil. Trocamos dicas de segurança para treinar cedo, tênis para pé largo, corrida e ciclo menstrual, e organizamos treinos só de mulheres.\n\nNada de cobrança por pace: aqui o que vale é a constância e o café depois.",
                'home' => [], 'sports' => ['corrida de rua'], 'levels' => null, 'level_bonus' => 0.0, 'size' => [14, 16],
                'age' => [100, 135], 'cover' => 'run_group',
                'events' => [
                    ['key' => 'corrida-das-elas', 'title' => 'Corrida das Elas na Beira-Mar Norte', 'kind' => 'training', 'weekday' => 6, 'week' => 0, 'hour' => 7, 'minute' => 0,
                        'place' => 'Beira-Mar Norte, altura da Av. Rubens de Arruda Ramos, Florianópolis', 'lat' => -27.5857, 'lng' => -48.5372, 'km' => 8, 'pace' => 'Pace livre, grupos de 5:30, 6:30 e 7:30/km', 'by' => 'creator',
                        'description' => 'Treino só de mulheres, com apoio de uma corredora puxando cada grupo de ritmo. Quem estiver de outra cidade pode se juntar a qualquer grupo e depois nos conta como foi.'],
                    ['key' => 'cafe-pos-treino', 'title' => 'Café pós-treino das Elas', 'kind' => 'social', 'weekday' => 7, 'week' => 1, 'hour' => 9, 'minute' => 30,
                        'place' => 'Orla da Lagoa da Conceição, Florianópolis', 'lat' => -27.6050, 'lng' => -48.4660, 'km' => null, 'pace' => null, 'by' => 'admin',
                        'description' => 'Confraternização do grupo para fechar o mês: café da manhã na lagoa, troca de camisetas das provas e fotos. Cada uma leva algo para dividir.'],
                ],
                'posts' => [
                    ['by' => 'creator', 'photo' => null, 'days' => [18, 30],
                        'text' => 'Lembrete de segurança, meninas: treino cedinho? Avisem uma amiga da rota, levem o celular carregado e, se der, corram em dupla. Quem quiser dupla de treino na sua cidade, comenta aqui com bairro e horário!'],
                    ['by' => 'member', 'photo' => 'medal_finish', 'days' => [6, 20],
                        'text' => 'Primeira prova da vida concluída: 5K em 34 minutos e chorei na linha de chegada, sem vergonha nenhuma 😭 Valeu pelo incentivo, Elas!'],
                    ['by' => 'admin', 'photo' => null, 'days' => [1, 5],
                        'text' => 'Sábado tem treino só das Elas na Beira-Mar Norte e depois um café na Lagoa. Quem vem? Confirma presença no evento para a gente contar o pessoal.'],
                ],
            ],
            [
                'key' => 'trilheiros-serra-carioca', 'name' => 'Trilheiros da Serra Carioca', 'category' => 'Trilha', 'public' => true,
                'creator' => 'lucas.pimentel', 'admins' => ['fernanda.bastos'],
                'description' => "Trilhas e corridas de montanha no Rio: Pedra Bonita, Corcovado, Pico da Tijuca e Morro Dois Irmãos. Saídas aos domingos cedinho, em ritmo de caminhada rápida nas subidas.\n\nLeve água, lanterna e quebra-vento. Trilha nunca se faz sozinho: se não tem dupla, o grupo arruma.",
                'home' => ['Rio de Janeiro'], 'sports' => ['trail'], 'levels' => null, 'level_bonus' => 0.0, 'size' => [4, 5],
                'age' => [90, 130], 'cover' => 'run_trail',
                'events' => [
                    ['key' => 'pedra-bonita', 'title' => 'Pedra Bonita ao nascer do sol', 'kind' => 'training', 'weekday' => 7, 'week' => 0, 'hour' => 6, 'minute' => 30,
                        'place' => 'Estacionamento da Pedra Bonita, São Conrado, Rio de Janeiro', 'lat' => -22.9918, 'lng' => -43.2866, 'km' => 7, 'pace' => 'Subida cadenciada, 12 a 14 min/km', 'by' => 'creator', 'cap' => 12,
                        'description' => 'Limite de 12 pessoas por segurança na trilha. Levem água (1 litro), lanterna para o começo e quebra-vento: lá em cima venta. Descida com cuidado, as pedras ficam escorregadias.'],
                    ['key' => 'corcovado-paineiras', 'title' => 'Paineiras ao Corcovado', 'kind' => 'training', 'weekday' => 7, 'week' => -1, 'hour' => 6, 'minute' => 0,
                        'place' => 'Largo do Boticário, Cosme Velho, Rio de Janeiro', 'lat' => -22.9427, 'lng' => -43.1983, 'km' => 11, 'pace' => 'Subida forte, descida técnica', 'by' => 'creator',
                        'description' => 'Subida pela trilha das Paineiras até o Cristo e descida pelo mesmo caminho. Bastão ajuda bastante na volta.'],
                ],
                'posts' => [
                    ['by' => 'creator', 'photo' => null, 'days' => [2, 7],
                        'text' => 'Domingo agora subimos a Pedra Bonita para ver o sol nascer. Saída às 6h30 do estacionamento; levem água, quebra-vento e lanterna. Quem não tem experiência em trilha me chama no privado para combinar a dupla.'],
                    ['by' => 'member', 'photo' => 'run_trail', 'days' => [5, 14],
                        'text' => 'Corcovado pelas Paineiras com o pessoal: 11 km e 650 m de ganho de elevação. O joelho reclamou na descida, bastão faz toda a diferença!'],
                ],
            ],
            [
                'key' => 'trail-sul-brasil', 'name' => 'Trail Sul Brasil', 'category' => 'Trilha', 'public' => true,
                'creator' => 'larissa.fontes', 'admins' => ['matheus.kowalski'],
                'description' => "Corredores de trilha de Santa Catarina, Paraná e Rio Grande do Sul. Combinamos longões na Serra do Tabuleiro, no Morro da Lagoa e na Serra do Mar paranaense, e dividimos carona e custo de inscrição das provas da região.\n\nTodo nível é bem-vindo, desde que respeite o ritmo do grupo e a trilha.",
                'home' => ['Florianópolis', 'Curitiba', 'Porto Alegre'], 'sports' => ['trail'], 'levels' => null, 'level_bonus' => 0.0, 'size' => [6, 8],
                'age' => [80, 120], 'cover' => 'run_trail',
                'events' => [
                    ['key' => 'morro-da-lagoa', 'title' => 'Trail do Morro da Lagoa', 'kind' => 'training', 'weekday' => 7, 'week' => 1, 'hour' => 7, 'minute' => 0,
                        'place' => 'Trilha do Morro da Lagoa, Lagoa da Conceição, Florianópolis', 'lat' => -27.5995, 'lng' => -48.4710, 'km' => 12, 'pace' => 'Trote de trilha, 8 a 9 min/km', 'by' => 'creator',
                        'description' => 'Subida até o mirante e volta pela trilha da Praia da Joaquina. Trecho técnico no meio: bastão opcional, tênis de trilha obrigatório.'],
                    ['key' => 'tabuleiro-cancelado', 'title' => 'Longão na Serra do Tabuleiro', 'kind' => 'long', 'weekday' => 7, 'week' => 0, 'hour' => 6, 'minute' => 30, 'status' => 'cancelled',
                        'place' => 'Portaria do Parque Estadual da Serra do Tabuleiro, Santo Amaro da Imperatriz', 'lat' => -27.6900, 'lng' => -48.7790, 'km' => 18, 'pace' => 'Longão de trilha, 9 a 10 min/km', 'by' => 'creator',
                        'description' => 'CANCELADO por previsão de chuva forte e risco de deslizamento. Remarcamos assim que o tempo firmar.'],
                ],
                'posts' => [
                    ['by' => 'creator', 'photo' => null, 'days' => [1, 4],
                        'text' => 'Previsão de chuva forte para o fim de semana na Serra do Tabuleiro. Vou cancelar o longão de domingo por segurança (risco de deslizamento e trilha escorregadia). Remarcamos assim que o tempo firmar, combinado?'],
                    ['by' => 'admin', 'photo' => 'run_trail', 'days' => [8, 20],
                        'text' => 'Alguém tem indicação de tênis de trilha com boa aderência no barro? Fiz o Morro da Lagoa semana passada e escorreguei em tudo.'],
                ],
            ],
            [
                'key' => 'bike-cafe-recife', 'name' => 'Bike Café Recife', 'category' => 'Ciclismo', 'public' => true,
                'creator' => 'thiago.cavalcanti', 'admins' => ['tatiane.mendes'],
                'description' => "Pedal de domingo por Boa Viagem, Paiva e Olinda, sempre fechando com café e tapioca. Média de 25 km/h, grupo unido e ninguém é deixado para trás.\n\nCapacete e luz traseira obrigatórios. Bike de estrada, speed ou mountain bike com pneu liso: todas valem.",
                'home' => ['Recife'], 'sports' => ['ciclismo'], 'levels' => null, 'level_bonus' => 0.0, 'size' => [4, 5],
                'age' => [95, 135], 'cover' => 'cycling',
                'events' => [
                    ['key' => 'pedal-paiva', 'title' => 'Pedal Boa Viagem e Paiva (60 km)', 'kind' => 'long', 'weekday' => 7, 'week' => 0, 'hour' => 5, 'minute' => 30,
                        'place' => 'Praça de Boa Viagem, Recife', 'lat' => -8.1189, 'lng' => -34.8997, 'km' => 60, 'pace' => 'Média de 25 km/h, grupo unido', 'by' => 'creator',
                        'description' => 'Saída pontual às 5h30; quem chegar depois das 5h40 alcança o grupo no retorno. Parada para café no meio do percurso. Capacete e luz traseira obrigatórios.'],
                ],
                'posts' => [
                    ['by' => 'creator', 'photo' => null, 'days' => [2, 6],
                        'text' => 'Pedal de domingo fechado: saída às 5h30 da Praça de Boa Viagem, 60 km até o Paiva e volta, com parada para o café no meio. Capacete e luz traseira obrigatórios. Depois das 5h40 a gente não espera 😅'],
                    ['by' => 'member', 'photo' => 'cycling', 'days' => [7, 18],
                        'text' => 'Foto do pedal de domingo passado! 62 km, média de 25,4 e uma tapioca merecidíssima no final.'],
                ],
            ],
            [
                'key' => 'pedal-beira-mar', 'name' => 'Pedal da Beira-Mar', 'category' => 'Ciclismo', 'public' => true,
                'creator' => 'gustavo.ferraz', 'admins' => ['sabrina.lopes'],
                'description' => "Saídas de bike pela Beira-Mar, Aterro da Praia de Iracema e Praia do Futuro, em Fortaleza. Pedal noturno às quintas em ritmo leve e longão de domingo bem cedo para fugir do calor.\n\nLuz dianteira e traseira são regra do grupo, por segurança de todo mundo.",
                'home' => ['Fortaleza'], 'sports' => ['ciclismo'], 'levels' => null, 'level_bonus' => 0.0, 'size' => [4, 5],
                'age' => [60, 100], 'cover' => 'cycling',
                'events' => [
                    ['key' => 'pedal-noturno', 'title' => 'Pedal noturno da Beira-Mar', 'kind' => 'training', 'weekday' => 4, 'week' => 0, 'hour' => 20, 'minute' => 0,
                        'place' => 'Aterro da Praia de Iracema, Fortaleza', 'lat' => -3.7203, 'lng' => -38.5150, 'km' => 25, 'pace' => 'Média de 20 km/h, ritmo leve', 'by' => 'creator',
                        'description' => 'Pedal leve ao longo da Beira-Mar, ida e volta. Sem luz dianteira e traseira não sai com o grupo.'],
                    ['key' => 'longao-praia-do-futuro', 'title' => 'Longão até a Praia do Futuro', 'kind' => 'long', 'weekday' => 7, 'week' => 1, 'hour' => 5, 'minute' => 30,
                        'place' => 'Ponte dos Ingleses, Fortaleza', 'lat' => -3.7192, 'lng' => -38.5164, 'km' => 50, 'pace' => 'Média de 26 km/h', 'by' => 'creator',
                        'description' => 'Saída antes do sol para chegar na Praia do Futuro ainda com sombra e tomar uma água de coco na volta.'],
                ],
                'posts' => [
                    ['by' => 'creator', 'photo' => null, 'days' => [2, 5],
                        'text' => 'Quinta-feira tem pedal noturno na Beira-Mar, ritmo leve (média de 20). Quem não tem luz dianteira e traseira não vai: é regra do grupo e é segurança de todo mundo.'],
                    ['by' => 'member', 'photo' => 'cycling', 'days' => [8, 22],
                        'text' => 'Longão de ontem até a Praia do Futuro: 52 km e um sol de rachar já às 7h. Acordar às 4h40 valeu cada pedalada.'],
                ],
            ],
            [
                'key' => 'pace-certo-assessoria', 'name' => 'Pace Certo Assessoria Esportiva', 'category' => 'Corrida', 'public' => false,
                'creator' => 'rafael.moreira', 'admins' => ['aline.carvalho'],
                'description' => "Assessoria esportiva de corrida em Curitiba. Planilha individual, tiros na pista toda terça e longão aos sábados, com acompanhamento de perto.\n\nA entrada é mediante aprovação da equipe: alunos e convidados.",
                'home' => ['Curitiba'], 'sports' => ['corrida de rua'], 'levels' => ['intermediário', 'avançado'], 'level_bonus' => 1.0, 'size' => [8, 10],
                'age' => [85, 125], 'cover' => 'run_group', 'requests' => ['pending' => [2, 4], 'rejected' => [1, 3]],
                'events' => [
                    ['key' => 'tiros-400', 'title' => 'Tiros de 400 m na pista', 'kind' => 'training', 'weekday' => 2, 'week' => 0, 'hour' => 19, 'minute' => 0,
                        'place' => 'Pista de atletismo do Centro Politécnico (UFPR), Curitiba', 'lat' => -25.4516, 'lng' => -49.2312, 'km' => 8, 'pace' => 'Tiros de 400 m entre 1:45 e 2:05', 'by' => 'creator', 'cap' => 6, 'full' => true,
                        'description' => 'Vagas esgotadas: a pista comporta poucos atletas por bateria. Aquecimento de 2 km, 10 x 400 m com 1 min de intervalo e 1 km de soltura.'],
                    ['key' => 'tiros-1k', 'title' => 'Tiros de 1 km na pista', 'kind' => 'training', 'weekday' => 2, 'week' => -1, 'hour' => 19, 'minute' => 0,
                        'place' => 'Pista de atletismo do Centro Politécnico (UFPR), Curitiba', 'lat' => -25.4516, 'lng' => -49.2312, 'km' => 9, 'pace' => 'Tiros entre 4:40 e 5:20/km', 'by' => 'creator',
                        'description' => '5 x 1.000 m com 90 segundos de intervalo. Ritmo conforme a sua planilha da semana.'],
                    ['key' => 'simulado-10k', 'title' => 'Simulado de 10K', 'kind' => 'race', 'weekday' => 6, 'week' => 1, 'hour' => 7, 'minute' => 0,
                        'place' => 'Parque Barigui, Curitiba', 'lat' => -25.4260, 'lng' => -49.3070, 'km' => 10, 'pace' => 'Esforço de prova, conforme a planilha', 'by' => 'admin',
                        'description' => 'Simulado cronometrado de 10 km para ajustar as metas de ritmo do próximo ciclo. Entregue seu tempo no grupo depois do treino.'],
                ],
                'posts' => [
                    ['by' => 'creator', 'photo' => null, 'days' => [2, 6],
                        'text' => 'Atenção, alunos: planilha da semana atualizada. Terça tem tiros de 400 m na pista do Politécnico às 19h. Quem não puder ir faz o treino alternativo (fartlek de 40 minutos) e registra no app.'],
                    ['by' => 'member', 'photo' => 'run_race', 'days' => [9, 25],
                        'text' => 'Bati meu PR nos 10K hoje: 49:12, um minuto e meio a menos que em março. Planilha funciona, gente! 🔥'],
                ],
            ],
            [
                'key' => 'corrida-corporativa-esplanada', 'name' => 'Corrida Corporativa Esplanada', 'category' => 'Corrida', 'public' => false,
                'creator' => 'leticia.barreto', 'admins' => ['claudia.ribeiro'],
                'description' => "Grupo de corrida de servidores e colegas de trabalho da região da Esplanada, em Brasília. Treino na hora do almoço às quartas e participação conjunta em provas corporativas.\n\nAcesso restrito a quem trabalha na região, com aprovação do administrador.",
                'home' => ['Brasília'], 'sports' => ['corrida de rua'], 'levels' => null, 'level_bonus' => 0.0, 'size' => [4, 5],
                'age' => [70, 110], 'cover' => 'cover_outdoor', 'requests' => ['pending' => [2, 3], 'rejected' => [1, 2]],
                'events' => [
                    ['key' => 'treino-almoco', 'title' => 'Treino de almoço na Esplanada', 'kind' => 'training', 'weekday' => 3, 'week' => 0, 'hour' => 12, 'minute' => 15,
                        'place' => 'Esplanada dos Ministérios, em frente ao Congresso Nacional, Brasília', 'lat' => -15.7998, 'lng' => -47.8645, 'km' => 5, 'pace' => 'Ritmo conversado, 6:00 a 6:30/km', 'by' => 'creator',
                        'description' => 'Treino de 40 minutos para caber na pausa do almoço. Saída em frente ao Congresso; volte a tempo da reunião das 14h.'],
                    ['key' => 'treino-almoco-anterior', 'title' => 'Treino de almoço e alongamento', 'kind' => 'training', 'weekday' => 3, 'week' => -1, 'hour' => 12, 'minute' => 15,
                        'place' => 'Esplanada dos Ministérios, em frente ao Congresso Nacional, Brasília', 'lat' => -15.7998, 'lng' => -47.8645, 'km' => 5, 'pace' => 'Ritmo conversado, 6:00 a 6:30/km', 'by' => 'admin',
                        'description' => 'Corrida leve de 5 km e dez minutos de alongamento na grama antes de voltar ao trabalho.'],
                ],
                'posts' => [
                    ['by' => 'admin', 'photo' => null, 'days' => [2, 6],
                        'text' => 'Quarta-feira tem treino na Esplanada às 12h15. Quem tem reunião às 14h consegue fazer os 40 minutos tranquilamente. Chegue com 5 minutos de antecedência para a gente sair juntos.'],
                    ['by' => 'member', 'photo' => null, 'days' => [9, 24],
                        'text' => 'Alguém sabe se a próxima prova corporativa tem desconto na inscrição para quem se inscreve pelo grupo? Dá para falar com a organização?'],
                ],
            ],
            [
                'key' => 'sub-3-club', 'name' => 'Sub-3 Club', 'category' => 'Corrida', 'public' => false,
                'creator' => 'felipe.araujo', 'admins' => ['priscila.andrade'],
                'description' => "Clube fechado para quem corre maratona abaixo de 3h ou está a menos de dez minutos disso. Discutimos periodização, treinos de limiar, estratégia de prova e calendário.\n\nEntrada por aprovação, com comprovação de tempo recente.",
                'home' => [], 'sports' => ['corrida de rua'], 'levels' => ['avançado', 'elite-amador'], 'level_bonus' => 2.5, 'size' => [6, 8],
                'age' => [100, 140], 'cover' => 'run_race', 'requests' => ['pending' => [2, 3], 'rejected' => [2, 3]],
                'events' => [
                    ['key' => 'longo-progressivo', 'title' => 'Longo progressivo de 28 km no Eixão', 'kind' => 'long', 'weekday' => 7, 'week' => 0, 'hour' => 6, 'minute' => 0,
                        'place' => 'Eixão do Lazer, altura da 108 Sul, Brasília', 'lat' => -15.8137, 'lng' => -47.9055, 'km' => 28, 'pace' => 'Do 4:35 ao 4:05/km nos últimos 8 km', 'by' => 'creator',
                        'description' => 'Longo progressivo: 20 km em 4:35/km e depois 8 km descendo até 4:05/km. Quem estiver em outra cidade pode fazer o mesmo treino e postar o resultado no clube.'],
                    ['key' => 'limiar-3x5k', 'title' => 'Treino de limiar 3 x 5 km', 'kind' => 'training', 'weekday' => 7, 'week' => -2, 'hour' => 6, 'minute' => 0,
                        'place' => 'Eixão do Lazer, altura da 108 Sul, Brasília', 'lat' => -15.8137, 'lng' => -47.9055, 'km' => 18, 'pace' => 'Limiar a 4:05/km', 'by' => 'admin',
                        'description' => '3 x 5 km em ritmo de limiar com 2 minutos de trote entre as séries, mais 3 km de aquecimento.'],
                ],
                'posts' => [
                    ['by' => 'creator', 'photo' => null, 'days' => [10, 28],
                        'text' => 'Quem vai de Valência ou Berlim no calendário? Quero montar uma planilha comparando os percursos e perfis de altimetria. Respondam aqui com a prova e a meta de tempo.'],
                    ['by' => 'member', 'photo' => null, 'days' => [1, 7],
                        'text' => 'Treino de limiar de hoje: 3 x 5 km em 4:03, 4:02 e 4:04, com 2 minutos de trote. Sinal bom para encarar uma maratona em 2:58?'],
                ],
            ],
            [
                'key' => 'amazonia-run', 'name' => 'Amazônia Run', 'category' => 'Corrida', 'public' => false,
                'creator' => 'jonas.queiroz', 'admins' => ['vanessa.rocha'],
                'description' => "Grupo fechado de corredores de Manaus: Parque do Mindu, Ponta Negra e treinos antes do sol, porque o calor daqui não perdoa. Aviso de chuva e carona pelo grupo.\n\nNovos membros entram por aprovação.",
                'home' => ['Manaus'], 'strict' => true, 'sports' => ['corrida de rua', 'caminhada'], 'levels' => null, 'level_bonus' => 0.0, 'size' => [2, 2],
                'age' => [55, 95], 'cover' => 'cover_outdoor', 'requests' => ['pending' => [2, 2], 'rejected' => [1, 1]],
                'events' => [
                    ['key' => 'mindu-sabado', 'title' => 'Corrida no Parque do Mindu', 'kind' => 'training', 'weekday' => 6, 'week' => 0, 'hour' => 5, 'minute' => 30,
                        'place' => 'Parque Municipal do Mindu, Manaus', 'lat' => -3.0872, 'lng' => -60.0128, 'km' => 8, 'pace' => 'Livre, saída antes do sol', 'by' => 'creator',
                        'description' => 'Saída às 5h30 para pegar o parque ainda fresco. Se chover, a gente remarca no grupo até as 4h30.'],
                ],
                'posts' => [
                    ['by' => 'creator', 'photo' => null, 'days' => [2, 5],
                        'text' => 'Sábado 5h30 no Mindu, antes do sol. Previsão de chuva a partir das 8h, então a ideia é terminar o treino às 7h. Quem precisa de carona avisa até sexta.'],
                    ['by' => 'member', 'photo' => null, 'days' => [8, 20],
                        'text' => 'Mais alguém sentiu que a umidade de hoje cortou 20 segundos do pace? Hidratação redobrada, pessoal!'],
                ],
            ],
            [
                'key' => 'caminhantes-da-orla', 'name' => 'Caminhantes da Orla de Santos', 'category' => 'Outros', 'public' => true,
                'creator' => 'henrique.barros', 'admins' => ['patricia.lacerda'],
                'description' => "Caminhadas leves pela orla de Santos, de manhã, com parada para o café. Para quem quer se mexer, conversar e manter a constância.\n\nTodas as idades, sem cronômetro: o ritmo é o de quem estiver ao lado.",
                'home' => ['Santos', 'São Paulo', 'Campinas'], 'sports' => ['caminhada'], 'levels' => null, 'level_bonus' => 0.0, 'size' => [7, 9],
                'age' => [110, 140], 'cover' => 'walking',
                'events' => [
                    ['key' => 'caminhada-aquario', 'title' => 'Caminhada pela orla até o Aquário', 'kind' => 'training', 'weekday' => 6, 'week' => 0, 'hour' => 8, 'minute' => 0,
                        'place' => 'Jardins da Praia, em frente ao Aquário Municipal, Santos', 'lat' => -23.9815, 'lng' => -46.3330, 'km' => 6, 'pace' => 'Passo leve, conversando', 'by' => 'creator',
                        'description' => 'Caminhada de uns 6 km pelos jardins da orla. Traga garrafinha de água e protetor solar. Quem quiser pode encurtar o trajeto e esperar o grupo no quiosque.'],
                    ['key' => 'cafe-confraternizacao', 'title' => 'Café da manhã de confraternização', 'kind' => 'social', 'weekday' => 6, 'week' => 1, 'hour' => 9, 'minute' => 30,
                        'place' => 'Praça Independência, Santos', 'lat' => -23.9660, 'lng' => -46.3350, 'km' => null, 'pace' => null, 'by' => 'admin',
                        'description' => 'Depois da caminhada, café da manhã para comemorar os meses do grupo. Cada um leva algo para dividir.'],
                ],
                'posts' => [
                    ['by' => 'creator', 'photo' => null, 'days' => [2, 6],
                        'text' => 'Sábado 8h na orla, em frente ao Aquário. Caminhada de uns 6 km, passo leve, e a gente fecha com café na Praça Independência. Traga garrafinha de água e protetor solar!'],
                    ['by' => 'member', 'photo' => 'walking', 'days' => [9, 30],
                        'text' => 'Voltei a caminhar depois da cirurgia no joelho e é aqui, com vocês, que eu me sinto à vontade. Gratidão pela paciência de sempre! 🌞'],
                    ['by' => 'admin', 'photo' => 'walking', 'days' => [5, 14],
                        'text' => 'Fotos da caminhada de sábado passado! Ficou lindo o nascer do sol na orla.'],
                ],
            ],
            [
                'key' => 'corredores-da-orla-salvador', 'name' => 'Corredores da Orla de Salvador', 'category' => 'Corrida', 'public' => true,
                'creator' => 'juliana.menezes', 'admins' => ['daniela.cunha'],
                'description' => "Treinos na Barra, Ondina e Rio Vermelho, com a orla de Salvador como pista. Turmas de ritmo diferentes, pace livre e foto no pôr do sol.\n\nNos fins de semana, longão até o Porto da Barra e café depois.",
                'home' => ['Salvador'], 'sports' => ['corrida de rua'], 'levels' => null, 'level_bonus' => 0.0, 'size' => [4, 5],
                'age' => [75, 115], 'cover' => 'run_group',
                'events' => [
                    ['key' => 'treino-farol', 'title' => 'Treino no Farol da Barra', 'kind' => 'training', 'weekday' => 4, 'week' => 0, 'hour' => 18, 'minute' => 30,
                        'place' => 'Farol da Barra, Salvador', 'lat' => -13.0105, 'lng' => -38.5329, 'km' => 6, 'pace' => 'Pace livre, turmas de 5:30 e 6:30/km', 'by' => 'creator',
                        'description' => 'Treino ao entardecer pela orla até Ondina e volta. Quem for fazer a 10K da Orla chega com a camiseta do grupo.'],
                    ['key' => 'prova-10k-orla', 'title' => 'Prova: 10K da Orla (inscrições abertas)', 'kind' => 'race', 'weekday' => 7, 'week' => 2, 'hour' => 6, 'minute' => 30,
                        'place' => 'Orla de Ondina, Salvador', 'lat' => -13.0030, 'lng' => -38.5110, 'km' => 10, 'pace' => 'Prova, esforço individual', 'by' => 'creator',
                        'description' => 'Combinado do grupo para a prova: camiseta do clube e foto juntos antes da largada, 5h50 na concentração. A inscrição é individual, no site da organização.'],
                ],
                'posts' => [
                    ['by' => 'creator', 'photo' => null, 'days' => [2, 6],
                        'text' => 'Treino de quinta no Farol da Barra às 18h30. Turmas de 5:30 e 6:30 por km. Quem for fazer a 10K da Orla chega com a camiseta do grupo para a gente tirar foto antes da largada.'],
                    ['by' => 'member', 'photo' => 'run_road', 'days' => [7, 20],
                        'text' => 'Pôr do sol na Barra hoje valeu o treino. 8 km e sorriso de orelha a orelha.'],
                ],
            ],
            [
                'key' => 'ibirapuera-runners', 'name' => 'Ibirapuera Runners', 'category' => 'Corrida', 'public' => true,
                'creator' => 'mariana.alves', 'admins' => ['patricia.lacerda'],
                'description' => "Treinos coletivos às terças e domingos no Parque Ibirapuera, com saída do Portão 10. Turmas por ritmo (5:00, 6:00 e 7:00/km) e café depois.\n\nPara quem corre em São Paulo e quer companhia, do iniciante ao veterano.",
                'home' => ['São Paulo', 'Santos', 'Campinas'], 'sports' => ['corrida de rua'], 'levels' => null, 'level_bonus' => 0.0, 'size' => [7, 9],
                'age' => [120, 150], 'cover' => 'run_group',
                'events' => [
                    ['key' => 'terca-coletivo', 'title' => 'Treino coletivo de terça no Ibirapuera', 'kind' => 'training', 'weekday' => 2, 'week' => 0, 'hour' => 6, 'minute' => 0,
                        'place' => 'Portão 10 do Parque Ibirapuera, São Paulo', 'lat' => -23.5898, 'lng' => -46.6580, 'km' => 6, 'pace' => 'Turmas de 5:00, 6:00 e 7:00/km', 'by' => 'creator', 'cap' => 6, 'full' => true,
                        'description' => 'Vagas esgotadas nesta terça (o parque limita grupos grandes). Quem ficou de fora entra na turma de domingo. Aquecimento de 10 minutos e 6 km em duas voltas.'],
                    ['key' => 'terca-coletivo-anterior', 'title' => 'Treino coletivo de terça no Ibirapuera', 'kind' => 'training', 'weekday' => 2, 'week' => -1, 'hour' => 6, 'minute' => 0,
                        'place' => 'Portão 10 do Parque Ibirapuera, São Paulo', 'lat' => -23.5898, 'lng' => -46.6580, 'km' => 6, 'pace' => 'Turmas de 5:00, 6:00 e 7:00/km', 'by' => 'creator',
                        'description' => 'Treino de 6 km em duas voltas pelo parque, com turmas por ritmo.'],
                    ['key' => 'longao-domingo', 'title' => 'Longão de domingo (14 km) pelo parque e arredores', 'kind' => 'long', 'weekday' => 7, 'week' => 1, 'hour' => 7, 'minute' => 0,
                        'place' => 'Portão 10 do Parque Ibirapuera, São Paulo', 'lat' => -23.5898, 'lng' => -46.6580, 'km' => 14, 'pace' => 'Ritmo confortável, 6:00 a 6:30/km', 'by' => 'admin',
                        'description' => 'Longão com saída do Portão 10, pelas alamedas do parque e ida e volta até a Av. Pedro Álvares Cabral. Café coletivo no fim.'],
                ],
                'posts' => [
                    ['by' => 'creator', 'photo' => null, 'days' => [2, 6],
                        'text' => 'Terça-feira 6h no Portão 10! Turmas por ritmo (5:00, 6:00 e 7:00). Quem está chegando agora fala com a Patrícia, que encaixa na turma certa.'],
                    ['by' => 'member', 'photo' => 'run_group', 'days' => [7, 22],
                        'text' => 'Primeira vez no treino coletivo e o pessoal me recebeu super bem. Voltei com 6 km no relógio e vontade de repetir. Terça que vem estou lá!'],
                    ['by' => 'admin', 'photo' => null, 'days' => [10, 28],
                        'text' => 'Mudança de horário: o treino de domingo começa 15 minutos mais tarde por causa de uma corrida oficial no parque. Respeitem o contorno das alamedas.'],
                ],
            ],
        ];
    }
}

<x-layouts.public title="Termos de Uso" :updated="config('legal.updated_at')">
    <p>
        Estes Termos de Uso explicam as regras para usar o aplicativo Ora Run, um app de corrida e atividades físicas com
        rede social, e o painel que o acompanha. Ao criar uma conta ou usar o app, você declara que leu e concorda com
        eles. Se não concordar, não use o Ora Run. O tratamento dos seus dados pessoais é explicado na
        <a href="{{ route('policy.show') }}">Política de Privacidade</a>.
    </p>
    @if (filled(config('legal.company_name')))
        <p>O Ora Run é operado por {{ config('legal.company_name') }}.</p>
    @endif

    <x-legal.section title="1. O que é o Ora Run" id="o-que-e">
        <p>
            O Ora Run permite registrar atividades físicas com GPS (como corrida e caminhada), acompanhar distância,
            duração, ritmo e calorias, e compartilhar esses resultados com outras pessoas por meio de publicações,
            enquetes, stories, comentários, clubes, desafios e mensagens. Alguns recursos podem mudar, ser incluídos ou
            deixar de existir ao longo do tempo.
        </p>
    </x-legal.section>

    <x-legal.section title="2. Sua conta" id="conta">
        <ul>
            <li>O Ora Run é destinado a pessoas com 18 anos ou mais. Se tomarmos conhecimento de que uma conta pertence a
                uma pessoa menor de idade sem a autorização de um responsável legal, poderemos suspendê-la ou excluí-la.</li>
            <li>Você pode entrar com e-mail e senha ou com a sua conta Google. Informe dados verdadeiros e mantenha-os
                atualizados.</li>
            <li>A conta é pessoal. Guarde sua senha e avise-nos se suspeitar de uso indevido. Você é responsável pelo que
                for feito com a sua conta.</li>
            <li>Você pode editar seus dados de perfil no próprio app e pedir a exclusão da conta a qualquer momento,
                conforme a página <a href="{{ route('account-deletion.show') }}">Exclusão de conta</a>.</li>
        </ul>
    </x-legal.section>

    <x-legal.section title="3. Saúde e segurança" id="saude">
        <ul>
            <li>As informações do Ora Run (ritmo, distância, calorias, planos de treino, metas e previsões de prova) são
                estimativas com finalidade informativa e motivacional. Não substituem orientação médica nem de
                profissionais de educação física.</li>
            <li>Atividade física envolve riscos. Converse com um profissional de saúde antes de começar ou de aumentar a
                intensidade dos treinos, e respeite seus limites.</li>
            <li>O GPS pode falhar ou ser impreciso, principalmente em locais cobertos ou com sinal fraco. Atenção ao
                trânsito, ao terreno e ao ambiente: não use o app de forma que o distraia de sua segurança.</li>
            <li>Você assume os riscos da prática de atividades físicas, na medida permitida pela lei.</li>
        </ul>
    </x-legal.section>

    <x-legal.section title="4. Seu conteúdo" id="conteudo">
        <p>
            Conteúdo é tudo o que você envia ao Ora Run: atividades, rotas, fotos, vídeos, áudios, publicações, enquetes,
            stories, comentários, mensagens e dados de perfil.
        </p>
        <ul>
            <li>O conteúdo continua sendo seu. Você nos autoriza, de forma gratuita e limitada, a armazená-lo, processá-lo
                e exibi-lo dentro do Ora Run, para as pessoas que a sua configuração de privacidade permitir, apenas
                para operar o serviço.</li>
            <li>Essa autorização termina quando você apaga o conteúdo ou a conta, ressalvadas cópias que precisem
                permanecer por prazo limitado por motivos técnicos, de segurança ou legais, como explicado na Política
                de Privacidade.</li>
            <li>Você é responsável pelo que publica. Só envie conteúdo que você pode compartilhar e que não viole
                direitos de terceiros (imagem, privacidade, direitos autorais). Ao postar fotos ou marcar outras
                pessoas, tenha o cuidado de respeitar a vontade delas.</li>
        </ul>
    </x-legal.section>

    <x-legal.section title="5. Privacidade das suas atividades" id="privacidade-atividades">
        <ul>
            <li>Cada atividade tem um nível de visibilidade: <strong class="text-(--text-primary)">Só eu</strong>,
                <strong class="text-(--text-primary)">Seguidores</strong> ou
                <strong class="text-(--text-primary)">Todos</strong>. O padrão de uma atividade nova é Seguidores.</li>
            <li>A rota de uma atividade pode revelar onde você mora, trabalha ou treina. Ao escolher Todos, qualquer
                pessoa poderá ver essas informações. Avalie com cuidado antes de tornar uma atividade pública.</li>
            <li>Publicações, comentários, enquetes, stories e clubes podem ser vistos por outras pessoas conforme o recurso
                utilizado. Você pode bloquear usuários e denunciar conteúdos pelo app.</li>
        </ul>
    </x-legal.section>

    <x-legal.section title="6. Condutas proibidas" id="conduta">
        <p>Ao usar o Ora Run, você concorda em não:</p>
        <ul>
            <li>assediar, ameaçar, discriminar, expor ou perseguir outras pessoas, nem publicar conteúdo ilegal, violento,
                sexualmente explícito ou que envolva menores de forma imprópria;</li>
            <li>se passar por outra pessoa, criar contas falsas ou usar dados de terceiros sem autorização;</li>
            <li>enviar spam, vírus ou qualquer código que prejudique o app, o servidor ou outros usuários;</li>
            <li>falsificar atividades para obter vantagem em desafios, rankings ou segmentos;</li>
            <li>coletar dados de outros usuários de forma automatizada, tentar acessar áreas ou contas que não são suas,
                ou contornar medidas de segurança;</li>
            <li>usar o serviço para fins ilícitos ou de modo que viole estes Termos ou a lei.</li>
        </ul>
    </x-legal.section>

    <x-legal.section title="7. Moderação" id="moderacao">
        <p>
            Podemos analisar denúncias e, quando houver violação destes Termos ou da lei, remover conteúdos, limitar
            recursos, suspender ou excluir contas, com aviso quando possível. Quando for o caso, também podemos cumprir
            ordens de autoridades.
        </p>
    </x-legal.section>

    <x-legal.section title="8. Clubes, desafios e mensagens" id="comunidade">
        <p>
            Clubes, segmentos e desafios são criados por usuários ou pela equipe do Ora Run. Quem cria um clube ou
            segmento é responsável pelo que ele contém. As mensagens trocadas nas conversas são armazenadas em nossos
            servidores para funcionar o serviço e não são protegidas por criptografia de ponta a ponta; não envie nelas
            informações que você não queira que sejam armazenadas.
        </p>
    </x-legal.section>

    <x-legal.section title="9. Serviços de terceiros" id="terceiros">
        <p>
            O Ora Run usa serviços de terceiros, como o login com a conta Google e os mapas do Google Maps. O uso deles
            também está sujeito aos termos e às políticas de privacidade dos respectivos fornecedores.
        </p>
    </x-legal.section>

    <x-legal.section title="10. Recursos pagos" id="pagamentos">
        <p>
            Na versão atual, o Ora Run não cobra pelo uso e não processa pagamentos. Se recursos pagos forem oferecidos no
            futuro, as condições, os preços e as regras de cancelamento serão apresentados antes da contratação.
        </p>
    </x-legal.section>

    <x-legal.section title="11. Propriedade intelectual" id="propriedade">
        <p>
            O app, a marca Ora Run, o layout e o código são protegidos por lei e pertencem a seus titulares. Estes Termos
            não transferem a você nenhum direito sobre eles, além do direito de usar o app conforme descrito aqui.
        </p>
    </x-legal.section>

    <x-legal.section title="12. Disponibilidade e responsabilidade" id="responsabilidade">
        <p>
            Trabalhamos para manter o Ora Run disponível e seguro, mas não garantimos que ele funcionará sem
            interrupções ou erros, nem que os dados registrados estarão sempre disponíveis. Mantenha, se quiser, cópia
            das informações que considera importantes. Na medida permitida pela lei, não respondemos por danos
            decorrentes de falhas de GPS, de internet ou do aparelho, de uso indevido da conta por terceiros por
            descuido do titular, nem de condutas de outros usuários. Nada nestes Termos exclui direitos que a lei,
            inclusive o Código de Defesa do Consumidor, garanta a você.
        </p>
    </x-legal.section>

    <x-legal.section title="13. Encerramento" id="encerramento">
        <p>
            Você pode parar de usar o Ora Run e excluir sua conta quando quiser, seguindo as instruções da página
            <a href="{{ route('account-deletion.show') }}">Exclusão de conta</a>. Também podemos suspender ou encerrar
            contas que violem estes Termos ou a lei.
        </p>
    </x-legal.section>

    <x-legal.section title="14. Alterações destes Termos" id="alteracoes">
        <p>
            Podemos atualizar estes Termos. A data da última atualização aparece no topo desta página. Em mudanças
            relevantes, avisaremos pelo app ou por outro meio adequado. Continuar usando o Ora Run depois da mudança
            significa que você concorda com o novo texto; se não concordar, você pode excluir sua conta.
        </p>
    </x-legal.section>

    <x-legal.section title="15. Lei aplicável e foro" id="foro">
        <p>
            Estes Termos são regidos pelas leis do Brasil. Fica eleito o foro do domicílio do usuário consumidor para
            resolver qualquer controvérsia relacionada a eles.
        </p>
    </x-legal.section>

    <x-legal.contact title="16. Contato" />
</x-layouts.public>

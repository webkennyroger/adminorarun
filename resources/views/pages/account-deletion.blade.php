<x-layouts.public title="Exclusão de conta" :updated="config('legal.updated_at')">
    <p>
        Você pode pedir a exclusão da sua conta do Ora Run e dos dados ligados a ela a qualquer momento, sem precisar
        justificar. Esta página explica como pedir, o que é apagado e o que pode ser mantido. Ela vale também para quem
        não tem mais o aplicativo instalado.
    </p>

    <x-legal.section title="Como pedir a exclusão" id="como-pedir">
        @if (filled(config('legal.contact_email')))
            <ol>
                <li>Envie um e-mail para <a href="mailto:{{ config('legal.contact_email') }}?subject=Exclus%C3%A3o%20de%20conta">{{ config('legal.contact_email') }}</a>
                    com o assunto <strong class="text-(--text-primary)">Exclusão de conta</strong>.</li>
                <li>Escreva do mesmo e-mail cadastrado no Ora Run. Se a conta foi criada com o Google, use o e-mail da
                    conta Google. Isso nos permite confirmar que o pedido é seu.</li>
                <li>Se precisarmos de alguma confirmação adicional, responderemos ao seu e-mail. Só pedimos o necessário
                    para confirmar sua identidade, nunca sua senha.</li>
                <li>Depois da confirmação, excluímos a conta e avisamos você, no mesmo e-mail, quando terminar.</li>
            </ol>
            <p>Informe, no e-mail, o nome do perfil ou o apelido usado no app, para facilitar a localização da conta.</p>
        @else
            <p>
                O pedido é feito pelo canal de contato do Ora Run, a partir do mesmo e-mail cadastrado na conta. Se a
                conta foi criada com o Google, use o e-mail da conta Google. Só pedimos o necessário para confirmar sua
                identidade, nunca sua senha.
            </p>
        @endif
    </x-legal.section>

    <x-legal.section title="O que é apagado" id="o-que-e-apagado">
        <p>Com a exclusão, apagamos a conta e os dados vinculados a ela:</p>
        <ul>
            <li>dados de acesso e de perfil (nome, e-mail, foto, capa, apresentação e demais informações que você
                preencheu);</li>
            <li>atividades, incluindo rotas de GPS, estatísticas, fotos, comentários e curtidas;</li>
            <li>publicações, enquetes e seus votos, stories, itens salvos, metas, planos de treino e participações em
                desafios;</li>
            <li>mensagens enviadas e recebidas nas conversas, e as relações de seguidores e de bloqueio;</li>
            <li>clubes e segmentos que você criou (os demais membros deixam de vê-los);</li>
            <li>os arquivos de mídia enviados pela conta (fotos, vídeos, áudios e documentos), removidos do
                armazenamento do servidor.</li>
        </ul>
        <p>A exclusão é definitiva: não conseguimos recuperar a conta depois.</p>
    </x-legal.section>

    <x-legal.section title="O que pode ser mantido" id="o-que-pode-ser-mantido">
        <ul>
            <li>Dados que a lei nos obriga a guardar ou que sejam necessários para exercer direitos em processo ou
                prevenir fraudes e abusos, apenas pelo tempo e na medida necessários.</li>
            <li>Cópias de segurança, que podem levar um tempo adicional para serem substituídas. Nesse período, os dados
                não são usados para outra finalidade.</li>
            <li>Cópias do seu conteúdo que outras pessoas tenham feito fora do app (como capturas de tela). Elas não estão
                sob o nosso controle.</li>
            <li>Dados mantidos pelo Google, se você usou o login Google. Para removê-los, use as configurações da sua
                conta Google.</li>
        </ul>
    </x-legal.section>

    <x-legal.section title="Prazo" id="prazo">
        <p>
            Respondemos ao pedido em até 15 dias contados do recebimento. A exclusão é feita por nossa equipe depois da
            confirmação de que o pedido é do titular da conta, e avisamos quando for concluída.
        </p>
    </x-legal.section>

    <x-legal.section title="Antes de excluir" id="antes-de-excluir">
        <ul>
            <li>Se quiser uma cópia dos seus dados, peça no mesmo e-mail, informando que deseja receber os dados antes da
                exclusão.</li>
            <li>Se só quiser apagar algo específico, você pode remover atividades, publicações, comentários e conversas
                pelo próprio app, sem excluir a conta.</li>
            <li>Você também pode ajustar a visibilidade das suas atividades para Só eu.</li>
        </ul>
        <p>
            Saiba mais sobre o tratamento dos dados na <a href="{{ route('policy.show') }}">Política de Privacidade</a>.
        </p>
    </x-legal.section>

    <x-legal.contact title="Contato" />
</x-layouts.public>

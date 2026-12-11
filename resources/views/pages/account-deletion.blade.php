<x-layouts.public title="Exclusão de conta" :updated="config('legal.updated_at')">
    <p>
        Você pode excluir a sua conta do Ora Run e os dados ligados a ela a qualquer momento, sem precisar justificar.
        Esta página explica como excluir, o que é apagado e o que pode ser mantido. Ela vale também para quem não tem
        mais o aplicativo instalado.
    </p>

    <x-legal.section title="Como excluir a conta" id="como-excluir">
        <p>O jeito mais rápido é pelo próprio aplicativo. A exclusão é feita na hora, sem esperar resposta de ninguém:</p>
        <ol>
            <li>Abra o Ora Run e entre na sua conta.</li>
            <li>Vá em <strong class="text-(--text-primary)">Perfil</strong> e toque em
                <strong class="text-(--text-primary)">Privacidade</strong>.</li>
            <li>Toque em <strong class="text-(--text-primary)">Excluir conta</strong>.</li>
            <li>Leia o aviso, confirme digitando a sua senha e toque em
                <strong class="text-(--text-primary)">Excluir minha conta</strong>. Se a conta foi criada com o Google e
                não tem senha, a confirmação é feita digitando o e-mail da conta.</li>
        </ol>
        <p>Pronto: a conta é apagada na hora e o aplicativo volta para a tela inicial. Se você tem uma assinatura paga
            ativa e ela não puder ser cancelada naquele momento, a conta não é excluída e você vê um aviso para tentar
            de novo em instantes, para que não fique uma cobrança sem conta.</p>
        @if (filled(config('legal.contact_email')))
            <p>
                Não consegue entrar ou não tem mais o aplicativo? Peça a exclusão por e-mail: escreva para
                <a href="mailto:{{ config('legal.contact_email') }}?subject=Exclus%C3%A3o%20de%20conta">{{ config('legal.contact_email') }}</a>
                com o assunto <strong class="text-(--text-primary)">Exclusão de conta</strong>, do mesmo e-mail cadastrado
                no Ora Run (no caso de conta criada com o Google, o e-mail da conta Google), informando também o nome do
                perfil ou o apelido usado no app. Só pedimos o necessário para confirmar que o pedido é seu, nunca a sua
                senha. A nossa equipe exclui a conta depois dessa confirmação, pelo mesmo procedimento do aplicativo, e
                avisa você, no mesmo e-mail, quando terminar.
            </p>
        @endif
    </x-legal.section>

    <x-legal.section title="O que é apagado" id="o-que-e-apagado">
        <p>Ao excluir pelo aplicativo, apagamos a conta e os dados vinculados a ela:</p>
        <ul>
            <li>dados de acesso e de perfil (nome, e-mail, foto de perfil, capa, apresentação e demais informações que
                você preencheu) e as notificações da conta;</li>
            <li>atividades, incluindo rotas de GPS, estatísticas e fotos, e os comentários e curtidas que você fez
                (as respostas que outras pessoas deram a esses comentários também são apagadas);</li>
            <li>publicações e enquetes que você criou, com os comentários, as curtidas e os votos que outras pessoas
                deram nelas, além dos seus votos em enquetes de outras pessoas;</li>
            <li>stories, itens salvos, inscrições em planos de treino, participações em desafios e chamados de
                suporte;</li>
            <li>mensagens enviadas e recebidas nas conversas (elas deixam de existir também para a outra pessoa), e as
                relações de seguidores e de bloqueio;</li>
            <li>clubes, segmentos e eventos agendados que você criou (os demais membros deixam de ver os clubes e os
                segmentos);</li>
            <li>a assinatura paga que estiver ativa, que é cancelada;</li>
            <li>os arquivos de mídia ligados a esses conteúdos, removidos do armazenamento do servidor: foto de perfil e
                de capa, fotos e vídeos de atividades e publicações, stories, imagens de comentários, anexos de conversas
                (enviados e recebidos), imagens dos clubes e fotos dos eventos que você criou, e as imagens que outras
                pessoas puseram em comentários nas suas publicações e atividades, que são apagados junto com elas.</li>
        </ul>
        <p>A exclusão é definitiva: não conseguimos recuperar a conta depois. O login deixa de funcionar na hora, em
            todos os aparelhos.</p>
    </x-legal.section>

    <x-legal.section title="O que pode ser mantido" id="o-que-pode-ser-mantido">
        <ul>
            <li>Dados que a lei nos obriga a guardar ou que sejam necessários para exercer direitos em processo ou
                prevenir fraudes e abusos, apenas pelo tempo e na medida necessários. Isso inclui o cadastro de cliente
                e os registros de pagamento guardados pelo processador de pagamentos (Stripe), se você teve uma
                assinatura: a assinatura é cancelada, mas esses registros podem ser mantidos por obrigações legais e
                fiscais.</li>
            <li>Arquivos que ainda sejam usados por um conteúdo de outra pessoa que continua existindo (por exemplo,
                uma mesma imagem usada em uma publicação dela) não são removidos do armazenamento.</li>
            <li>Cópias de segurança do banco de dados, feitas antes da exclusão. Elas podem reter os dados por um período
                limitado, até serem substituídas por cópias mais recentes. Nesse período, os dados não são usados para
                outra finalidade.</li>
            <li>Cópias do seu conteúdo que outras pessoas tenham feito fora do app (como capturas de tela). Elas não estão
                sob o nosso controle.</li>
            <li>Dados mantidos pelo Google, se você usou o login Google. Para removê-los, use as configurações da sua
                conta Google.</li>
        </ul>
    </x-legal.section>

    <x-legal.section title="Antes de excluir" id="antes-de-excluir">
        <ul>
            <li>A exclusão não pode ser desfeita. Se quiser uma cópia dos seus dados, peça antes de excluir{{ filled(config('legal.contact_email')) ? ', no e-mail de contato desta página' : ', pelo canal de contato do Ora Run' }}.</li>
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

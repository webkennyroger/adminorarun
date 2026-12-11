<x-layouts.public title="Política de Privacidade" :updated="config('legal.updated_at')">
    <p>
        Esta Política de Privacidade explica quais dados pessoais o Ora Run coleta, para que os usa, com quem os
        compartilha e quais são os seus direitos, de acordo com a Lei Geral de Proteção de Dados (LGPD, Lei nº
        13.709/2018). Ela vale para o aplicativo Ora Run e para o servidor que o atende.
    </p>
    @if (filled(config('legal.company_name')))
        <p>O controlador dos dados é {{ config('legal.company_name') }}.</p>
    @endif

    <x-legal.section title="1. Dados que coletamos" id="dados">
        <p>Coletamos apenas o que o app precisa para funcionar, divididos nos grupos abaixo.</p>
        <ul>
            <li><strong class="text-(--text-primary)">Conta:</strong> nome, e-mail e senha (guardada de forma protegida,
                nunca em texto aberto). Se você entrar com o Google, recebemos do Google seu e-mail, nome, foto e o
                identificador da sua conta Google.</li>
            <li><strong class="text-(--text-primary)">Perfil (você escolhe o que informar):</strong> sobrenome, apelido,
                foto, imagem de capa, apresentação, telefone, cidade, estado, endereço, data de nascimento, gênero,
                altura, peso, links de redes sociais e preferências de uso.</li>
            <li><strong class="text-(--text-primary)">Atividades:</strong> tipo de atividade, data e hora, distância,
                duração, ritmo, calorias, título, descrição, humor, local, fotos, pessoas marcadas, nível de
                visibilidade e a rota percorrida (pontos de GPS).</li>
            <li><strong class="text-(--text-primary)">Localização:</strong> a localização precisa do aparelho (GPS),
                como explicado na seção 2.</li>
            <li><strong class="text-(--text-primary)">Conteúdo e interações:</strong> publicações, enquetes e votos,
                comentários, curtidas, itens salvos, stories, clubes de que você participa ou que cria, segmentos,
                desafios, metas, planos de treino, quem você segue e quem segue você, usuários bloqueados e denúncias
                que você fizer.</li>
            <li><strong class="text-(--text-primary)">Mensagens:</strong> o conteúdo das conversas diretas e em grupo,
                incluindo texto, imagens, vídeos, mensagens de voz e documentos que você enviar, e dados como data,
                leitura e arquivamento.</li>
            <li><strong class="text-(--text-primary)">Notificações:</strong> avisos gerados a partir da sua atividade na
                rede, como curtidas e comentários, e avisos do sistema.</li>
            <li><strong class="text-(--text-primary)">Dados técnicos:</strong> chave de acesso da sessão (guardada em
                armazenamento seguro do aparelho) e registros de funcionamento e segurança do servidor, como endereço IP,
                data e hora dos acessos e erros.</li>
        </ul>
        <p>
            Alguns dados, como peso, altura e desempenho físico, podem ser considerados dados de saúde, que a LGPD
            classifica como sensíveis. Eles só são tratados com o seu consentimento, que você dá ao informá-los ou ao
            usar o recurso correspondente, e você pode retirá-lo a qualquer momento (seção 8).
        </p>
        <p>
            Alguns dados ficam apenas no seu aparelho e não são enviados ao servidor, como a lista de tênis que você
            cadastra para controlar o uso.
        </p>
    </x-legal.section>

    <x-legal.section title="2. Localização (GPS)" id="localizacao">
        <ul>
            <li>Pedimos permissão de localização precisa e só a usamos depois do seu aceite, para mostrar sua posição
                no mapa e registrar o trajeto, a distância e o ritmo das atividades.</li>
            <li>Durante a gravação de uma atividade, a localização continua sendo coletada mesmo com a tela bloqueada ou
                com o app em segundo plano. Uma notificação fixa fica visível enquanto a gravação está em andamento.</li>
            <li>Fora de uma gravação, a localização só é lida com o app aberto na tela de mapa.</li>
            <li>A rota só é enviada ao servidor quando você salva ou sincroniza a atividade, e só pode ser vista por
                outras pessoas conforme o nível de visibilidade escolhido (Só eu, Seguidores ou Todos).</li>
            <li>Você pode revogar a permissão a qualquer momento nas configurações do aparelho. Sem ela, o app deixa de
                registrar trajetos por GPS.</li>
        </ul>
    </x-legal.section>

    <x-legal.section title="3. Permissões do aparelho" id="permissoes">
        <ul>
            <li><strong class="text-(--text-primary)">Câmera, fotos e vídeos:</strong> para você tirar ou escolher
                imagens de atividades, perfil, clubes e conversas. Só acessamos o que você escolhe enviar.</li>
            <li><strong class="text-(--text-primary)">Microfone:</strong> para gravar as mensagens de voz das conversas.</li>
            <li><strong class="text-(--text-primary)">Notificações:</strong> para avisar sobre a gravação em andamento e
                sobre a atividade da sua rede.</li>
            <li><strong class="text-(--text-primary)">Internet:</strong> para falar com o servidor e carregar mapas.</li>
        </ul>
    </x-legal.section>

    <x-legal.section title="4. Para que usamos seus dados" id="finalidades">
        <ul>
            <li>Criar e manter sua conta e autenticar seu acesso.</li>
            <li>Registrar, guardar e exibir suas atividades, estatísticas, metas e conquistas.</li>
            <li>Permitir os recursos sociais: perfis, publicações, comentários, curtidas, stories, clubes, desafios e
                mensagens, respeitando a visibilidade que você escolheu.</li>
            <li>Enviar notificações do serviço e e-mails relacionados à conta, como a recuperação de senha.</li>
            <li>Atender denúncias, moderar conteúdo e proteger a segurança do serviço e dos usuários, inclusive
                prevenindo fraudes e abusos.</li>
            <li>Cumprir obrigações legais e exercer direitos em processos.</li>
            <li>Corrigir erros e melhorar o app.</li>
        </ul>
        <p>
            Não vendemos seus dados pessoais e não os usamos para publicidade: o Ora Run não exibe anúncios nem
            compartilha dados com redes de publicidade.
        </p>
    </x-legal.section>

    <x-legal.section title="5. Bases legais" id="bases-legais">
        <p>Tratamos seus dados com base em:</p>
        <ul>
            <li>execução do contrato (os <a href="{{ route('terms.show') }}">Termos de Uso</a>), para entregar o serviço
                que você pediu;</li>
            <li>consentimento, em especial para a localização, para os dados sensíveis e para o que você escolhe
                publicar;</li>
            <li>legítimo interesse, para segurança, prevenção a fraudes e melhoria do serviço, sempre respeitando seus
                direitos;</li>
            <li>cumprimento de obrigação legal ou regulatória e exercício regular de direitos.</li>
        </ul>
    </x-legal.section>

    <x-legal.section title="6. Com quem compartilhamos" id="compartilhamento">
        <ul>
            <li><strong class="text-(--text-primary)">Outros usuários do Ora Run:</strong> o que você publica ou deixa
                visível no perfil e nas atividades, conforme as suas configurações. Seu nome, apelido e foto de perfil
                podem aparecer para outras pessoas, inclusive em buscas e sugestões.</li>
            <li><strong class="text-(--text-primary)">Google:</strong> se você entrar com o Google, a validação do login é
                feita pelo Google. Os mapas exibidos no app são do Google Maps, que pode receber dados técnicos do
                aparelho e da região exibida, conforme a política do próprio Google.</li>
            <li><strong class="text-(--text-primary)">Prestadores de serviço:</strong> empresas que hospedam o servidor e
                enviam e-mails em nosso nome, que só podem usar os dados para prestar esse serviço.</li>
            <li><strong class="text-(--text-primary)">Autoridades:</strong> quando houver obrigação legal ou ordem
                judicial ou administrativa.</li>
        </ul>
        <p>
            Alguns desses fornecedores, como o Google, podem tratar dados fora do Brasil. Nesses casos, buscamos que a
            transferência atenda às garantias exigidas pela LGPD.
        </p>
    </x-legal.section>

    <x-legal.section title="7. Por quanto tempo guardamos" id="retencao">
        <ul>
            <li>Mantemos seus dados enquanto sua conta existir, para o serviço funcionar.</li>
            <li>Stories ficam visíveis por 24 horas.</li>
            <li>Você pode apagar atividades, publicações, comentários e conversas pelo próprio app.</li>
            <li>Ao excluir a conta, os dados ligados a ela são apagados, como detalha a página
                <a href="{{ route('account-deletion.show') }}">Exclusão de conta</a>. Podemos manter o mínimo necessário
                por prazo limitado para cumprir obrigação legal, exercer direitos em processo ou prevenir fraudes, e
                eventuais cópias de segurança podem demorar um pouco mais para serem eliminadas.</li>
        </ul>
    </x-legal.section>

    <x-legal.section title="8. Seus direitos" id="direitos">
        <p>Pela LGPD (art. 18), você pode pedir, a qualquer momento:</p>
        <ul>
            <li>confirmação de que tratamos seus dados e acesso a eles;</li>
            <li>correção de dados incompletos, inexatos ou desatualizados (você mesmo pode editar o perfil no app);</li>
            <li>anonimização, bloqueio ou eliminação de dados desnecessários, excessivos ou tratados em desacordo com a
                lei;</li>
            <li>portabilidade dos dados a outro fornecedor, nos termos da regulamentação;</li>
            <li>eliminação dos dados tratados com o seu consentimento, inclusive com a exclusão da conta;</li>
            <li>informação sobre com quem compartilhamos os dados;</li>
            <li>informação sobre a possibilidade de não consentir e sobre as consequências disso;</li>
            <li>revogação do consentimento e oposição a tratamento feito com base em outra hipótese legal;</li>
            <li>revisão de decisões tomadas apenas de forma automatizada, se houver.</li>
        </ul>
        <p>
            Para exercer esses direitos, use o contato indicado no fim desta página. Você também pode reclamar à
            Autoridade Nacional de Proteção de Dados (ANPD). Para excluir a conta, veja
            <a href="{{ route('account-deletion.show') }}">Exclusão de conta</a>.
        </p>
    </x-legal.section>

    <x-legal.section title="9. Crianças e adolescentes" id="menores">
        <p>
            O Ora Run é destinado a pessoas com 18 anos ou mais e não coleta intencionalmente dados de menores de idade.
            Se você é responsável por um menor e acredita que ele criou uma conta, entre em contato para que possamos
            excluí-la.
        </p>
    </x-legal.section>

    <x-legal.section title="10. Segurança" id="seguranca">
        <p>
            Adotamos medidas técnicas e organizacionais para proteger seus dados: as senhas são guardadas de forma
            protegida, a sessão no aparelho usa armazenamento seguro, a comunicação entre o app e o servidor usa
            conexão criptografada (HTTPS) e o acesso ao painel é restrito à equipe autorizada. Nenhum sistema é
            totalmente livre de riscos; se ocorrer um incidente de segurança que possa causar dano relevante, avisaremos
            você e a ANPD, conforme a LGPD.
        </p>
    </x-legal.section>

    <x-legal.section title="11. Alterações desta Política" id="alteracoes">
        <p>
            Podemos atualizar esta Política. A data da última atualização aparece no topo desta página e, em mudanças
            relevantes, avisaremos pelo app ou por outro meio adequado.
        </p>
    </x-legal.section>

    <x-legal.contact title="12. Contato e encarregado" />
</x-layouts.public>

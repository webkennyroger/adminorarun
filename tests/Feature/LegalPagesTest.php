<?php

use App\Models\User;

dataset('legal pages', [
    'termos' => ['terms.show', '/terms', 'Termos de Uso', ['O que é o Ora Run', 'Condutas proibidas', 'Lei aplicável e foro']],
    'privacidade' => ['policy.show', '/policy', 'Política de Privacidade', ['Localização (GPS)', 'LGPD', 'Seus direitos', 'Crianças e adolescentes']],
    'exclusão' => ['account-deletion.show', '/account-deletion', 'Exclusão de conta', ['Como excluir a conta', 'O que é apagado', 'O que pode ser mantido']],
]);

beforeEach(function () {
    config([
        'legal.company_name' => null,
        'legal.company_document' => null,
        'legal.company_address' => null,
        'legal.contact_email' => null,
        'legal.dpo_name' => null,
    ]);
});

test('legal pages are public and show their key sections', function (string $route, string $path, string $title, array $sections) {
    expect(route($route, absolute: false))->toBe($path);

    $response = $this->get($path)->assertOk()->assertSee($title)->assertSee('Última atualização: 11/12/2026');

    foreach ($sections as $section) {
        $response->assertSee($section);
    }
})->with('legal pages');

test('legal pages do not redirect a logged in non-admin user', function () {
    $this->actingAs(User::factory()->create())->get('/terms')->assertOk();
});

test('the contact section only appears when the contact e-mail is configured', function (string $route) {
    $this->get(route($route))->assertDontSee('id="contato"', false)->assertDontSee('mailto:contato@exemplo.test', false);

    config(['legal.contact_email' => 'contato@exemplo.test']);

    $this->get(route($route))->assertOk()->assertSee('contato@exemplo.test');
})->with(['terms.show', 'policy.show', 'account-deletion.show']);

test('company details are optional and only appear when configured', function () {
    config(['legal.contact_email' => 'contato@exemplo.test']);

    $this->get(route('policy.show'))
        ->assertDontSee('CNPJ:')
        ->assertDontSee('Endereço:')
        ->assertDontSee('Responsável:')
        ->assertDontSee('Encarregado pelo tratamento de dados:');

    config([
        'legal.company_name' => 'Empresa Exemplo Ltda',
        'legal.company_document' => '00.000.000/0001-00',
        'legal.company_address' => 'Rua Exemplo, 1',
        'legal.dpo_name' => 'Fulana de Tal',
    ]);

    $this->get(route('policy.show'))
        ->assertSee('Empresa Exemplo Ltda')
        ->assertSee('CNPJ:')
        ->assertSee('00.000.000/0001-00')
        ->assertSee('Rua Exemplo, 1')
        ->assertSee('Fulana de Tal');
});

test('legal pages carry no placeholder text', function (string $route) {
    $this->get(route($route))
        ->assertDontSee('em construção', false)
        ->assertDontSee('Conteúdo em construção')
        ->assertDontSee('[preencher');
})->with(['terms.show', 'policy.show', 'account-deletion.show']);

test('the account deletion page describes the in-app flow and no longer promises a waiting period', function () {
    $this->get(route('account-deletion.show'))
        ->assertOk()
        ->assertSeeInOrder(['Perfil', 'Privacidade', 'Excluir conta', 'Excluir minha conta'])
        ->assertSee('apagada na hora')
        ->assertSee('Cópias de segurança do banco de dados')
        ->assertDontSee('15 dias')
        ->assertDontSee('Prazo');
});

test('the account deletion page describes what is erased and keeps the payment processor and backup notes', function () {
    config(['legal.contact_email' => 'contato@exemplo.test']);

    $text = preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($this->get(route('account-deletion.show'))->assertOk()->getContent())));

    foreach ([
        'a conta não é excluída',
        'pelo mesmo procedimento do aplicativo',
        'anexos de conversas (enviados e recebidos)',
        'imagens dos clubes e fotos dos eventos que você criou',
        'as imagens que outras pessoas puseram em comentários nas suas publicações e atividades',
        'processador de pagamentos (Stripe)',
        'podem ser mantidos por obrigações legais e fiscais',
        'Cópias de segurança do banco de dados',
    ] as $sentence) {
        expect($text)->toContain($sentence);
    }
});

test('the e-mail request alternative on the account deletion page only appears when the contact e-mail is configured', function () {
    $this->get(route('account-deletion.show'))
        ->assertDontSee('Não consegue entrar ou não tem mais o aplicativo?')
        ->assertDontSee('mailto:', false);

    config(['legal.contact_email' => 'contato@exemplo.test']);

    $this->get(route('account-deletion.show'))
        ->assertSee('Não consegue entrar ou não tem mais o aplicativo?')
        ->assertSee('mailto:contato@exemplo.test?subject=Exclus%C3%A3o%20de%20conta', false);
});

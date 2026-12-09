{{--
    Número que sobe de 0 até o valor ao aparecer (ver window.countUp em resources/js/components/confirm.js). O texto
    já vem formatado do servidor; com "reduzir movimento" ele só fica como está.
    <x-admin.count :to="$total" />  ·  <x-admin.count :to="$cents" kind="money" />

    to: valor inteiro · kind: int (padrão) | money (valor em centavos, formata em R$)
--}}
@props(['to' => 0, 'kind' => 'int'])

<span {{ $attributes }} x-data="countUp({{ (int) $to }}, '{{ $kind }}')">{{ $kind === 'money' ? 'R$ '.number_format(((int) $to) / 100, 2, ',', '.') : number_format((int) $to, 0, ',', '.') }}</span>

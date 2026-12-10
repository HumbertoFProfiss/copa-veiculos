<?php

use App\Livewire\Veiculos\Form;
use App\Models\Empresa;
use App\Models\Veiculo;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(Tests\TestCase::class);

beforeEach(fn () => usarMysqlRealDeDev());

/**
 * Regressao: os campos de preco do veiculo (compra, venda, fipe, etc) eram
 * input type=number, que interpreta "." como separador decimal. Um usuario
 * digitando "60.000" (ponto de milhar, forma normal de escrever em
 * portugues) acabava salvando R$ 60,00 (ou R$ 6,00, dependendo de quantos
 * zeros) em vez de R$ 60.000,00 - mesmo bug corrigido antes em Vendas\Nova.
 */
it('salva o preco de compra corretamente quando digitado com ponto de milhar', function () {
    $empresa = Empresa::first();
    app()->instance('tenant', $empresa);
    $user = usuarioProprietario($empresa);

    Livewire::actingAs($user)->test(Form::class)
        ->set('marca', 'VeiculoPrecoTeste'.Str::random(6))
        ->set('modelo', 'P')
        ->set('preco_compra', '60.000')
        ->set('preco_venda', '65.800')
        ->call('salvar')
        ->assertHasNoErrors();

    $veiculo = Veiculo::where('modelo', 'P')->latest('id')->first();
    expect($veiculo)->not->toBeNull()
        ->and((float) $veiculo->preco_compra)->toBe(60000.0)
        ->and((float) $veiculo->preco_venda)->toBe(65800.0);

    $veiculo->delete();
});

it('avisa quando o valor de compra fica bem menor que o valor de venda (sinal de erro de digitacao)', function () {
    $empresa = Empresa::first();
    app()->instance('tenant', $empresa);
    $user = usuarioProprietario($empresa);

    Livewire::actingAs($user)->test(Form::class)
        ->set('preco_compra', '6')
        ->set('preco_venda', '65.800')
        ->assertSee('Valor de compra (R$ 6,00) parece muito diferente do valor de venda (R$ 65.800,00)');
});

it('nao avisa quando compra e venda estao numa proporcao normal', function () {
    $empresa = Empresa::first();
    app()->instance('tenant', $empresa);
    $user = usuarioProprietario($empresa);

    Livewire::actingAs($user)->test(Form::class)
        ->set('preco_compra', '50.000')
        ->set('preco_venda', '65.800')
        ->assertDontSee('parece muito diferente');
});

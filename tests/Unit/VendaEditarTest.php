<?php

use App\Livewire\Vendas\Editar;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Veiculo;
use App\Models\Venda;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(Tests\TestCase::class);

beforeEach(fn () => usarMysqlRealDeDev());

function criarVendaPendenteParaEdicao(): array
{
    $empresa = Empresa::first();
    app()->instance('tenant', $empresa);
    $user = usuarioProprietario($empresa);

    $veiculo = Veiculo::create([
        'empresa_id' => $empresa->id,
        'marca' => 'VendaEditarTeste'.Str::random(6),
        'modelo' => 'E',
        'slug' => Str::slug('venda-editar-teste-'.Str::random(8)),
        'km' => 0, 'portas' => 4, 'tipo_propriedade' => 'proprio',
        'data_entrada' => now(), 'status' => 'disponivel', 'preco_venda' => 60000,
    ]);
    $cliente = Cliente::create(['empresa_id' => $empresa->id, 'nome' => 'Cliente Venda Editar Teste '.Str::random(4)]);

    $venda = Venda::create([
        'empresa_id' => $empresa->id,
        'filial_id' => $veiculo->filial_id,
        'veiculo_id' => $veiculo->id,
        'cliente_id' => $cliente->id,
        'vendedor_id' => $user->id,
        'forma_pagamento' => 'dinheiro',
        'preco_venda' => 6, // simula o bug real: usuario digitou "60.000" e o sistema salvou 6,00
        'desconto' => 0,
        'status' => 'pendente',
        'data_venda' => now(),
        'prazo_garantia_dias' => 90,
    ]);
    $venda->pagamentos()->create(['forma_pagamento' => 'dinheiro', 'valor' => 6]);

    return [$empresa, $user, $veiculo, $cliente, $venda];
}

it('corrige o valor de uma venda pendente que foi salva errada', function () {
    [$empresa, $user, $veiculo, $cliente, $venda] = criarVendaPendenteParaEdicao();

    Livewire::actingAs($user)->test(Editar::class, ['venda' => $venda])
        ->assertSet('preco_venda', '6.00')
        ->set('preco_venda', '60.000')
        ->set('pagamentos.0.valor', '60.000')
        ->call('salvar')
        ->assertHasNoErrors();

    $venda->refresh();
    expect((float) $venda->preco_venda)->toBe(60000.0)
        ->and((float) $venda->pagamentos()->first()->valor)->toBe(60000.0);

    $venda->pagamentos()->delete();
    $venda->delete();
    $veiculo->delete();
    $cliente->delete();
});

it('bloqueia edicao de uma venda ja confirmada', function () {
    [$empresa, $user, $veiculo, $cliente, $venda] = criarVendaPendenteParaEdicao();

    $venda->update(['status' => 'confirmada']);

    Livewire::actingAs($user)->test(Editar::class, ['venda' => $venda])
        ->assertStatus(403);

    $venda->pagamentos()->delete();
    $venda->delete();
    $veiculo->delete();
    $cliente->delete();
});

it('continua exigindo que a soma das formas bata com o valor da venda ao editar', function () {
    [$empresa, $user, $veiculo, $cliente, $venda] = criarVendaPendenteParaEdicao();

    Livewire::actingAs($user)->test(Editar::class, ['venda' => $venda])
        ->set('preco_venda', '60.000')
        ->set('pagamentos.0.valor', '30.000')
        ->call('salvar')
        ->assertHasErrors(['pagamentos']);

    $venda->refresh();
    expect((float) $venda->preco_venda)->toBe(6.0);

    $venda->pagamentos()->delete();
    $venda->delete();
    $veiculo->delete();
    $cliente->delete();
});

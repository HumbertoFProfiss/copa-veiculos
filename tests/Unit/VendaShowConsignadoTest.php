<?php

use App\Livewire\Vendas\Show;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Veiculo;
use App\Models\Venda;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(Tests\TestCase::class);

beforeEach(fn () => usarMysqlRealDeDev());

it('mostra comissao e repasse (nao preco de compra) pra veiculo consignado', function () {
    $empresa = Empresa::first();
    app()->instance('tenant', $empresa);
    $user = usuarioProprietario($empresa);

    $veiculo = Veiculo::create([
        'empresa_id' => $empresa->id,
        'marca' => 'ConsignadoTeste'.Str::random(6),
        'modelo' => 'G',
        'slug' => Str::slug('consignado-teste-'.Str::random(8)),
        'km' => 0, 'portas' => 4, 'tipo_propriedade' => 'consignado',
        'consignado_nome' => 'Dono do carro', 'consignado_comissao_tipo' => 'fixa', 'consignado_comissao_valor' => 3000,
        'preco_compra' => 6, 'data_entrada' => now(), 'status' => 'vendido', 'preco_venda' => 60000,
    ]);
    $cliente = Cliente::create(['empresa_id' => $empresa->id, 'nome' => 'Cliente Consignado Teste '.Str::random(4)]);
    $venda = Venda::create([
        'empresa_id' => $empresa->id, 'veiculo_id' => $veiculo->id, 'cliente_id' => $cliente->id,
        'vendedor_id' => $user->id, 'forma_pagamento' => 'avista', 'preco_venda' => 60000, 'desconto' => 0,
        'status' => 'confirmada', 'data_venda' => now(),
    ]);

    Livewire::actingAs($user)->test(Show::class, ['venda' => $venda])
        ->assertSee('Comissão da revenda (consignado)')
        ->assertSee('Repasse ao proprietário')
        ->assertDontSee('Preço de compra');

    $venda->delete();
    $veiculo->delete();
    $cliente->delete();
});

it('continua mostrando preco de compra pra veiculo proprio', function () {
    $empresa = Empresa::first();
    app()->instance('tenant', $empresa);
    $user = usuarioProprietario($empresa);

    $veiculo = Veiculo::create([
        'empresa_id' => $empresa->id,
        'marca' => 'ProprioTeste'.Str::random(6),
        'modelo' => 'G',
        'slug' => Str::slug('proprio-teste-'.Str::random(8)),
        'km' => 0, 'portas' => 4, 'tipo_propriedade' => 'proprio',
        'data_entrada' => now(), 'status' => 'vendido', 'preco_compra' => 40000, 'preco_venda' => 50000,
    ]);
    $cliente = Cliente::create(['empresa_id' => $empresa->id, 'nome' => 'Cliente Proprio Teste '.Str::random(4)]);
    $venda = Venda::create([
        'empresa_id' => $empresa->id, 'veiculo_id' => $veiculo->id, 'cliente_id' => $cliente->id,
        'vendedor_id' => $user->id, 'forma_pagamento' => 'avista', 'preco_venda' => 50000, 'desconto' => 0,
        'status' => 'confirmada', 'data_venda' => now(),
    ]);

    Livewire::actingAs($user)->test(Show::class, ['venda' => $venda])
        ->assertSee('Preço de compra')
        ->assertDontSee('Comissão da revenda (consignado)');

    $venda->delete();
    $veiculo->delete();
    $cliente->delete();
});

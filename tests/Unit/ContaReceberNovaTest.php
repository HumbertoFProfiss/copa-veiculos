<?php

use App\Livewire\Financeiro\ContasReceber;
use App\Models\Cliente;
use App\Models\ContaReceber;
use App\Models\Empresa;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(Tests\TestCase::class);

beforeEach(fn () => usarMysqlRealDeDev());

it('cadastra uma nova conta a receber manualmente', function () {
    $empresa = Empresa::first();
    app()->instance('tenant', $empresa);
    $user = usuarioProprietario($empresa);

    $cliente = Cliente::create(['empresa_id' => $empresa->id, 'nome' => 'Cliente Receber Teste '.Str::random(4)]);

    Livewire::actingAs($user)->test(ContasReceber::class)
        ->call('novo')
        ->set('descricao', 'Comissão do refinanciamento do carro do Marcelo Vizinho')
        ->set('valor', '1.265')
        ->set('vencimento', now()->format('Y-m-d'))
        ->set('cliente_id', $cliente->id)
        ->call('salvar')
        ->assertHasNoErrors();

    $conta = ContaReceber::where('descricao', 'Comissão do refinanciamento do carro do Marcelo Vizinho')->first();
    expect($conta)->not->toBeNull()
        ->and((float) $conta->valor)->toBe(1265.0)
        ->and($conta->status)->toBe('pendente')
        ->and($conta->cliente_id)->toBe($cliente->id);

    $conta->delete();
    $cliente->delete();
});

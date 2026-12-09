<?php

use App\Livewire\Chamadas\Index as ChamadasIndex;
use App\Livewire\Clientes\Index as ClientesIndex;
use App\Models\ChamadaProposta;
use App\Models\Cliente;
use App\Models\Empresa;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(Tests\TestCase::class);

beforeEach(fn () => usarMysqlRealDeDev());

/**
 * Regressao: clientes antigos (de antes da migracao do site, ou so sem
 * campo preenchido mesmo) tem cpf/email/telefone/etc e o meio_divulgacao
 * (campo novo, NULL pra todo mundo ainda) como NULL no banco. O editar()
 * fazia um fill() direto que quebrava com TypeError ao tentar colocar NULL
 * numa propriedade string nao-nullable.
 */
it('abre pra edicao um cliente com cpf, email e meio_divulgacao nulos sem quebrar', function () {
    $empresa = Empresa::first();
    app()->instance('tenant', $empresa);
    $user = usuarioProprietario($empresa);

    $cliente = Cliente::create([
        'empresa_id' => $empresa->id,
        'nome' => 'Cliente Antigo Teste '.Str::random(6),
        // cpf, email, telefone, whatsapp, cep, endereco, cidade, uf,
        // meio_divulgacao, data_nascimento ficam todos NULL de proposito.
    ]);

    Livewire::actingAs($user)->test(ClientesIndex::class)
        ->call('editar', $cliente->id)
        ->assertSet('cpf', '')
        ->assertSet('email', '')
        ->assertSet('meio_divulgacao', '')
        ->assertHasNoErrors();

    $cliente->delete();
});

it('abre pra edicao uma chamada com observacoes, veiculo_procurado e meio_divulgacao nulos sem quebrar', function () {
    $empresa = Empresa::first();
    app()->instance('tenant', $empresa);
    $user = usuarioProprietario($empresa);

    $chamada = ChamadaProposta::create([
        'empresa_id' => $empresa->id,
        'tipo' => 'whatsapp',
        'intencao' => 'comprar',
        'resultado' => 'sem_resposta',
        // cliente_id, veiculo_id, veiculo_procurado, observacoes,
        // meio_divulgacao, data_nascimento ficam todos NULL de proposito.
    ]);

    Livewire::actingAs($user)->test(ChamadasIndex::class)
        ->call('editar', $chamada->id)
        ->assertSet('observacoes', '')
        ->assertSet('veiculo_procurado', '')
        ->assertSet('meio_divulgacao', '')
        ->assertHasNoErrors();

    $chamada->delete();
});

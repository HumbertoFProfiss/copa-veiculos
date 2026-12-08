<?php

namespace App\Livewire\Vendas;

use App\Livewire\Concerns\ParseValorBr;
use App\Models\Cliente;
use App\Models\User;
use App\Models\Veiculo;
use App\Models\Venda;
use App\Services\Financeiro\ComissaoCalculator;
use Livewire\Component;

/**
 * So e possivel editar vendas pendentes - uma vez confirmada, a venda ja
 * disparou efeitos colaterais (veiculo marcado como vendido, repasse de
 * consignacao gerado, anuncios despublicados - ver ConfirmadorVenda) que
 * nao fazem sentido desfazer so pra corrigir um valor digitado errado.
 */
class Editar extends Component
{
    use ParseValorBr;

    public Venda $venda;

    public ?int $veiculo_id = null;

    public ?int $cliente_id = null;

    public ?int $vendedor_id = null;

    /**
     * Sem tipo de proposito - ver mesmo comentario em Vendas\Nova. Um tipo
     * float (ou union com float) faz o Livewire converter o texto digitado
     * pra float antes do parseValorBr() rodar, reintroduzindo o bug do
     * ponto como milhar.
     */
    public $preco_venda = null;

    public $desconto = 0;

    public string $data_venda = '';

    public int $prazo_garantia_dias = 90;

    public array $pagamentos = [];

    public ?string $troca_marca = null;

    public ?string $troca_modelo = null;

    public ?int $troca_ano_modelo = null;

    public ?string $troca_placa = null;

    public ?int $troca_km = null;

    public $troca_valor_avaliado = null;

    public $lucro_financeiro = 0;

    public ?string $instituicao_financeira = null;

    public $impostos = 0;

    public ?float $precoAnunciado = null;

    public array $formasPagamentoDisponiveis = [
        'dinheiro' => 'Dinheiro',
        'pix' => 'Pix',
        'transferencia' => 'Transferência',
        'cartao_debito' => 'Cartão de débito',
        'cartao_credito' => 'Cartão de crédito',
        'financiamento' => 'Financiamento',
        'consorcio' => 'Consórcio',
        'troca' => 'Veículo na troca',
    ];

    public function mount(Venda $venda): void
    {
        abort_if($venda->status !== 'pendente', 403, 'Só é possível editar vendas pendentes - cancele e cadastre de novo, ou confirme a venda primeiro.');

        $this->venda = $venda;
        $this->veiculo_id = $venda->veiculo_id;
        $this->cliente_id = $venda->cliente_id;
        $this->vendedor_id = $venda->vendedor_id;
        $this->preco_venda = (string) $venda->preco_venda;
        $this->desconto = (string) $venda->desconto;
        $this->data_venda = $venda->data_venda->format('Y-m-d');
        $this->prazo_garantia_dias = $venda->prazo_garantia_dias ?? 90;
        $this->lucro_financeiro = (string) $venda->lucro_financeiro;
        $this->instituicao_financeira = $venda->instituicao_financeira;
        $this->impostos = (string) $venda->impostos;
        $this->precoAnunciado = $venda->veiculo?->preco_venda;

        $this->pagamentos = $venda->pagamentos->map(fn ($p) => [
            'forma' => $p->forma_pagamento,
            'valor' => (string) $p->valor,
            'observacao' => $p->observacao,
        ])->values()->all();

        if (empty($this->pagamentos)) {
            $this->pagamentos = [['forma' => 'dinheiro', 'valor' => null, 'observacao' => null]];
        }

        $troca = $venda->carroTroca->first();
        if ($troca) {
            $this->troca_marca = $troca->marca;
            $this->troca_modelo = $troca->modelo;
            $this->troca_ano_modelo = $troca->ano_modelo;
            $this->troca_placa = $troca->placa;
            $this->troca_km = $troca->km;
            $this->troca_valor_avaliado = (string) $troca->valor_avaliado;
        }
    }

    public function updatedVeiculoId($valor): void
    {
        $this->precoAnunciado = Veiculo::find($valor)?->preco_venda;
    }

    public function adicionarPagamento(): void
    {
        $this->pagamentos[] = ['forma' => 'dinheiro', 'valor' => null, 'observacao' => null];
    }

    public function removerPagamento(int $indice): void
    {
        if (count($this->pagamentos) <= 1) {
            return;
        }

        unset($this->pagamentos[$indice]);
        $this->pagamentos = array_values($this->pagamentos);
    }

    public function totalPagamentos(): float
    {
        return round(collect($this->pagamentos)->sum(fn ($p) => $this->parseValorBr($p['valor'] ?? null) ?? 0), 2);
    }

    public function totalVenda(): float
    {
        return round(($this->parseValorBr($this->preco_venda) ?? 0) - ($this->parseValorBr($this->desconto) ?? 0), 2);
    }

    public function temPagamentoTroca(): bool
    {
        return collect($this->pagamentos)->contains(fn ($p) => ($p['forma'] ?? null) === 'troca');
    }

    protected function rules(): array
    {
        $trocaObrigatoria = $this->temPagamentoTroca() ? 'required' : 'nullable';

        return [
            'veiculo_id' => 'required|exists:veiculos,id',
            'cliente_id' => 'required|exists:clientes,id',
            'vendedor_id' => 'required|exists:users,id',
            'preco_venda' => 'required|numeric|min:0',
            'desconto' => 'nullable|numeric|min:0',
            'data_venda' => 'required|date',
            'prazo_garantia_dias' => 'required|integer|min:0',
            'pagamentos' => 'required|array|min:1',
            'pagamentos.*.forma' => 'required|in:'.implode(',', array_keys($this->formasPagamentoDisponiveis)),
            'pagamentos.*.valor' => 'required|numeric|min:0.01',
            'pagamentos.*.observacao' => 'nullable|string|max:255',
            'troca_marca' => "{$trocaObrigatoria}|string|max:255",
            'troca_modelo' => "{$trocaObrigatoria}|string|max:255",
            'troca_ano_modelo' => 'nullable|integer|min:1950|max:'.(now()->year + 1),
            'troca_placa' => 'nullable|string|max:8',
            'troca_km' => 'nullable|integer|min:0',
            'troca_valor_avaliado' => "{$trocaObrigatoria}|numeric|min:0",
            'lucro_financeiro' => 'nullable|numeric|min:0',
            'instituicao_financeira' => 'nullable|string|max:100',
            'impostos' => 'nullable|numeric|min:0',
        ];
    }

    public function salvar()
    {
        $this->authorize('vendas.criar');

        abort_if($this->venda->status !== 'pendente', 403);

        $this->preco_venda = $this->parseValorBr($this->preco_venda);
        $this->desconto = $this->parseValorBr($this->desconto) ?? 0;
        $this->troca_valor_avaliado = $this->parseValorBr($this->troca_valor_avaliado);
        $this->lucro_financeiro = $this->parseValorBr($this->lucro_financeiro) ?? 0;
        $this->impostos = $this->parseValorBr($this->impostos) ?? 0;
        foreach ($this->pagamentos as $indice => $pagamento) {
            $this->pagamentos[$indice]['valor'] = $this->parseValorBr($pagamento['valor'] ?? null);
        }

        $dados = $this->validate();

        if (abs($this->totalPagamentos() - $this->totalVenda()) > 0.01) {
            $this->addError('pagamentos', sprintf(
                'A soma das formas de pagamento (R$ %s) precisa bater com o valor da venda (R$ %s).',
                number_format($this->totalPagamentos(), 2, ',', '.'),
                number_format($this->totalVenda(), 2, ',', '.'),
            ));

            return;
        }

        $dadosTroca = [
            'marca' => $dados['troca_marca'] ?? null,
            'modelo' => $dados['troca_modelo'] ?? null,
            'ano_modelo' => $dados['troca_ano_modelo'] ?? null,
            'placa' => $dados['troca_placa'] ?? null,
            'km' => $dados['troca_km'] ?? null,
            'valor_avaliado' => $dados['troca_valor_avaliado'] ?? null,
        ];
        unset($dados['troca_marca'], $dados['troca_modelo'], $dados['troca_ano_modelo'], $dados['troca_placa'], $dados['troca_km'], $dados['troca_valor_avaliado']);

        $pagamentos = $dados['pagamentos'];
        unset($dados['pagamentos']);

        $dados['forma_pagamento'] = count($pagamentos) > 1
            ? 'misto'
            : $pagamentos[0]['forma'];

        $dados['filial_id'] = Veiculo::find($dados['veiculo_id'])?->filial_id;

        $this->venda->update($dados);

        $this->venda->pagamentos()->delete();
        foreach ($pagamentos as $pagamento) {
            $this->venda->pagamentos()->create([
                'forma_pagamento' => $pagamento['forma'],
                'valor' => $pagamento['valor'],
                'observacao' => $pagamento['observacao'] ?? null,
            ]);
        }

        $this->venda->carroTroca()->delete();
        if ($this->temPagamentoTroca()) {
            $this->venda->carroTroca()->create($dadosTroca);
        }

        $this->venda->update(['comissao_vendedor' => (new ComissaoCalculator)->calcular($this->venda)]);

        session()->flash('sucesso', 'Venda atualizada com sucesso.');

        return redirect()->route('admin.vendas.show', $this->venda);
    }

    public function render()
    {
        return view('livewire.vendas.editar', [
            'veiculos' => Veiculo::where('status', 'disponivel')->orWhere('id', $this->veiculo_id)->orderBy('marca')->get(),
            'clientes' => Cliente::orderBy('nome')->get(),
            'vendedores' => User::orderBy('name')->get(),
        ])->layout('layouts.admin', ['title' => 'Editar venda']);
    }
}

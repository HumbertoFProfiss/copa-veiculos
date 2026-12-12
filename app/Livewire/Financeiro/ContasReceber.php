<?php

namespace App\Livewire\Financeiro;

use App\Livewire\Concerns\ParseValorBr;
use App\Livewire\Concerns\WithDataTable;
use App\Models\CategoriaFinanceira;
use App\Models\Cliente;
use App\Models\ContaReceber;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class ContasReceber extends Component
{
    use WithDataTable;
    use ParseValorBr;

    public bool $mostrarForm = false;

    public ?int $editandoId = null;

    public ?int $categoria_id = null;

    public ?int $cliente_id = null;

    public string $descricao = '';

    /** Sem tipo declarado de propósito - ver App\Livewire\Concerns\ParseValorBr. */
    public $valor = null;

    public string $vencimento = '';

    public string $recorrencia = 'nenhuma';

    protected function rules(): array
    {
        return [
            'descricao' => 'required|string|max:150',
            'valor' => 'required|numeric|min:0.01',
            'vencimento' => 'required|date',
            'categoria_id' => 'nullable|exists:categorias_financeiras,id',
            'cliente_id' => 'nullable|exists:clientes,id',
            'recorrencia' => 'required|in:nenhuma,semanal,mensal,anual',
        ];
    }

    public function novo(): void
    {
        $this->authorize('financeiro.criar');
        $this->reset(['editandoId', 'categoria_id', 'cliente_id', 'descricao', 'valor', 'vencimento']);
        $this->recorrencia = 'nenhuma';
        $this->mostrarForm = true;
    }

    public function salvar(): void
    {
        $this->authorize('financeiro.criar');
        $this->valor = $this->parseValorBr($this->valor);
        $dados = $this->validate();
        $dados['status'] = 'pendente';

        ContaReceber::create($dados);

        $this->mostrarForm = false;
        session()->flash('sucesso', 'Conta a receber lançada.');
    }

    public function marcarRecebido(int $id, ?string $dataPagamento = null): void
    {
        $this->authorize('financeiro.aprovar');

        $data = $dataPagamento ? \Illuminate\Support\Carbon::parse($dataPagamento) : now();

        ContaReceber::where('id', $id)->update(['status' => 'recebido', 'pagamento' => $data]);
    }

    protected function query(): Builder
    {
        return ContaReceber::with(['categoria', 'cliente']);
    }

    public function render()
    {
        return view('livewire.financeiro.contas-receber', [
            'contas' => $this->query()->orderBy($this->ordenarPor, $this->ordenarDirecao)->paginate($this->porPagina),
            'categorias' => CategoriaFinanceira::where('tipo', 'receita')->get(),
            'clientes' => Cliente::orderBy('nome')->get(),
            'totalPendente' => ContaReceber::where('status', 'pendente')->sum('valor'),
        ])->layout('layouts.admin', ['title' => 'Contas a Receber']);
    }
}

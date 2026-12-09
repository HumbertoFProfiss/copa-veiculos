<?php

namespace App\Livewire\Clientes;

use App\Livewire\Concerns\WithDataTable;
use App\Models\Cliente;
use App\Services\Cep\ConsultaCepException;
use App\Services\Cep\ConsultaCepService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class Index extends Component
{
    use WithDataTable;

    public bool $mostrarForm = false;

    public ?int $editandoId = null;

    public string $nome = '';

    public string $cpf = '';

    public string $email = '';

    public string $telefone = '';

    public string $whatsapp = '';

    public string $cep = '';

    public string $endereco = '';

    public string $cidade = '';

    public string $uf = '';

    public ?string $consultaCepErro = null;

    public string $data_nascimento = '';

    public string $meio_divulgacao = '';

    protected function rules(): array
    {
        return [
            'nome' => 'required|string|max:150',
            'cpf' => 'nullable|string|max:14',
            'email' => 'nullable|email|max:150',
            'telefone' => 'nullable|string|max:20',
            'whatsapp' => 'nullable|string|max:20',
            'cep' => 'nullable|string|max:9',
            'endereco' => 'nullable|string|max:255',
            'cidade' => 'nullable|string|max:100',
            'uf' => 'nullable|string|max:2',
            'data_nascimento' => 'nullable|date',
            'meio_divulgacao' => 'nullable|in:'.implode(',', array_keys(Cliente::MEIO_DIVULGACAO_LABELS)),
        ];
    }

    public function novo(): void
    {
        $this->authorize('clientes.criar');
        $this->reset(['editandoId', 'nome', 'cpf', 'email', 'telefone', 'whatsapp', 'cep', 'endereco', 'cidade', 'uf', 'consultaCepErro', 'data_nascimento', 'meio_divulgacao']);
        $this->mostrarForm = true;
    }

    public function editar(int $id): void
    {
        $this->authorize('clientes.editar');
        $cliente = Cliente::findOrFail($id);
        $this->editandoId = $cliente->id;
        $this->consultaCepErro = null;

        // Todos esses campos (exceto nome) sao nullable no banco - varios
        // clientes antigos nao tem cpf/email/etc preenchido, e meio_divulgacao
        // e novo (nenhum cliente tem ainda). Um fill() direto com o valor NULL
        // do banco quebra porque as propriedades aqui sao string, nao ?string.
        $this->nome = $cliente->nome ?? '';
        $this->cpf = $cliente->cpf ?? '';
        $this->email = $cliente->email ?? '';
        $this->telefone = $cliente->telefone ?? '';
        $this->whatsapp = $cliente->whatsapp ?? '';
        $this->cep = $cliente->cep ?? '';
        $this->endereco = $cliente->endereco ?? '';
        $this->cidade = $cliente->cidade ?? '';
        $this->uf = $cliente->uf ?? '';
        $this->meio_divulgacao = $cliente->meio_divulgacao ?? '';
        $this->data_nascimento = $cliente->data_nascimento?->format('Y-m-d') ?? '';

        $this->mostrarForm = true;
    }

    public function buscarCep(): void
    {
        $this->consultaCepErro = null;

        try {
            $dados = app(ConsultaCepService::class)->consultar($this->cep);
        } catch (ConsultaCepException $e) {
            $this->consultaCepErro = $e->getMessage();

            return;
        }

        $this->endereco = $dados['endereco'];
        $this->cidade = $dados['cidade'];
        $this->uf = $dados['uf'];
    }

    public function salvar(): void
    {
        $this->authorize($this->editandoId ? 'clientes.editar' : 'clientes.criar');

        $dados = $this->validate();
        $dados['data_nascimento'] = $dados['data_nascimento'] ?: null;
        $dados['meio_divulgacao'] = $dados['meio_divulgacao'] ?: null;

        if ($this->editandoId) {
            Cliente::findOrFail($this->editandoId)->update($dados);
        } else {
            Cliente::create($dados);
        }

        $this->mostrarForm = false;
        session()->flash('sucesso', 'Cliente salvo com sucesso.');
    }

    public function excluir(int $id): void
    {
        $this->authorize('clientes.excluir');
        Cliente::findOrFail($id)->delete();
        session()->flash('sucesso', 'Cliente removido.');
    }

    protected function query(): Builder
    {
        return Cliente::query()
            ->when($this->busca, function (Builder $q) {
                $termo = "%{$this->busca}%";
                $q->where(function (Builder $q) use ($termo) {
                    $q->where('nome', 'like', $termo)
                        ->orWhere('cpf', 'like', $termo)
                        ->orWhere('email', 'like', $termo)
                        ->orWhere('telefone', 'like', $termo);
                });
            });
    }

    public function render()
    {
        return view('livewire.clientes.index', [
            'clientes' => $this->query()->orderBy($this->ordenarPor, $this->ordenarDirecao)->paginate($this->porPagina),
        ])->layout('layouts.admin', ['title' => 'Clientes']);
    }
}

<?php

namespace App\Livewire\Veiculos;

use App\Livewire\Concerns\ParseValorBr;
use App\Models\Filial;
use App\Models\Fornecedor;
use App\Models\Veiculo;
use App\Models\VeiculoOpcional;
use App\Models\VeiculoVideo;
use App\Services\ConsultaPlaca\ConsultaPlacaException;
use App\Services\ConsultaPlaca\ConsultaPlacaService;
use App\Services\Ia\AiProviderFactory;
use App\Services\Ia\DescricaoGerador;
use Livewire\Attributes\On;
use Livewire\Component;

class Form extends Component
{
    use ParseValorBr;

    public ?Veiculo $veiculo = null;

    public string $placaConsulta = '';

    public ?string $consultaPlacaErro = null;

    public ?string $consultaPlacaAlerta = null;

    public string $marca = '';

    public string $modelo = '';

    public ?string $versao = '';

    public ?string $descricao = '';

    /** Sugestão de descrição da IA ainda não aceita, usada só na tela de Novo Veículo (sem $veiculo salvo pra vincular uma IaSugestao). */
    public ?string $descricaoSugeridaPendente = null;

    public ?int $ano_fabricacao = null;

    public ?int $ano_modelo = null;

    public int $km = 0;

    public ?string $combustivel = '';

    public ?string $cambio = '';

    public ?string $cor = '';

    public ?int $portas = null;

    public ?string $motor = '';

    public ?string $placa = '';

    public ?string $numero_chassi = '';

    public ?string $renavam = '';

    public ?string $numero_estoque = '';

    public string $tipo_propriedade = 'proprio';

    public ?int $fornecedor_id = null;

    public ?int $filial_id = null;

    public ?string $consignado_nome = '';

    public ?string $consignado_telefone = '';

    public ?string $consignado_comissao_tipo = null;

    /**
     * Sem tipo de proposito nos campos de valor em reais abaixo: um tipo
     * float faz o Livewire converter o texto digitado pra float antes do
     * parseValorBr() rodar, fazendo "60.000" (ponto de milhar) virar 60.0
     * em vez de 60000.0 (ver ParseValorBr e o mesmo bug corrigido em
     * Vendas\Nova).
     */
    public $consignado_comissao_valor = null;

    /** Campos só de exibição - espelham consignado_comissao_valor/tipo, sempre sincronizados a partir do valor mínimo combinado com o dono (ou do percentual). */
    public $consignado_valor_minimo = null;

    public $consignado_comissao_pct = null;

    public $preco_compra = null;

    public $preco_tabela_fipe = null;

    public $preco_anuncio = null;

    public $preco_venda = null;

    public $preco_minimo = null;

    public ?string $situacao_documental = '';

    public bool $chave_reserva = false;

    public bool $manual = false;

    public ?string $estado_conservacao = '';

    public bool $gravame = false;

    public $debitos = null;

    public bool $ipva_pago = false;

    public bool $licenciado = false;

    public ?string $local_patio = '';

    public string $status = 'em_preparacao';

    public bool $destaque = false;

    public string $novoOpcional = '';

    public string $novoVideoUrl = '';

    public const CUSTOS_CATEGORIAS_RAPIDAS = [
        'Funilaria e pintura',
        'Mecânica e revisão',
        'Higienização e estética',
        'Documentação e transferência',
        'Pátio, guincho e transporte',
        'Peças e acessórios',
        'Fotos e anúncio',
        'Outros',
    ];

    public string $custoDescricao = '';

    public $custoValor = null;

    public ?int $custoCategoriaId = null;

    public function mount(?Veiculo $veiculo = null): void
    {
        if ($veiculo && $veiculo->exists) {
            $this->veiculo = $veiculo;
            $this->fill($veiculo->only([
                'marca', 'modelo', 'descricao', 'versao', 'ano_fabricacao', 'ano_modelo', 'km', 'combustivel',
                'cambio', 'cor', 'portas', 'motor', 'placa', 'numero_chassi', 'renavam', 'numero_estoque',
                'tipo_propriedade', 'fornecedor_id', 'filial_id', 'consignado_nome', 'consignado_telefone',
                'consignado_comissao_tipo', 'consignado_comissao_valor',
                'preco_compra', 'preco_tabela_fipe', 'preco_anuncio', 'preco_venda', 'preco_minimo',
                'situacao_documental', 'chave_reserva', 'manual', 'estado_conservacao', 'gravame',
                'debitos', 'ipva_pago', 'licenciado', 'local_patio', 'status', 'destaque',
            ]));
            $this->sincronizarComissaoConsignado();
        } else {
            $this->filial_id = auth()->user()->filial_id;
        }
    }

    /** Deriva os dois campos de exibição (valor mínimo e %) a partir de consignado_comissao_tipo/valor - chamado ao carregar o veículo e sempre que preço de venda ou comissão mudam. */
    protected function sincronizarComissaoConsignado(): void
    {
        if (blank($this->consignado_comissao_tipo) || blank($this->consignado_comissao_valor)) {
            return;
        }

        $comissaoValor = $this->parseValorBr($this->consignado_comissao_valor) ?? 0;
        $precoVenda = $this->parseValorBr($this->preco_venda);

        if ($this->consignado_comissao_tipo === 'percentual') {
            $this->consignado_comissao_pct = $comissaoValor;
            $this->consignado_valor_minimo = $precoVenda
                ? round($precoVenda * (1 - $comissaoValor / 100), 2)
                : null;
        } else {
            $this->consignado_valor_minimo = $precoVenda
                ? round($precoVenda - $comissaoValor, 2)
                : null;
            $this->consignado_comissao_pct = $precoVenda
                ? round(($comissaoValor / $precoVenda) * 100, 2)
                : null;
        }
    }

    /** Valor mínimo que o dono do veículo quer receber - a comissão da loja (R$) é o que sobra do preço de venda depois de descontar esse valor. */
    public function updatedConsignadoValorMinimo($valor): void
    {
        $this->consignado_comissao_tipo = 'fixa';

        $valor = $this->parseValorBr($valor);
        $precoVenda = $this->parseValorBr($this->preco_venda);

        if ($valor !== null && $precoVenda) {
            $this->consignado_comissao_valor = round($precoVenda - $valor, 2);
            $this->consignado_comissao_pct = round(($this->consignado_comissao_valor / $precoVenda) * 100, 2);
        } else {
            $this->consignado_comissao_valor = null;
            $this->consignado_comissao_pct = null;
        }
    }

    public function updatedConsignadoComissaoPct($valor): void
    {
        $this->consignado_comissao_tipo = 'percentual';
        $valor = $this->parseValorBr($valor);
        $precoVenda = $this->parseValorBr($this->preco_venda);
        $this->consignado_comissao_valor = $valor;
        $this->consignado_valor_minimo = ($valor !== null && $precoVenda)
            ? round($precoVenda * (1 - $valor / 100), 2)
            : null;
    }

    public function updatedPrecoVenda(): void
    {
        $this->sincronizarComissaoConsignado();
    }

    /** Wrapper publico do parseValorBr (privado na trait) pra poder ser chamado da view, nos previews que fazem conta com os campos de valor ainda nao normalizados (antes do salvar). */
    public function valorBr($valor): ?float
    {
        return $this->parseValorBr($valor);
    }

    /**
     * Aviso de "isso parece um erro de digitacao" - compra muito menor que
     * venda (ex: compra = R$6 e venda = R$60.000) quase sempre e zero
     * faltando ou sobrando, nao um negocio real. Nao bloqueia o salvar, so
     * avisa - carro comprado muito barato (leilao, sucata) e um caso real
     * que pode legitimamente cair fora dessa faixa.
     */
    public function alertaDiscrepanciaPrecos(): ?string
    {
        $compra = $this->parseValorBr($this->preco_compra);
        $venda = $this->parseValorBr($this->preco_venda);

        if (! $compra || ! $venda) {
            return null;
        }

        if ($compra < $venda * 0.05 || $compra > $venda * 3) {
            return sprintf(
                'Valor de compra (R$ %s) parece muito diferente do valor de venda (R$ %s) — confira se não faltou ou sobrou um zero.',
                number_format($compra, 2, ',', '.'),
                number_format($venda, 2, ',', '.'),
            );
        }

        return null;
    }

    protected function rules(): array
    {
        return [
            'marca' => 'required|string|max:100',
            'modelo' => 'required|string|max:100',
            'descricao' => 'nullable|string|max:5000',
            'versao' => 'nullable|string|max:100',
            'ano_fabricacao' => 'nullable|integer|min:1950|max:'.(date('Y') + 1),
            'ano_modelo' => 'nullable|integer|min:1950|max:'.(date('Y') + 1),
            'km' => 'required|integer|min:0',
            'combustivel' => 'nullable|string|max:50',
            'cambio' => ['nullable', 'string', \Illuminate\Validation\Rule::in(\App\Models\Veiculo::CAMBIO_OPCOES)],
            'cor' => 'nullable|string|max:50',
            'portas' => 'nullable|integer|min:2|max:5',
            'motor' => 'nullable|string|max:50',
            'placa' => 'nullable|string|max:8',
            'numero_chassi' => 'nullable|string|max:30',
            'renavam' => 'nullable|string|max:20',
            'numero_estoque' => 'nullable|string|max:50',
            'tipo_propriedade' => 'required|in:proprio,consignado,terceiro',
            'fornecedor_id' => 'nullable|exists:fornecedores,id',
            'filial_id' => 'nullable|exists:filiais,id',
            'consignado_nome' => 'nullable|string|max:150',
            'consignado_telefone' => 'nullable|string|max:20',
            'consignado_comissao_tipo' => 'nullable|in:fixa,percentual',
            'consignado_comissao_valor' => 'nullable|numeric|min:0',
            'preco_compra' => 'nullable|numeric|min:0',
            'preco_tabela_fipe' => 'nullable|numeric|min:0',
            'preco_anuncio' => 'nullable|numeric|min:0',
            'preco_venda' => 'nullable|numeric|min:0',
            'preco_minimo' => 'nullable|numeric|min:0',
            'situacao_documental' => 'nullable|string|max:150',
            'estado_conservacao' => 'nullable|string|max:150',
            'debitos' => 'nullable|numeric|min:0',
            'local_patio' => 'nullable|string|max:100',
            'status' => 'required|in:em_preparacao,disponivel,reservado,vendido,entregue,devolvido,inativo',
        ];
    }

    #[On('descricao-sugerida')]
    public function usarDescricaoSugerida(string $descricao): void
    {
        $this->descricao = $descricao;
    }

    public function solicitarDescricaoIaNovoVeiculo(): void
    {
        $this->authorize('veiculos.criar');

        $gerador = new DescricaoGerador(AiProviderFactory::make());
        $this->descricaoSugeridaPendente = $gerador->gerarTexto([
            'marca' => $this->marca,
            'modelo' => $this->modelo,
            'versao' => $this->versao,
            'ano' => "{$this->ano_fabricacao}/{$this->ano_modelo}",
            'km' => $this->km,
            'cor' => $this->cor,
        ], limiteCaracteres: 1000);
    }

    public function usarDescricaoSugeridaPendente(): void
    {
        $this->descricao = $this->descricaoSugeridaPendente;
        $this->descricaoSugeridaPendente = null;
    }

    public function descartarDescricaoSugeridaPendente(): void
    {
        $this->descricaoSugeridaPendente = null;
    }

    public function buscarPorPlaca(): void
    {
        $this->consultaPlacaErro = null;
        $this->consultaPlacaAlerta = null;

        try {
            $dados = app(ConsultaPlacaService::class)->consultar($this->placaConsulta);
        } catch (ConsultaPlacaException $e) {
            $this->consultaPlacaErro = $e->getMessage();

            return;
        }

        foreach (['marca', 'modelo', 'versao', 'ano_fabricacao', 'ano_modelo', 'cor', 'combustivel', 'cambio', 'portas', 'numero_chassi', 'preco_tabela_fipe'] as $campo) {
            if (filled($dados[$campo] ?? null)) {
                $this->{$campo} = $dados[$campo];
            }
        }

        $this->placa = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $this->placaConsulta));

        if ($dados['restricao']) {
            $this->consultaPlacaAlerta = 'Atenção: consta restrição para esse veículo ("'.$dados['situacao'].'"). Confira antes de prosseguir.';
        }
    }

    public function adicionarOpcional(): void
    {
        if (! $this->veiculo) {
            return;
        }

        $this->validateOnly('novoOpcional', ['novoOpcional' => 'required|string|max:100']);

        $this->veiculo->opcionais()->create(['nome' => $this->novoOpcional]);
        $this->novoOpcional = '';
        $this->veiculo->refresh();
    }

    public function removerOpcional(int $id): void
    {
        VeiculoOpcional::where('id', $id)->delete();
        $this->veiculo?->refresh();
    }

    public function adicionarVideo(): void
    {
        if (! $this->veiculo) {
            return;
        }

        $this->validateOnly('novoVideoUrl', [
            'novoVideoUrl' => ['required', 'url', 'max:255', 'regex:/(youtube\.com|youtu\.be)/i'],
        ], [], ['novoVideoUrl' => 'link do vídeo']);

        $this->veiculo->videos()->create(['tipo' => 'youtube', 'url' => $this->novoVideoUrl]);
        $this->novoVideoUrl = '';
        $this->veiculo->refresh();
    }

    public function removerVideo(int $id): void
    {
        VeiculoVideo::where('id', $id)->delete();
        $this->veiculo?->refresh();
    }

    public function alternarOpcionalCatalogo(int $catalogoId): void
    {
        if (! $this->veiculo) {
            return;
        }

        $existente = $this->veiculo->opcionais()->where('opcional_catalogo_id', $catalogoId)->first();

        if ($existente) {
            $existente->delete();
        } else {
            $catalogo = \App\Models\OpcionalCatalogo::findOrFail($catalogoId);
            $this->veiculo->opcionais()->create([
                'opcional_catalogo_id' => $catalogo->id,
                'nome' => $catalogo->nome,
            ]);
        }

        $this->veiculo->refresh();
    }

    public function usarCategoriaCustoRapida(string $nome): void
    {
        $categoria = \App\Models\CategoriaFinanceira::firstOrCreate([
            'nome' => $nome,
            'tipo' => 'despesa',
        ]);

        $this->custoCategoriaId = $categoria->id;
        $this->custoDescricao = $nome;
    }

    public function adicionarCusto(): void
    {
        if (! $this->veiculo) {
            return;
        }

        $this->custoValor = $this->parseValorBr($this->custoValor);

        $this->validate([
            'custoDescricao' => 'required|string|max:150',
            'custoValor' => 'required|numeric|min:0.01',
        ], [], [
            'custoDescricao' => 'descrição',
            'custoValor' => 'valor',
        ]);

        $this->veiculo->custos()->create([
            'categoria_id' => $this->custoCategoriaId,
            'descricao' => $this->custoDescricao,
            'valor' => $this->custoValor,
            'data' => now(),
        ]);

        $this->reset(['custoDescricao', 'custoValor', 'custoCategoriaId']);
        $this->veiculo->refresh();
    }

    public function removerCusto(int $id): void
    {
        \App\Models\CustoVeiculo::where('id', $id)->delete();
        $this->veiculo?->refresh();
    }

    public function salvar()
    {
        $this->authorize($this->veiculo ? 'veiculos.editar' : 'veiculos.criar');

        $this->preco_compra = $this->parseValorBr($this->preco_compra);
        $this->preco_tabela_fipe = $this->parseValorBr($this->preco_tabela_fipe);
        $this->preco_anuncio = $this->parseValorBr($this->preco_anuncio);
        $this->preco_venda = $this->parseValorBr($this->preco_venda);
        $this->preco_minimo = $this->parseValorBr($this->preco_minimo);
        $this->debitos = $this->parseValorBr($this->debitos);
        $this->consignado_comissao_valor = $this->parseValorBr($this->consignado_comissao_valor);

        $dados = $this->validate();

        if ($this->veiculo) {
            $this->veiculo->update($dados);
            $veiculo = $this->veiculo;
        } else {
            $veiculo = Veiculo::create($dados);
            $this->veiculo = $veiculo;
        }

        session()->flash('sucesso', 'Veículo salvo com sucesso.');

        return redirect()->route('admin.veiculos.editar', $veiculo);
    }

    public function render()
    {
        return view('livewire.veiculos.form', [
            'fornecedores' => Fornecedor::where('ativo', true)->orderBy('nome')->get(),
            'filiais' => Filial::where('ativa', true)->orderBy('nome')->get(),
            'opcionaisCatalogo' => \App\Models\OpcionalCatalogo::orderBy('ordem')->get(),
            'categoriasCusto' => \App\Models\CategoriaFinanceira::where('tipo', 'despesa')->orderBy('nome')->get(),
            'iaDisponivel' => AiProviderFactory::make()->disponivel(),
        ])->layout('layouts.admin', ['title' => $this->veiculo ? 'Editar veículo' : 'Novo veículo']);
    }
}

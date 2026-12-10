<div class="max-w-5xl pb-20">
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('admin.veiculos.index') }}" class="text-text-secondary hover:text-text-primary">
            <x-heroicon-o-arrow-left class="w-5 h-5" />
        </a>
        <h1 class="text-xl font-semibold text-text-primary">
            {{ $veiculo ? "{$veiculo->marca} {$veiculo->modelo}" : 'Novo veículo' }}
        </h1>
        @if ($veiculo)
            <x-admin.status-badge :variant="$veiculo->statusVariant()" :label="$veiculo->statusLabel()" />
        @endif
    </div>

    @if (! $veiculo)
        <div class="bg-bg border border-border rounded-card p-5 mb-6">
            <h2 class="text-sm font-semibold text-text-primary mb-1">Buscar por placa</h2>
            <p class="text-xs text-text-secondary mb-4">Preenche automaticamente marca, modelo, ano, cor e valor da Tabela FIPE a partir da placa.</p>
            <div class="flex flex-col sm:flex-row gap-3 sm:items-end">
                <div class="flex-1 max-w-xs">
                    <label class="block text-xs font-medium text-text-secondary mb-1">Placa</label>
                    <input type="text" wire:model="placaConsulta" maxlength="8" placeholder="AAA0A00"
                           class="w-full rounded-control border-border bg-white text-ink text-sm uppercase focus:border-primary focus:ring-primary">
                </div>
                <button type="button" wire:click="buscarPorPlaca" wire:loading.attr="disabled" wire:target="buscarPorPlaca"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-control bg-primary text-white text-sm font-medium hover:bg-primary-light disabled:opacity-60">
                    <x-heroicon-o-magnifying-glass class="w-4 h-4" />
                    <span wire:loading.remove wire:target="buscarPorPlaca">Buscar</span>
                    <span wire:loading wire:target="buscarPorPlaca">Buscando...</span>
                </button>
            </div>
            @if ($consultaPlacaErro)
                <p class="text-xs text-error mt-3">{{ $consultaPlacaErro }}</p>
            @endif
            @if ($consultaPlacaAlerta)
                <p class="text-xs text-warning mt-3 font-medium">{{ $consultaPlacaAlerta }}</p>
            @endif
            @if ($preco_tabela_fipe && ! $consultaPlacaErro)
                <div class="mt-3 flex items-center gap-2 text-sm">
                    <x-heroicon-o-check-circle class="w-4 h-4 text-success shrink-0" />
                    <span class="text-text-secondary">Valor na Tabela FIPE:</span>
                    <span class="font-semibold text-text-primary tabular-nums">R$ {{ number_format($preco_tabela_fipe, 2, ',', '.') }}</span>
                    <span class="text-text-secondary">— use pra comparar com o preço de compra e de venda logo abaixo.</span>
                </div>
            @endif
        </div>
    @endif

    <form wire:submit="salvar" class="space-y-6">
        <div class="bg-bg border border-border rounded-card p-5">
            <h2 class="text-sm font-semibold text-text-primary mb-4">Dados do veículo</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Marca *</label>
                    <input type="text" wire:model="marca" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                    @error('marca') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Modelo *</label>
                    <input type="text" wire:model="modelo" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                    @error('modelo') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Versão</label>
                    <input type="text" wire:model="versao" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Ano fabricação</label>
                    <input type="number" wire:model="ano_fabricacao" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Ano modelo</label>
                    <input type="number" wire:model="ano_modelo" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">KM *</label>
                    <input type="number" wire:model="km" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Combustível</label>
                    <input type="text" wire:model="combustivel" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Câmbio</label>
                    <select wire:model="cambio" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                        <option value="">—</option>
                        @foreach (\App\Models\Veiculo::CAMBIO_OPCOES as $opcao)
                            <option value="{{ $opcao }}">{{ $opcao }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Cor</label>
                    <input type="text" wire:model="cor" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Portas</label>
                    <input type="number" wire:model="portas" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Motor</label>
                    <input type="text" wire:model="motor" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Status *</label>
                    <select wire:model="status" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                        @foreach (\App\Models\Veiculo::STATUS_LABELS as $valor => $label)
                            <option value="{{ $valor }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mt-4">
                <label class="block text-xs font-medium text-text-secondary mb-1">Descrição</label>
                <textarea wire:model="descricao" rows="5" placeholder="Texto livre exibido na página do veículo no site (opcionais, histórico, revisões feitas, diferenciais...)"
                          class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary"></textarea>
                @error('descricao') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
            </div>
            @if ($veiculo)
                @livewire('ia.sugestao-descricao', ['veiculo' => $veiculo], key('sugestao-descricao-'.$veiculo->id))
            @else
                <div class="mt-3">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xs font-semibold text-text-secondary uppercase tracking-wide">Sugestão de descrição (IA)</h3>
                        @unless ($descricaoSugeridaPendente)
                            <button wire:click="solicitarDescricaoIaNovoVeiculo" wire:loading.attr="disabled" type="button" class="text-xs text-primary hover:underline disabled:opacity-60">
                                <span wire:loading.remove wire:target="solicitarDescricaoIaNovoVeiculo">Pedir sugestão</span>
                                <span wire:loading wire:target="solicitarDescricaoIaNovoVeiculo">Escrevendo...</span>
                            </button>
                        @endunless
                    </div>

                    @unless ($iaDisponivel)
                        <p class="text-xs text-text-secondary">Assistente de IA não configurado (defina AI_PROVIDER/AI_API_KEY no .env).</p>
                    @endunless

                    @if ($descricaoSugeridaPendente)
                        <div class="bg-primary-soft border border-primary/20 rounded-control p-3">
                            <p class="text-sm text-ink whitespace-pre-line">{{ $descricaoSugeridaPendente }}</p>
                            <div class="flex items-center gap-3 mt-3">
                                <button wire:click="usarDescricaoSugeridaPendente" type="button" class="text-xs font-medium text-success hover:underline">Usar essa descrição</button>
                                <button wire:click="descartarDescricaoSugeridaPendente" type="button" class="text-xs text-muted hover:underline">Descartar</button>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
            <label class="inline-flex items-center gap-2 mt-4 text-sm text-text-secondary">
                <input type="checkbox" wire:model="destaque" class="rounded-control border-border text-primary focus:ring-primary">
                Destacar na home do site
            </label>
        </div>

        <div class="bg-bg border border-border rounded-card p-5">
            <h2 class="text-sm font-semibold text-text-primary mb-4">Identificação e origem</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Placa</label>
                    <input type="text" wire:model="placa" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Chassi</label>
                    <input type="text" wire:model="numero_chassi" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Renavam</label>
                    <input type="text" wire:model="renavam" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Nº de estoque</label>
                    <input type="text" wire:model="numero_estoque" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Local no pátio</label>
                    <input type="text" wire:model="local_patio" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                </div>
                @if ($filiais->count() > 1)
                    <div>
                        <label class="block text-xs font-medium text-text-secondary mb-1">Filial</label>
                        <select wire:model="filial_id" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                            <option value="">—</option>
                            @foreach ($filiais as $filial)
                                <option value="{{ $filial->id }}">{{ $filial->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Propriedade</label>
                    <select wire:model.live="tipo_propriedade" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                        <option value="proprio">Próprio</option>
                        <option value="consignado">Consignado</option>
                        <option value="terceiro">Terceiro</option>
                    </select>
                </div>
                @if ($tipo_propriedade === 'terceiro')
                    <div>
                        <label class="block text-xs font-medium text-text-secondary mb-1">Fornecedor</label>
                        <select wire:model="fornecedor_id" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                            <option value="">—</option>
                            @foreach ($fornecedores as $fornecedor)
                                <option value="{{ $fornecedor->id }}">{{ $fornecedor->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if ($tipo_propriedade === 'consignado')
                    <div>
                        <label class="block text-xs font-medium text-text-secondary mb-1">Consignante</label>
                        <input type="text" wire:model="consignado_nome" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-text-secondary mb-1">Telefone do consignante</label>
                        <input type="text" wire:model="consignado_telefone" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-text-secondary mb-1">Valor mínimo do proprietário (R$)</label>
                        <input type="text" inputmode="decimal" wire:model.live="consignado_valor_minimo" placeholder="Ex: 18.000"
                               class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary tabular-nums">
                        <p class="text-xs text-text-secondary mt-1">Quanto o dono do veículo quer receber no mínimo.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-text-secondary mb-1">Comissão da loja (%)</label>
                        <input type="number" step="0.01" min="0" max="100" wire:model.live="consignado_comissao_pct" placeholder="Ex: 10"
                               class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary tabular-nums">
                    </div>
                    <p class="sm:col-span-2 lg:col-span-3 text-xs text-text-secondary -mt-2">
                        Preencha um dos dois — normalmente só o valor mínimo; a comissão é calculada sozinha a partir do Valor de venda (na aba "Preços" abaixo).
                    </p>
                    @if ($this->valorBr($preco_venda) && $this->valorBr($consignado_comissao_valor))
                        @php
                            $precoVendaPreview = $this->valorBr($preco_venda);
                            $comissaoPreview = $consignado_comissao_tipo === 'percentual'
                                ? round($precoVendaPreview * ($this->valorBr($consignado_comissao_valor) / 100), 2)
                                : $this->valorBr($consignado_comissao_valor);
                            $repassePreview = round($precoVendaPreview - $comissaoPreview, 2);
                        @endphp
                        <div class="sm:col-span-2 lg:col-span-3 flex items-center gap-2 text-sm text-text-secondary">
                            <x-heroicon-o-banknotes class="w-4 h-4 shrink-0 text-primary" />
                            <span>Proprietário recebe: <strong class="text-text-primary tabular-nums">R$ {{ number_format($repassePreview, 2, ',', '.') }}</strong></span>
                            <span>— Comissão da loja: <strong class="text-text-primary tabular-nums">R$ {{ number_format($comissaoPreview, 2, ',', '.') }}</strong> ({{ number_format($consignado_comissao_pct, 2, ',', '.') }}%)</span>
                        </div>
                    @endif
                @endif
            </div>
        </div>

        <div class="bg-bg border border-border rounded-card p-5">
            <h2 class="text-sm font-semibold text-text-primary mb-4">Preços</h2>
            @if ($tipo_propriedade === 'consignado')
                <p class="text-xs text-text-secondary mb-4 flex items-center gap-1.5">
                    <x-heroicon-o-information-circle class="w-3.5 h-3.5 shrink-0" />
                    Veículo consignado não tem "Valor de compra" — o custo da revenda aqui é a comissão combinada com o consignante (seção "Identificação e origem" acima).
                </p>
            @endif
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @unless ($tipo_propriedade === 'consignado')
                    <div>
                        <label class="block text-xs font-medium text-text-secondary mb-1">Valor de compra</label>
                        <input type="text" inputmode="decimal" placeholder="Ex: 60.000" wire:model.live.debounce.400ms="preco_compra" class="w-full rounded-control border-border bg-white text-ink text-sm tabular-nums focus:border-primary focus:ring-primary">
                    </div>
                @endunless
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Tabela FIPE</label>
                    <input type="text" inputmode="decimal" wire:model.live.debounce.400ms="preco_tabela_fipe" class="w-full rounded-control border-border bg-white text-ink text-sm tabular-nums focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Valor de anúncio</label>
                    <input type="text" inputmode="decimal" wire:model="preco_anuncio" class="w-full rounded-control border-border bg-white text-ink text-sm tabular-nums focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Valor de venda</label>
                    <input type="text" inputmode="decimal" placeholder="Ex: 65.800" wire:model.live.debounce.400ms="preco_venda" class="w-full rounded-control border-border bg-white text-ink text-sm tabular-nums focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Valor mínimo</label>
                    <input type="text" inputmode="decimal" wire:model="preco_minimo" class="w-full rounded-control border-border bg-white text-ink text-sm tabular-nums focus:border-primary focus:ring-primary">
                </div>
                @if ($veiculo && $veiculo->margem() !== null)
                    <div>
                        <label class="block text-xs font-medium text-text-secondary mb-1">Margem estimada</label>
                        <div class="px-3 py-2 rounded-control bg-surface text-sm tabular-nums font-medium
                            {{ $veiculo->margem() >= 0 ? 'text-success' : 'text-error' }}">
                            R$ {{ number_format($veiculo->margem(), 2, ',', '.') }}
                        </div>
                    </div>
                @endif
            </div>

            @if ($this->alertaDiscrepanciaPrecos())
                <div class="mt-4 flex items-start gap-2 px-4 py-3 rounded-control bg-warning/10 text-warning text-sm border border-warning/20">
                    <x-heroicon-o-exclamation-triangle class="w-5 h-5 shrink-0 mt-0.5" />
                    <span>{{ $this->alertaDiscrepanciaPrecos() }}</span>
                </div>
            @endif

            @php
                $precoTabelaFipeNum = $this->valorBr($preco_tabela_fipe);
                $precoCompraNum = $this->valorBr($preco_compra);
                $precoVendaNumFipe = $this->valorBr($preco_venda);
            @endphp
            @if ($precoTabelaFipeNum && ($precoCompraNum || $precoVendaNumFipe))
                <div class="mt-4 p-4 rounded-control bg-surface border border-border">
                    <p class="text-xs font-medium text-text-secondary uppercase tracking-wide mb-3">Comparação com a Tabela FIPE</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <div class="text-xs text-text-secondary mb-0.5">Tabela FIPE</div>
                            <div class="text-sm font-semibold text-text-primary tabular-nums">R$ {{ number_format($precoTabelaFipeNum, 2, ',', '.') }}</div>
                        </div>
                        @if ($precoCompraNum)
                            @php $diffCompra = (($precoCompraNum - $precoTabelaFipeNum) / $precoTabelaFipeNum) * 100; @endphp
                            <div>
                                <div class="text-xs text-text-secondary mb-0.5">Compra vs. FIPE</div>
                                <div class="text-sm font-semibold tabular-nums {{ $diffCompra <= 0 ? 'text-success' : 'text-warning' }}">
                                    {{ $diffCompra >= 0 ? '+' : '' }}{{ number_format($diffCompra, 1, ',', '.') }}%
                                </div>
                            </div>
                        @endif
                        @if ($precoVendaNumFipe)
                            @php $diffVenda = (($precoVendaNumFipe - $precoTabelaFipeNum) / $precoTabelaFipeNum) * 100; @endphp
                            <div>
                                <div class="text-xs text-text-secondary mb-0.5">Venda vs. FIPE</div>
                                <div class="text-sm font-semibold tabular-nums {{ $diffVenda >= 0 ? 'text-success' : 'text-error' }}">
                                    {{ $diffVenda >= 0 ? '+' : '' }}{{ number_format($diffVenda, 1, ',', '.') }}%
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            @if ($veiculo)
                @livewire('ia.sugestao-preco', ['veiculo' => $veiculo], key('sugestao-preco-'.$veiculo->id))
            @endif
        </div>

        <div class="bg-bg border border-border rounded-card p-5">
            <h2 class="text-sm font-semibold text-text-primary mb-4">Documentação e condição</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-4">
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Situação documental</label>
                    <input type="text" wire:model="situacao_documental" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Estado de conservação</label>
                    <input type="text" wire:model="estado_conservacao" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-medium text-text-secondary mb-1">Débitos (R$)</label>
                    <input type="text" inputmode="decimal" wire:model="debitos" class="w-full rounded-control border-border bg-white text-ink text-sm tabular-nums focus:border-primary focus:ring-primary">
                </div>
            </div>
            <div class="flex flex-wrap gap-4">
                <label class="inline-flex items-center gap-2 text-sm text-text-secondary">
                    <input type="checkbox" wire:model="chave_reserva" class="rounded-control border-border text-primary focus:ring-primary"> Chave reserva
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-text-secondary">
                    <input type="checkbox" wire:model="manual" class="rounded-control border-border text-primary focus:ring-primary"> Manual
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-text-secondary">
                    <input type="checkbox" wire:model="gravame" class="rounded-control border-border text-primary focus:ring-primary"> Gravame
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-text-secondary">
                    <input type="checkbox" wire:model="ipva_pago" class="rounded-control border-border text-primary focus:ring-primary"> IPVA pago
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-text-secondary">
                    <input type="checkbox" wire:model="licenciado" class="rounded-control border-border text-primary focus:ring-primary"> Licenciado
                </label>
            </div>
        </div>

        {{-- botao invisivel: mantem o Enter-pra-submeter funcionando nos campos do form.
             O botao de fato visivel fica fixo no rodape da tela, fora do form (ver abaixo),
             pra nao sumir de vista conforme o usuario preenche fotos/video/opcionais/custos. --}}
        <button type="submit" class="hidden" aria-hidden="true" tabindex="-1"></button>
    </form>

    {{-- position:fixed (nao sticky) de proposito: o card fica ANTES de Fotos/Video/
         Opcionais/Custos/Publicar no HTML, entao "sticky" so gruda enquanto ainda
         resta espaco dentro do proprio pai - assim que esse conteudo extra aparece
         (depois do primeiro salvar), sticky solta o botao de vez. Fixed nao tem
         esse problema: fica sempre visivel, independente de quanto conteudo tem
         abaixo. z-20 (mesmo nivel do topo/modais) garante que nada mais cobre a
         barra. O "left" acompanha a largura do menu lateral (variavel "colapsada"
         herdada do layout admin via Alpine) pra nao sobrepor o menu. --}}
    <div x-bind:style="'left: ' + (colapsada ? '72px' : '256px')"
         class="fixed bottom-0 right-0 z-20 px-6 py-3 bg-bg/95 backdrop-blur border-t border-border flex items-center gap-3">
        <button type="button" wire:click="salvar" class="inline-flex items-center gap-2 px-4 py-2 rounded-control bg-primary text-white text-sm font-medium hover:bg-primary-light">
            <x-heroicon-o-check class="w-4 h-4" />
            Salvar
        </button>
        <span wire:loading wire:target="salvar" class="text-sm text-text-secondary">Salvando...</span>
    </div>

    @if ($veiculo)
        <div id="fotos" class="bg-bg border border-border rounded-card p-5 mt-6 scroll-mt-6">
            <h2 class="text-sm font-semibold text-text-primary mb-4">Fotos</h2>
            @livewire('veiculos.foto-manager', ['veiculo' => $veiculo], key('fotos-'.$veiculo->id))
        </div>

        <div class="bg-bg border border-border rounded-card p-5 mt-6">
            <h2 class="text-sm font-semibold text-text-primary mb-1">Vídeo</h2>
            <p class="text-xs text-text-secondary mb-4">Link do YouTube — aparece na página do veículo no site.</p>

            <form wire:submit="adicionarVideo" class="flex gap-2 mb-4">
                <input type="url" wire:model="novoVideoUrl" placeholder="https://www.youtube.com/watch?v=..."
                       class="flex-1 rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                <button type="submit" class="px-4 py-2 rounded-control bg-surface border border-border text-sm font-medium text-text-primary hover:bg-primary-soft hover:text-ink">
                    Adicionar
                </button>
            </form>
            @error('novoVideoUrl') <p class="text-xs text-error -mt-2 mb-4">{{ $message }}</p> @enderror

            @if ($veiculo->videos->isNotEmpty())
                <div class="space-y-2">
                    @foreach ($veiculo->videos as $video)
                        <div class="flex items-center justify-between gap-3 px-3 py-2 rounded-control bg-surface border border-border text-sm">
                            <a href="{{ $video->url }}" target="_blank" rel="noopener" class="text-primary hover:underline truncate">{{ $video->url }}</a>
                            <button wire:click="removerVideo({{ $video->id }})" type="button" class="text-text-secondary hover:text-error shrink-0">
                                <x-heroicon-o-x-mark class="w-4 h-4" />
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-bg border border-border rounded-card p-5 mt-6">
            <h2 class="text-sm font-semibold text-text-primary mb-1">Opcionais</h2>
            <p class="text-xs text-text-secondary mb-4">Marque os itens que o veículo possui — aparecem na página do veículo no site.</p>

            @php $catalogoIds = $veiculo->opcionais->pluck('opcional_catalogo_id')->filter()->all(); @endphp
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2 mb-6">
                @foreach ($opcionaisCatalogo as $item)
                    <label class="inline-flex items-center gap-2 text-sm text-text-secondary">
                        <input type="checkbox" wire:click="alternarOpcionalCatalogo({{ $item->id }})"
                               @checked(in_array($item->id, $catalogoIds))
                               class="rounded-control border-border text-primary focus:ring-primary">
                        {{ $item->nome }}
                    </label>
                @endforeach
            </div>

            <h3 class="text-xs font-semibold text-text-secondary uppercase tracking-wide mb-2">Outros (personalizado)</h3>
            <form wire:submit="adicionarOpcional" class="flex gap-2 mb-4">
                <input type="text" wire:model="novoOpcional" placeholder="Ex: Blindagem"
                       class="flex-1 rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                <button type="submit" class="px-4 py-2 rounded-control bg-surface border border-border text-sm font-medium text-text-primary hover:bg-primary-soft hover:text-ink">
                    Adicionar
                </button>
            </form>
            <div class="flex flex-wrap gap-2">
                @foreach ($veiculo->opcionais->whereNull('opcional_catalogo_id') as $opcional)
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-control bg-surface border border-border text-sm text-text-primary">
                        {{ $opcional->nome }}
                        <button wire:click="removerOpcional({{ $opcional->id }})" type="button" class="text-text-secondary hover:text-error">
                            <x-heroicon-o-x-mark class="w-3 h-3" />
                        </button>
                    </span>
                @endforeach
            </div>
        </div>

        <div id="custos" class="bg-bg border border-border rounded-card p-5 mt-6 scroll-mt-6">
            <h2 class="text-sm font-semibold text-text-primary mb-1">Custos do veículo</h2>
            <p class="text-xs text-text-secondary mb-4">Clique numa categoria pra preencher rápido, ajuste o valor e adicione.</p>

            <div class="flex flex-wrap gap-2 mb-4">
                @foreach (\App\Livewire\Veiculos\Form::CUSTOS_CATEGORIAS_RAPIDAS as $categoriaRapida)
                    <button type="button" wire:click="usarCategoriaCustoRapida('{{ $categoriaRapida }}')"
                            class="px-3 py-1.5 rounded-control border border-border text-xs font-medium text-text-secondary hover:border-primary hover:text-primary hover:bg-primary-soft transition-colors">
                        {{ $categoriaRapida }}
                    </button>
                @endforeach
            </div>

            <form wire:submit="adicionarCusto" class="grid grid-cols-1 sm:grid-cols-4 gap-2 mb-6">
                <input type="text" wire:model="custoDescricao" placeholder="Descrição do custo"
                       class="sm:col-span-2 rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                <select wire:model="custoCategoriaId" class="rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                    <option value="">Sem categoria</option>
                    @foreach ($categoriasCusto as $categoria)
                        <option value="{{ $categoria->id }}">{{ $categoria->nome }}</option>
                    @endforeach
                </select>
                <div class="flex gap-2">
                    <input type="text" inputmode="decimal" wire:model="custoValor" placeholder="Valor (R$)"
                           class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary tabular-nums">
                    <button type="submit" class="shrink-0 px-4 py-2 rounded-control bg-surface border border-border text-sm font-medium text-text-primary hover:bg-primary-soft hover:text-ink">
                        Adicionar
                    </button>
                </div>
                @error('custoDescricao') <p class="sm:col-span-4 text-xs text-red-500">{{ $message }}</p> @enderror
                @error('custoValor') <p class="sm:col-span-4 text-xs text-red-500">{{ $message }}</p> @enderror
            </form>

            @if ($veiculo->custos->isNotEmpty())
                <div class="space-y-2">
                    @foreach ($veiculo->custos as $custo)
                        <div class="flex items-center justify-between gap-3 px-3 py-2 rounded-control bg-surface border border-border text-sm">
                            <div class="min-w-0">
                                <span class="text-text-primary font-medium">{{ $custo->descricao }}</span>
                                @if ($custo->categoria)
                                    <span class="text-text-secondary">— {{ $custo->categoria->nome }}</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-3 shrink-0">
                                <span class="font-semibold text-text-primary tabular-nums">R$ {{ number_format($custo->valor, 2, ',', '.') }}</span>
                                <button wire:click="removerCusto({{ $custo->id }})" type="button" class="text-text-secondary hover:text-error">
                                    <x-heroicon-o-x-mark class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="mt-3 text-sm text-text-secondary">
                    Total de custos: <strong class="text-text-primary tabular-nums">R$ {{ number_format($veiculo->custos->sum('valor'), 2, ',', '.') }}</strong>
                    @if ($veiculo->margem() !== null)
                        — Margem estimada: <strong class="text-text-primary tabular-nums">R$ {{ number_format($veiculo->margem(), 2, ',', '.') }}</strong>
                    @endif
                </p>
            @endif
        </div>

        @can('anuncios.criar')
            <div class="bg-bg border border-border rounded-card p-5 mt-6">
                <h2 class="text-sm font-semibold text-text-primary mb-1">Publicar anúncio</h2>
                <p class="text-xs text-text-secondary mb-4">Deixe fotos, opcionais e custos prontos antes de publicar — o anúncio sai com os dados que estiverem salvos até aqui.</p>
                @livewire('veiculos.publicacao-matrix', ['veiculo' => $veiculo], key('publicacao-'.$veiculo->id))
            </div>
        @endcan
    @endif
</div>

<div>
    <x-financeiro.tabs ativo="receber" />

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-xl font-semibold text-text-primary">Contas a Receber</h1>
            <p class="text-sm text-text-secondary mt-1">Total pendente: <span class="tabular-nums font-medium text-success">R$ {{ number_format($totalPendente, 2, ',', '.') }}</span></p>
        </div>
        @can('financeiro.criar')
            <button wire:click="novo" type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-control bg-primary text-white text-sm font-medium hover:bg-primary-light">
                <x-heroicon-o-plus class="w-4 h-4" /> Nova conta
            </button>
        @endcan
    </div>

    @if (session('sucesso'))
        <div class="mb-4 flex items-center gap-2.5 px-4 py-3 rounded-card bg-success/10 text-success text-sm border border-success/20">
            <x-heroicon-o-check-circle class="w-5 h-5 shrink-0" />
            {{ session('sucesso') }}
        </div>
    @endif

    <x-admin.data-table>
        <x-slot:head>
            <th class="px-4 py-3 text-left text-xs font-semibold text-text-secondary uppercase tracking-wide">Descrição</th>
            <th class="px-4 py-3 text-left text-xs font-semibold text-text-secondary uppercase tracking-wide">Cliente</th>
            <x-admin.th-sort coluna="valor" :ordenar-por="$ordenarPor" :ordenar-direcao="$ordenarDirecao">Valor</x-admin.th-sort>
            <x-admin.th-sort coluna="vencimento" :ordenar-por="$ordenarPor" :ordenar-direcao="$ordenarDirecao">Vencimento</x-admin.th-sort>
            <th class="px-4 py-3 text-left text-xs font-semibold text-text-secondary uppercase tracking-wide">Status</th>
            <th class="px-4 py-3"></th>
        </x-slot:head>
        @forelse ($contas as $conta)
            <tr wire:key="cr-{{ $conta->id }}" class="hover:bg-surface">
                <td class="px-4 py-3 font-medium text-text-primary">{{ $conta->descricao }}</td>
                <td class="px-4 py-3 text-text-secondary">{{ $conta->cliente?->nome ?? '—' }}</td>
                <td class="px-4 py-3 tabular-nums text-text-primary">R$ {{ number_format($conta->valor, 2, ',', '.') }}</td>
                <td class="px-4 py-3 text-text-secondary">{{ $conta->vencimento->format('d/m/Y') }}</td>
                <td class="px-4 py-3">
                    <x-admin.status-badge :variant="$conta->status === 'recebido' ? 'success' : 'warning'" :label="ucfirst($conta->status)" />
                </td>
                <td class="px-4 py-3 text-right">
                    @can('financeiro.aprovar')
                        @if ($conta->status === 'pendente')
                            <div x-data="{ data: '{{ now()->format('Y-m-d') }}' }" class="flex items-center justify-end gap-1.5">
                                <input type="date" x-model="data" class="rounded-control border-border bg-white text-ink text-xs py-1 px-1.5 focus:border-primary focus:ring-primary">
                                <button type="button" @click="$wire.marcarRecebido({{ $conta->id }}, data)" class="text-xs text-primary hover:underline whitespace-nowrap">Marcar recebido</button>
                            </div>
                        @else
                            <span class="text-xs text-text-secondary">{{ $conta->pagamento?->format('d/m/Y') }}</span>
                        @endif
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-12 text-center text-text-secondary text-sm">Nenhuma conta a receber.</td></tr>
        @endforelse
    </x-admin.data-table>
    <div class="mt-4">{{ $contas->links() }}</div>

    @if ($mostrarForm)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center p-4 z-20">
            <div class="bg-bg rounded-card border border-border w-full max-w-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold text-text-primary">Nova conta a receber</h2>
                    <button type="button" wire:click="$set('mostrarForm', false)" class="text-text-secondary hover:text-text-primary" aria-label="Fechar">
                        <x-heroicon-o-x-mark class="w-5 h-5" />
                    </button>
                </div>
                <form wire:submit="salvar" class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-text-secondary mb-1">Descrição *</label>
                        <input type="text" wire:model="descricao" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                        @error('descricao') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-text-secondary mb-1">Valor *</label>
                            <input type="text" inputmode="decimal" placeholder="Ex: 1.265" wire:model="valor" class="w-full rounded-control border-border bg-white text-ink text-sm tabular-nums focus:border-primary focus:ring-primary">
                            @error('valor') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-text-secondary mb-1">Vencimento *</label>
                            <input type="date" wire:model="vencimento" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-text-secondary mb-1">Cliente</label>
                        <select wire:model="cliente_id" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                            <option value="">—</option>
                            @foreach ($clientes as $cliente)
                                <option value="{{ $cliente->id }}">{{ $cliente->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-text-secondary mb-1">Categoria</label>
                        <select wire:model="categoria_id" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                            <option value="">—</option>
                            @foreach ($categorias as $categoria)
                                <option value="{{ $categoria->id }}">{{ $categoria->nomeCompleto() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-text-secondary mb-1">Recorrência</label>
                        <select wire:model="recorrencia" class="w-full rounded-control border-border bg-white text-ink text-sm focus:border-primary focus:ring-primary">
                            <option value="nenhuma">Nenhuma</option>
                            <option value="semanal">Semanal</option>
                            <option value="mensal">Mensal</option>
                            <option value="anual">Anual</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-3 pt-2">
                        <button type="submit" class="px-4 py-2 rounded-control bg-primary text-white text-sm font-medium hover:bg-primary-light">Salvar</button>
                        <button type="button" wire:click="$set('mostrarForm', false)" class="px-4 py-2 rounded-control border border-border text-sm text-text-secondary hover:bg-surface">Cancelar</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

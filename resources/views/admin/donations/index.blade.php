@extends('layouts.admin')

@section('title', 'Contas Bancárias & PIX')
@section('page_title', 'Contas Bancárias & PIX')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <p class="text-xs text-ink-600">Contas bancárias e chaves PIX exibidas na faixa de contribuição da Home.</p>
        <x-ui.button :href="route('admin.donations.create')">
            <x-ui.icon name="plus" class="h-4 w-4" />
            <span>Nova Conta / PIX</span>
        </x-ui.button>
    </div>

    <x-ui.table :headers="['Instituição', 'Tipo', 'Dados / Chave PIX', 'Status', 'Ações']">
        @forelse ($accounts as $account)
            <tr class="hover:bg-slate-50/70 transition-colors">
                <td class="px-4 py-3 font-medium text-ink-900">{{ $account->institution_name }}</td>
                <td class="px-4 py-3"><x-ui.badge color="blue">{{ $account->type->label() }}</x-ui.badge></td>
                <td class="px-4 py-3 font-mono text-xs text-ink-600">
                    @if ($account->type->value === 'pix')
                        {{ $account->pix_key }} ({{ $account->pix_key_type }})
                    @else
                        AG {{ $account->agency }} {{ $account->operation ? 'OP '.$account->operation : '' }} C/C {{ $account->account_number }}
                    @endif
                </td>
                <td class="px-4 py-3"><x-ui.badge :color="$account->is_active ? 'emerald' : 'slate'">{{ $account->is_active ? 'Ativa' : 'Inativa' }}</x-ui.badge></td>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-1.5">
                        <x-ui.button variant="secondary" size="xs" :href="route('admin.donations.edit', $account)">
                            <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                            <span>Editar</span>
                        </x-ui.button>
                        <form method="POST" action="{{ route('admin.donations.destroy', $account) }}" onsubmit="return confirm('Remover conta?');">
                            @csrf @method('DELETE')
                            <x-ui.button type="submit" variant="ghost" size="xs" class="text-rose-600 hover:bg-rose-50 hover:text-rose-700" title="Excluir">
                                <x-ui.icon name="trash" class="h-3.5 w-3.5" />
                            </x-ui.button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-ui.empty-state
                        icon="landmark"
                        title="Nenhuma conta ou PIX cadastrado"
                        description="Cadastre as contas oficiais da igreja para exibir na faixa de contribuição."
                        action-label="Nova Conta / PIX"
                        :action-href="route('admin.donations.create')"
                    />
                </td>
            </tr>
        @endforelse
    </x-ui.table>
    {{ $accounts->links() }}
</div>
@endsection

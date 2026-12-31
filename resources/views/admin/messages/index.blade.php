@extends('layouts.admin')

@section('title', 'Mensagens de Contato')
@section('page_title', 'Mensagens de Contato')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-ink-600">Mensagens recebidas pelo formulário público Fale Conosco.</p>
        <form method="GET" action="{{ route('admin.messages.index') }}">
            <select name="status" onchange="this.form.submit()" class="form-select-clean h-9 rounded-md border border-slate-300 bg-white px-3 text-sm text-ink-900">
                <option value="">Todos os status</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <x-ui.table :headers="['Remetente', 'Assunto', 'Status', 'Recebida em', 'Ações']">
        @forelse ($messages as $msg)
            <tr class="hover:bg-slate-50/70 transition-colors">
                <td class="px-4 py-3">
                    <p class="font-medium text-ink-900">{{ $msg->name }}</p>
                    <p class="text-xs text-ink-400">{{ $msg->email }}</p>
                </td>
                <td class="px-4 py-3 text-sm text-ink-600">{{ $msg->subject }}</td>
                <td class="px-4 py-3">
                    <x-ui.badge :color="$msg->status->value === 'unread' ? 'amber' : ($msg->status->value === 'read' ? 'emerald' : 'slate')">
                        {{ $msg->status->label() }}
                    </x-ui.badge>
                </td>
                <td class="px-4 py-3 text-xs text-ink-400">{{ $msg->created_at->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-3">
                    <x-ui.button variant="secondary" size="xs" :href="route('admin.messages.show', $msg)">
                        <x-ui.icon name="eye" class="h-3.5 w-3.5" />
                        <span>Abrir</span>
                    </x-ui.button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-ui.empty-state icon="mail" title="Nenhuma mensagem recebida" description="As mensagens enviadas pelo formulário de contato aparecerão aqui." />
                </td>
            </tr>
        @endforelse
    </x-ui.table>
    {{ $messages->links() }}
</div>
@endsection

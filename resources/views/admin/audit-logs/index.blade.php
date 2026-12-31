@extends('layouts.admin')

@section('title', 'Log de Auditoria')
@section('page_title', 'Log de Auditoria')

@section('content')
<div class="space-y-4">
    <p class="text-xs text-ink-600">Registro cronológico das ações críticas realizadas no painel administrativo.</p>

    <x-ui.table :headers="['Data / Hora', 'Usuário', 'Ação', 'Descrição', 'IP']">
        @forelse ($logs as $log)
            <tr class="hover:bg-slate-50/70 transition-colors">
                <td class="px-4 py-3 text-xs text-ink-400 whitespace-nowrap">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                <td class="px-4 py-3 text-xs font-medium text-ink-900">{{ $log->user?->name ?? 'Sistema' }}</td>
                <td class="px-4 py-3 font-mono text-xs text-brand-900">{{ $log->action }}</td>
                <td class="px-4 py-3 text-xs text-ink-600">{{ $log->description }}</td>
                <td class="px-4 py-3 font-mono text-xs text-ink-400">{{ $log->ip_address ?? '—' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-ui.empty-state icon="shield" title="Nenhum registro de auditoria" description="As ações administrativas realizadas no painel serão registradas aqui." />
                </td>
            </tr>
        @endforelse
    </x-ui.table>
    {{ $logs->links() }}
</div>
@endsection

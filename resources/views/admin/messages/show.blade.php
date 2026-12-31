@extends('layouts.admin')

@section('title', 'Mensagem de '.$message->name)
@section('page_title', 'Detalhes da Mensagem')

@section('content')
<div class="max-w-3xl space-y-5">
    <a href="{{ route('admin.messages.index') }}" class="text-xs font-semibold text-brand-primary hover:underline">&larr; Voltar para Mensagens</a>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">{{ $message->subject }}</h2>
                <p class="text-xs text-slate-500 mt-1">
                    De <strong>{{ $message->name }}</strong> ({{ $message->email }})
                    @if ($message->phone) &bull; {{ $message->phone }} @endif
                </p>
            </div>
            <x-ui.badge color="blue">{{ $message->status->label() }}</x-ui.badge>
        </div>

        <div class="whitespace-pre-line text-sm text-slate-700 leading-relaxed">{{ $message->message }}</div>

        <div class="pt-4 border-t border-slate-100 flex flex-wrap gap-2">
            @can('update', $message)
                <form method="POST" action="{{ route('admin.messages.archive', $message) }}">
                    @csrf
                    <x-ui.button type="submit" variant="secondary" size="sm">Arquivar</x-ui.button>
                </form>
            @endcan
            @can('delete', $message)
                <form method="POST" action="{{ route('admin.messages.destroy', $message) }}" onsubmit="return confirm('Excluir mensagem permanentemente?');">
                    @csrf @method('DELETE')
                    <x-ui.button type="submit" variant="danger" size="sm">Excluir</x-ui.button>
                </form>
            @endcan
        </div>
    </div>
</div>
@endsection

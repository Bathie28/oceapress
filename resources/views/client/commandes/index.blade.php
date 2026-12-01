@extends('layouts.connecte')

@section('title', 'Mes commandes — OceaPress')
@section('navigation')
    <a href="{{ route('client.commandes.index') }}" class="text-blue-700 hover:underline">Mes commandes</a>
    <a href="{{ route('client.notifications.index') }}" class="text-blue-700 hover:underline">Mes notifications</a>
@endsection

@section('content')
    <div class="mx-auto max-w-6xl space-y-6 py-5">
        <h1 class="text-3xl font-bold">Mes commandes</h1>
        <div class="overflow-hidden rounded-xl bg-white px-4 py-1 shadow sm:p-0">
            {{-- Sur téléphone, chaque ligne devient une carte : référence et statut, puis date et montant. --}}
            <table class="w-full text-left">
                <thead class="hidden bg-slate-50 text-sm text-slate-600 sm:table-header-group">
                    <tr><th class="p-4">Référence</th><th class="p-4">Statut</th><th class="p-4">Date</th><th class="p-4">Montant</th></tr>
                </thead>
                <tbody class="block divide-y divide-slate-100 sm:table-row-group">
                    @forelse ($commandes as $commande)
                        <tr class="grid grid-cols-[1fr_auto] items-center gap-x-3 gap-y-1 py-3 sm:table-row sm:py-0">
                            <td class="sm:p-4"><a class="font-medium text-blue-700 hover:underline" href="{{ route('client.commandes.show', $commande->idCommande) }}">{{ $commande->referenceCommande }}</a></td>
                            <td class="justify-self-end sm:p-4"><x-status-badge :status="$commande->statut" :label="str_replace('_', ' ', $commande->statut)" /></td>
                            <td class="text-xs text-slate-500 sm:p-4 sm:text-base sm:text-slate-700">{{ $commande->dateCreation }}</td>
                            <td class="justify-self-end text-sm font-semibold sm:p-4 sm:text-base sm:font-normal">{{ number_format((float) $commande->montantTotal, 0, '.', ' ') }}</td>
                        </tr>
                    @empty
                        <tr class="block sm:table-row"><td colspan="4" class="block p-8 text-center text-slate-500 sm:table-cell">Aucune commande.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

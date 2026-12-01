@extends('layouts.connecte')

@section('title', 'Commandes — OceaPress')
@section('navigation')
    <a href="{{ route('employe.commandes.index') }}" class="text-blue-700 hover:underline">Commandes</a>
    <a href="{{ route('employe.commandes.create') }}" class="text-blue-700 hover:underline">Nouvelle commande</a>
@endsection

@section('content')
    <div class="mx-auto max-w-5xl min-w-0 space-y-6 px-4 py-8">
        <header class="mb-8 flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="text-3xl font-bold">Commandes</h1>
            <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:gap-4">
                <a href="{{ route('employe.commandes.create') }}" class="rounded-lg bg-blue-700 px-4 py-2 font-semibold !text-white">Nouvelle commande</a>
                <a href="{{ route('employe.accueil') }}" class="text-blue-700 hover:underline">Retour à l’espace employé</a>
            </div>
        </header>

        <form method="GET" action="{{ route('employe.commandes.index') }}" class="mb-6 grid gap-4 rounded-xl bg-white border border-gray-200 p-6 shadow sm:grid-cols-2">
            <div class="mb-4">
                <x-form-label for="statut">Statut</x-form-label>
                <select id="statut" name="statut" class="block w-full rounded-xl border border-gray-300 px-3 py-2 focus:border-blue-600 focus:outline-none">
                    <option value="">Tous</option>
                    @foreach ($statuts as $statut)
                        <option value="{{ $statut }}" @selected(request('statut') === $statut)>{{ str_replace('_', ' ', $statut) }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold bg-blue-700 text-white w-auto self-end justify-self-start mb-4 h-[42px]">Filtrer</button>
        </form>

        <div class="mb-6 min-w-0 overflow-hidden rounded-xl border border-gray-200 bg-white px-4 py-2 shadow sm:p-6">
            <div class="sm:overflow-x-auto">
                {{-- Sur téléphone, chaque ligne devient une carte : référence et statut, client et montant, puis date. --}}
                <table class="w-full text-left sm:min-w-[700px]">
                    <thead class="hidden bg-slate-50 text-sm text-slate-600 sm:table-header-group"><tr><th class="px-4 py-3">Référence</th><th class="px-4 py-3">Client</th><th class="px-4 py-3">Statut</th><th class="px-4 py-3">Date</th><th class="px-4 py-3">Montant</th></tr></thead>
                    <tbody class="block divide-y divide-slate-100 sm:table-row-group">
                        @forelse ($commandes as $commande)
                            <tr class="grid grid-cols-[1fr_auto] items-center gap-x-3 gap-y-1 py-3 sm:table-row sm:py-0">
                                <td class="order-1 sm:order-none sm:px-4 sm:py-3"><a class="font-medium text-blue-700 hover:underline" href="{{ route('employe.commandes.show', $commande->idCommande) }}">{{ $commande->referenceCommande }}</a></td>
                                <td class="order-3 text-sm text-slate-700 sm:order-none sm:px-4 sm:py-3 sm:text-base">{{ $commande->client?->utilisateur?->prenom }} {{ $commande->client?->utilisateur?->nom }}</td>
                                <td class="order-2 justify-self-end sm:order-none sm:px-4 sm:py-3"><x-status-badge :status="$commande->statut" :label="str_replace('_', ' ', $commande->statut)" /></td>
                                <td class="order-5 col-span-2 text-xs text-slate-500 sm:order-none sm:px-4 sm:py-3 sm:text-base sm:text-slate-700">{{ $commande->dateCreation }}</td>
                                <td class="order-4 justify-self-end text-sm font-semibold sm:order-none sm:px-4 sm:py-3 sm:text-base sm:font-normal">{{ number_format((float) $commande->montantTotal, 0, '.', ' ') }}</td>
                            </tr>
                        @empty
                            <tr class="block sm:table-row"><td colspan="5" class="block p-8 text-center text-slate-500 sm:table-cell">Aucune commande.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        </div>
@endsection

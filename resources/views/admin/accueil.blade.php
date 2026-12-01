@extends('layouts.connecte')

@section('title', 'Espace administrateur — OceaPress')
@section('pageTitle', 'Espace administrateur')

@php
    $employesActifs = (int) $pressings->sum('employesActifs');
    $employesInactifs = (int) $pressings->sum('employesInactifs');
@endphp

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <p class="text-op-muted">Bonjour {{ $utilisateur->prenom }}. Gérez les pressings et leurs équipes.</p>

    <section aria-label="Synthèse des pressings">
        <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <li><x-stat-card name="pressings-geres" title="Pressings gérés" :value="$pressings->count()" icon="building" tint="blue" subtitle="Sous votre responsabilité" /></li>
            <li><x-stat-card name="employes-actifs" title="Employés actifs" :value="$employesActifs" icon="users" tint="green" subtitle="Peuvent se connecter" /></li>
            <li><x-stat-card name="employes-inactifs" title="Employés inactifs" :value="$employesInactifs" icon="user-off" tint="orange" subtitle="Comptes désactivés" /></li>
        </ul>
    </section>

    <x-section-card title="Pressings" id="pressings-titre">
        <x-slot:action><a href="{{ route('admin.pressings.index') }}" class="op-button-primary !px-4 !py-2 !text-sm">Gérer les pressings et tarifs</a></x-slot:action>
        <div class="sm:overflow-x-auto">
            {{-- Sur téléphone, chaque pressing devient une carte : nom et lien, puis effectifs. --}}
            <table class="w-full text-left">
                <thead class="hidden sm:table-header-group">
                    <tr><th class="border-b border-op-line p-3 text-sm font-semibold text-op-muted">Pressing</th><th class="border-b border-op-line p-3 text-sm font-semibold text-op-muted">Employés actifs</th><th class="border-b border-op-line p-3 text-sm font-semibold text-op-muted">Employés inactifs</th><th class="border-b border-op-line p-3 text-sm font-semibold text-op-muted">Accès</th></tr>
                </thead>
                <tbody class="block sm:table-row-group">
                    @forelse ($pressings as $pressing)
                        <tr class="grid grid-cols-[1fr_auto] gap-x-3 gap-y-1 border-b border-op-line py-3 sm:table-row sm:border-0 sm:py-0">
                            <td class="font-semibold sm:border-b sm:border-op-line sm:p-3">{{ $pressing->nom }}</td>
                            <td class="order-last text-sm text-op-muted sm:order-none sm:border-b sm:border-op-line sm:p-3 sm:text-base sm:text-op-ink"><span class="sm:hidden">Employés actifs : </span>{{ $pressing->employesActifs }}</td>
                            <td class="order-last justify-self-end text-sm text-op-muted sm:order-none sm:justify-self-auto sm:border-b sm:border-op-line sm:p-3 sm:text-base sm:text-op-ink"><span class="sm:hidden">Inactifs : </span>{{ $pressing->employesInactifs }}</td>
                            <td class="justify-self-end sm:justify-self-auto sm:border-b sm:border-op-line sm:p-3"><a href="{{ route('admin.pressings.tarifs', $pressing->idPressing) }}" class="font-semibold text-op-accent hover:underline">Voir les tarifs</a></td>
                        </tr>
                    @empty
                        <tr class="block sm:table-row"><td colspan="4" class="block p-6 text-center text-op-muted sm:table-cell">Aucun pressing à afficher.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-section-card>
</div>
@endsection

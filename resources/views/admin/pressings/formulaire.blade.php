@extends('layouts.connecte')

@section('title', ($pressing ? 'Modifier' : 'Ajouter').' un pressing — OceaPress')

@section('content')
@php($saisiePressing = array_key_exists('adresse', old()))
@php($saisieEmploye = array_key_exists('fonction', old()))
<div class="px-4 py-8 mx-auto max-w-3xl space-y-6">
    <p><a href="{{ route('admin.pressings.index') }}">Pressings</a></p>
    <h1 class="text-3xl font-bold">{{ $pressing ? 'Modifier un pressing' : 'Ajouter un pressing' }}</h1>

    @if ($errors->any())
        <x-alert type="error"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></x-alert>
    @endif
    @if (session('statut'))
        <x-alert type="success">{{ session('statut') }}</x-alert>
    @endif
    @if ($pressing && session('motDePasseProvisoire'))
        <x-alert type="warning">
            Mot de passe provisoire de l’employé :
            <strong id="mot-de-passe-provisoire" class="cursor-pointer select-all" role="button" tabindex="0" aria-label="Copier le mot de passe provisoire">{{ session('motDePasseProvisoire') }}</strong>
            <button id="copier-mot-de-passe" type="button" class="ml-2 rounded border border-amber-800 px-3 py-1 font-semibold hover:bg-amber-100" aria-live="polite">Copier</button>
        </x-alert>
        <script>
            (() => {
                const password = document.getElementById('mot-de-passe-provisoire');
                const button = document.getElementById('copier-mot-de-passe');
                if (!password || !button) return;
                const copyPassword = async () => {
                    try {
                        if (navigator.clipboard?.writeText) {
                            await navigator.clipboard.writeText(password.textContent.trim());
                        } else {
                            const selection = window.getSelection();
                            const range = document.createRange();
                            range.selectNodeContents(password);
                            selection.removeAllRanges();
                            selection.addRange(range);
                            document.execCommand('copy');
                            selection.removeAllRanges();
                        }
                        button.textContent = 'Copié !';
                        window.setTimeout(() => { button.textContent = 'Copier'; }, 2000);
                    } catch (_) {
                        button.textContent = 'Copier';
                    }
                };
                button.addEventListener('click', copyPassword);
                password.addEventListener('click', copyPassword);
                password.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        copyPassword();
                    }
                });
            })();
        </script>
    @endif

    <section class="op-card space-y-4 p-6">
        <form method="POST" action="{{ $pressing ? route('admin.pressings.update', $pressing->idPressing) : route('admin.pressings.store') }}">
            @csrf
            @if ($pressing)
                @method('PUT')
            @endif

            <div class="mb-4">
                <x-form-label for="nom">Nom</x-form-label>
                <x-form-input id="nom" name="nom" value="{{ $saisiePressing ? old('nom') : $pressing?->nom }}" maxlength="150" required />
            </div>
            <div class="mb-4">
                <x-form-label for="adresse">Adresse</x-form-label>
                <x-form-input id="adresse" name="adresse" value="{{ $saisiePressing ? old('adresse') : $pressing?->adresse }}" maxlength="255" required />
            </div>
            <div class="mb-4">
                <x-form-label for="telephone">Téléphone</x-form-label>
                <x-form-input id="telephone" name="telephone" type="tel" value="{{ $saisiePressing ? old('telephone') : $pressing?->telephone }}" maxlength="30" />
            </div>
            <div class="mb-4">
                <x-form-label for="email">E-mail</x-form-label>
                <x-form-input id="email" name="email" type="email" value="{{ $saisiePressing ? old('email') : $pressing?->email }}" maxlength="190" />
            </div>
            <div class="mb-4">
                <x-form-label for="pesee">Pesée</x-form-label>
                <input id="pesee" name="pesee" type="checkbox" value="1" @checked($saisiePressing ? old('pesee') : ($pressing?->pesee ?? false))>
            </div>

            <x-primary-button class="mt-2">{{ $pressing ? 'Enregistrer les modifications' : 'Créer le pressing' }}</x-primary-button>
        </form>
    </section>

    @if ($pressing)
    <section class="op-card space-y-4 p-6">
        <div class="flex items-center justify-between gap-4">
            <h2>Employés</h2>
        </div>
        <div class="lg:overflow-x-auto">
            {{-- Sur téléphone et tablette, chaque employé devient une carte : identité et statut, e-mail, fonction et action. --}}
            <table class="w-full text-left lg:divide-y lg:[&_td]:px-3 lg:[&_td]:py-2.5 [&_th]:px-3 [&_th]:py-2">
                <thead class="hidden lg:table-header-group"><tr><th>Nom</th><th>Prénom</th><th>E-mail</th><th>Fonction</th><th>Statut</th><th>Action</th></tr></thead>
                <tbody class="block divide-y divide-op-line lg:table-row-group">
                @forelse ($pressing->employes as $employe)
                    <tr class="grid grid-cols-[1fr_auto] items-center gap-x-3 gap-y-0.5 py-3 lg:table-row lg:py-0">
                        <td class="font-semibold lg:font-normal"><span class="lg:hidden">{{ $employe->utilisateur?->prenom }} </span>{{ $employe->utilisateur?->nom }}</td>
                        <td class="hidden lg:table-cell">{{ $employe->utilisateur?->prenom }}</td>
                        <td class="order-3 col-span-2 break-all text-sm text-op-muted lg:order-none lg:col-span-1 lg:break-normal lg:text-base lg:text-op-ink">{{ $employe->utilisateur?->email }}</td>
                        <td class="order-4 text-sm text-op-muted lg:order-none lg:text-base lg:text-op-ink">{{ $employe->fonction }}</td>
                        <td class="order-2 justify-self-end lg:order-none lg:justify-self-auto">{{ $employe->actif ? 'Actif' : 'Inactif' }}</td>
                        <td class="order-5 justify-self-end lg:order-none lg:justify-self-auto">
                            @if ($employe->actif)
                                <form method="POST" action="{{ route('admin.pressings.employes.desactiver', [$pressing->idPressing, $employe->idEmploye]) }}">
                                    @csrf
                                    <button type="submit" class="op-button-primary !px-4 !py-2 !text-sm">Désactiver</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.pressings.employes.reactiver', [$pressing->idPressing, $employe->idEmploye]) }}">
                                    @csrf
                                    <button type="submit" class="op-button-primary !px-4 !py-2 !text-sm">Réactiver</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr class="block lg:table-row"><td colspan="6" class="block py-3 lg:table-cell">Aucun employé enregistré.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <details class="rounded-xl border border-gray-200 p-4">
            <summary class="cursor-pointer font-semibold">Ajouter un employé</summary>
            <form method="POST" action="{{ route('admin.pressings.employes.store', $pressing->idPressing) }}" class="mt-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><x-form-label for="employe-nom">Nom</x-form-label><x-form-input id="employe-nom" name="nom" value="{{ $saisieEmploye ? old('nom') : '' }}" maxlength="100" required /></div>
                    <div><x-form-label for="employe-prenom">Prénom</x-form-label><x-form-input id="employe-prenom" name="prenom" value="{{ $saisieEmploye ? old('prenom') : '' }}" maxlength="100" required /></div>
                    <div><x-form-label for="employe-email">E-mail</x-form-label><x-form-input id="employe-email" name="email" type="email" value="{{ $saisieEmploye ? old('email') : '' }}" maxlength="190" required /></div>
                    <div><x-form-label for="employe-telephone">Téléphone</x-form-label><x-form-input id="employe-telephone" name="telephone" value="{{ $saisieEmploye ? old('telephone') : '' }}" maxlength="30" /></div>
                    <div class="sm:col-span-2"><x-form-label for="employe-fonction">Fonction</x-form-label><x-form-input id="employe-fonction" name="fonction" value="{{ old('fonction') }}" maxlength="100" required /></div>
                </div>
                <x-primary-button class="mt-4">Créer l’employé</x-primary-button>
            </form>
        </details>
    </section>
    @endif
</div>
@endsection

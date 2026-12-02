{{--
  Onglets de filtrage statut pour modules stock.
  Variables:
    - $ongletCourant (string)
    - $routeName (string) route index
    - $counts (array: en_cours, termine, refuse)
--}}
@php
    $ongletCourant = $ongletCourant ?? request('onglet', 'en_cours');
    $counts = $counts ?? ['en_cours' => 0, 'termine' => 0, 'refuse' => 0];
    $labelEnCours = $labelEnCours ?? 'En cours';
    $labelTermine = $labelTermine ?? 'Terminé';
    $labelRefuse = $labelRefuse ?? 'Refusé';
@endphp
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $ongletCourant === 'en_cours' ? 'active' : '' }}"
           href="{{ route($routeName, ['onglet' => 'en_cours']) }}">
            {{ $labelEnCours }} <span class="badge bg-warning text-dark">{{ $counts['en_cours'] ?? 0 }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $ongletCourant === 'termine' ? 'active' : '' }}"
           href="{{ route($routeName, ['onglet' => 'termine']) }}">
            {{ $labelTermine }} <span class="badge bg-success">{{ $counts['termine'] ?? 0 }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $ongletCourant === 'refuse' ? 'active' : '' }}"
           href="{{ route($routeName, ['onglet' => 'refuse']) }}">
            {{ $labelRefuse }} <span class="badge bg-danger">{{ $counts['refuse'] ?? 0 }}</span>
        </a>
    </li>
    @if(!empty($showFactures))
    <li class="nav-item">
        <a class="nav-link {{ $ongletCourant === 'factures' ? 'active' : '' }}"
           href="{{ route($routeName, ['onglet' => 'factures']) }}">
            Factures <span class="badge bg-primary">{{ $counts['factures'] ?? 0 }}</span>
        </a>
    </li>
    @endif
</ul>

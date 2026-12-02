{{-- Liste des approvisionnements caisse --}}
@extends('layouts.app')

@section('title', 'Approvisionnements caisse')
@section('page-title', 'Approvisionnements caisse')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('caisse.brouillard') }}">Caisse</a></li>
<li class="breadcrumb-item active">Approvisionnements caisse</li>
@endsection

@section('content')
<div class="app-fade-in">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    @endif

    <div class="app-card">
        <div class="app-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h2 class="app-card-title mb-0">
                <i class="fas fa-wallet me-2"></i>Liste des approvisionnements caisse
                @if($bus)
                    <span class="text-muted fs-6 fw-normal">— {{ $bus->nom }}</span>
                @endif
            </h2>
            <div class="app-card-actions d-flex flex-wrap gap-2">
                <a href="{{ route('caisse.brouillard') }}" class="app-btn app-btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Brouillard
                </a>
                <a href="{{ route('caisse.approvisionnement.export.pdf') }}" class="app-btn app-btn-outline-primary" target="_blank" rel="noopener">
                    <i class="fas fa-print me-1"></i> Afficher / Imprimer
                </a>
                @if(auth()->user()->hasPermission('caisse.approvisionnement') || auth()->user()->hasPermission('caisse.approvisionnerCaisse'))
                <a href="{{ route('caisse.approvisionnement.create') }}" class="app-btn app-btn-primary">
                    <i class="fas fa-plus-circle me-1"></i> Nouvel approvisionnement caisse
                </a>
                @endif
            </div>
        </div>

        <div class="app-card-body">
            <div class="app-table-responsive">
                <table id="TableApprovisionnementsCaisse" class="app-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th class="text-end">Montant</th>
                            <th>Objet / Motif</th>
                            <th>Mode</th>
                            <th>Détails paiement</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($approvisionnements as $appro)
                            <tr>
                                <td class="text-nowrap">{{ $appro->date_appro?->format('d/m/Y') ?? '—' }}</td>
                                <td class="text-end text-nowrap fw-semibold">{{ number_format((float) $appro->montant, 2, ',', ' ') }}</td>
                                <td>{{ $appro->motif ?: '—' }}</td>
                                <td>
                                    @if($appro->mode_paiement === 'cheque')
                                        <span class="app-badge app-badge-info">Chèque</span>
                                    @else
                                        <span class="app-badge app-badge-success">Espèce</span>
                                    @endif
                                </td>
                                <td>{{ $appro->detailsPaiement() }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Aucun approvisionnement caisse pour cette BU.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($approvisionnements->isNotEmpty())
                        <tfoot>
                            <tr>
                                <th>Total</th>
                                <th class="text-end">{{ number_format((float) $approvisionnements->sum('montant'), 2, ',', ' ') }}</th>
                                <th colspan="3"></th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof $ === 'undefined' || !$.fn.DataTable) return;
    if ($.fn.DataTable.isDataTable('#TableApprovisionnementsCaisse')) return;
    if (document.querySelector('#TableApprovisionnementsCaisse tbody td[colspan]')) return;
    $('#TableApprovisionnementsCaisse').DataTable({
        order: [[0, 'desc']],
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/fr-FR.json'
        },
        pageLength: 25,
    });
});
</script>
@endpush

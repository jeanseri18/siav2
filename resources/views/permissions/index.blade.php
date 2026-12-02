@extends('layouts.app')

@section('title', 'Permissions')
@section('page-title', 'Permissions')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Rôles</a></li>
<li class="breadcrumb-item active">Permissions</li>
@endsection

@section('content')
<div class="app-fade-in">
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title"><i class="fas fa-key me-2"></i>Catalogue des permissions</h2>
            <div class="app-card-actions">
                <button type="button" class="app-btn app-btn-primary app-btn-icon" onclick="document.getElementById('newPermForm').classList.toggle('d-none')">
                    <i class="fas fa-plus"></i> Nouvelle permission
                </button>
            </div>
        </div>

        <div class="app-card-body">
            @if(session('success'))
            <div class="app-alert app-alert-success">
                <div class="app-alert-icon"><i class="fas fa-check-circle"></i></div>
                <div class="app-alert-content"><div class="app-alert-text">{{ session('success') }}</div></div>
                <button type="button" class="app-alert-close" onclick="this.parentElement.style.display='none';"><i class="fas fa-times"></i></button>
            </div>
            @endif
            @if($errors->any())
            <div class="app-alert app-alert-danger">
                <div class="app-alert-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="app-alert-content"><div class="app-alert-text">{{ $errors->first() }}</div></div>
            </div>
            @endif

            <form action="{{ route('permissions.store') }}" method="POST" id="newPermForm" class="app-card {{ $errors->any() ? '' : 'd-none' }}" style="padding:1rem;margin-bottom:1rem;">
                @csrf
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <label class="form-label">Nom technique <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="ex : projets.export.pdf" required>
                        <small class="text-muted">Réservé aux administrateurs techniques</small>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="form-label">Libellé affiché (français)</label>
                        <input type="text" name="label" class="form-control" value="{{ old('label') }}" placeholder="ex : Projets › Exporter › PDF">
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="form-label">Module</label>
                        <input type="text" name="groupe" class="form-control" value="{{ old('groupe') }}" placeholder="auto">
                    </div>
                    <div class="col-md-2 mb-2 app-d-flex app-align-items-end">
                        <button type="submit" class="app-btn app-btn-primary app-btn-icon w-100"><i class="fas fa-save"></i> Ajouter</button>
                    </div>
                </div>
            </form>

            <input type="text" id="permSearch" class="form-control mb-3" style="max-width:320px;" placeholder="Rechercher (ex : supprimer, caisse)…">

            @foreach($permissions as $groupe => $perms)
            <div class="app-card perm-group" data-group="{{ $groupe }}" style="margin-bottom:1rem;">
                <div class="app-card-header" style="padding:.75rem 1rem;">
                    <h3 class="app-card-title" style="font-size:1rem;"><i class="fas fa-folder me-2 text-primary"></i>{{ $groupe }} <span class="text-muted">({{ count($perms) }})</span></h3>
                </div>
                <div class="app-card-body app-table-responsive">
                    <table class="app-table">
                        <thead><tr><th>Permission</th><th style="width:80px;">Action</th></tr></thead>
                        <tbody>
                            @foreach($perms as $perm)
                            <tr class="perm-item" data-name="{{ strtolower($perm->libelle.' '.$groupe) }}">
                                <td><strong>{{ $perm->libelle }}</strong></td>
                                <td>
                                    <form action="{{ route('permissions.destroy', $perm->id) }}" method="POST" onsubmit="return confirm('Supprimer cette permission ? Elle sera retirée de tous les rôles.');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="app-btn app-btn-danger app-btn-sm" title="Supprimer"><i class="fas fa-trash-alt"></i></button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

<script>
document.getElementById('permSearch').addEventListener('input', function () {
    const q = this.value.toLowerCase().trim();
    document.querySelectorAll('.perm-item').forEach(function (item) {
        item.classList.toggle('d-none', q !== '' && !item.dataset.name.includes(q));
    });
    document.querySelectorAll('.perm-group').forEach(function (group) {
        const visible = group.querySelectorAll('.perm-item:not(.d-none)').length;
        group.classList.toggle('d-none', visible === 0);
    });
});
</script>
@endsection

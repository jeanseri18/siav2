@extends('layouts.app')

@section('title', 'Modifier l\'Employé')
@section('page-title', 'Modifier l\'Employé')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Accueil</a></li>
<li class="breadcrumb-item"><a href="{{ route('employes.index') }}">Employés</a></li>
<li class="breadcrumb-item"><a href="{{ route('employes.show', $employe) }}">{{ $employe->prenom }} {{ $employe->nom }}</a></li>
<li class="breadcrumb-item active">Modifier</li>
@endsection

@section('content')

<div class="app-fade-in">
    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">
                <i class="fas fa-user-edit me-2"></i>Modifier l'Employé
            </h2>
            <div class="app-card-actions">
                <a href="{{ route('employes.show', $employe) }}" class="app-btn app-btn-secondary app-btn-icon">
                    <i class="fas fa-arrow-left"></i>
                    Retour aux détails
                </a>
            </div>
        </div>
        
        <div class="app-card-body">
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('employes.update', $employe) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                
                <!-- Informations personnelles -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h5 class="border-bottom pb-2 mb-3">
                            <i class="fas fa-user me-2"></i>Informations Personnelles
                        </h5>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="prenom" class="form-label">Prénom <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('prenom') is-invalid @enderror" 
                               id="prenom" name="prenom" value="{{ old('prenom', $employe->prenom) }}" required>
                        @error('prenom')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="nom" class="form-label">Nom <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('nom') is-invalid @enderror" 
                               id="nom" name="nom" value="{{ old('nom', $employe->nom) }}" required>
                        @error('nom')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" 
                               id="email" name="email" value="{{ old('email', $employe->email) }}" required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="telephone" class="form-label">Téléphone</label>
                        <input type="tel" class="form-control @error('telephone') is-invalid @enderror" 
                               id="telephone" name="telephone" value="{{ old('telephone', $employe->telephone) }}">
                        @error('telephone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="date_naissance" class="form-label">Date de Naissance</label>
                        <input type="date" class="form-control @error('date_naissance') is-invalid @enderror" 
                               id="date_naissance" name="date_naissance" 
                               value="{{ old('date_naissance', $employe->date_naissance?->format('Y-m-d')) }}">
                        @error('date_naissance')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="sexe" class="form-label">Sexe</label>
                        <select class="form-select @error('sexe') is-invalid @enderror" id="sexe" name="sexe">
                            <option value="">Sélectionner...</option>
                            <option value="M" {{ old('sexe', $employe->sexe) === 'M' ? 'selected' : '' }}>Masculin</option>
                            <option value="F" {{ old('sexe', $employe->sexe) === 'F' ? 'selected' : '' }}>Féminin</option>
                        </select>
                        @error('sexe')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="lieu_naissance" class="form-label">Lieu de Naissance</label>
                        <input type="text" class="form-control @error('lieu_naissance') is-invalid @enderror" 
                               id="lieu_naissance" name="lieu_naissance" value="{{ old('lieu_naissance', $employe->lieu_naissance) }}">
                        @error('lieu_naissance')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="nationalite" class="form-label">Nationalité</label>
                        <input type="text" class="form-control @error('nationalite') is-invalid @enderror" 
                               id="nationalite" name="nationalite" value="{{ old('nationalite', $employe->nationalite) }}">
                        @error('nationalite')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="situation_matrimoniale" class="form-label">Situation Matrimoniale</label>
                        <select class="form-select @error('situation_matrimoniale') is-invalid @enderror" 
                                id="situation_matrimoniale" name="situation_matrimoniale">
                            <option value="">Sélectionner...</option>
                            <option value="célibataire" {{ old('situation_matrimoniale', $employe->situation_matrimoniale) === 'célibataire' ? 'selected' : '' }}>Célibataire</option>
                            <option value="marié(e)" {{ old('situation_matrimoniale', $employe->situation_matrimoniale) === 'marié(e)' ? 'selected' : '' }}>Marié(e)</option>
                            <option value="divorcé(e)" {{ old('situation_matrimoniale', $employe->situation_matrimoniale) === 'divorcé(e)' ? 'selected' : '' }}>Divorcé(e)</option>
                            <option value="veuf/veuve" {{ old('situation_matrimoniale', $employe->situation_matrimoniale) === 'veuf/veuve' ? 'selected' : '' }}>Veuf/Veuve</option>
                        </select>
                        @error('situation_matrimoniale')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="col-md-12 mb-3">
                        <label for="adresse" class="form-label">Adresse</label>
                        <textarea class="form-control @error('adresse') is-invalid @enderror" 
                                  id="adresse" name="adresse" rows="3">{{ old('adresse', $employe->adresse) }}</textarea>
                        @error('adresse')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="col-md-12 mb-3">
                        <x-photo-dropzone
                            name="photo"
                            id="photo"
                            label="Photo de Profil"
                            :current-url="$employe->photo_url"
                            :circle="true"
                            help="Formats acceptés: JPG, PNG, GIF. Taille max: 2MB. Laissez vide pour conserver la photo actuelle."
                        />
                    </div>
                </div>
                
                <!-- Informations professionnelles -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h5 class="border-bottom pb-2 mb-3">
                            <i class="fas fa-briefcase me-2"></i>Informations Professionnelles
                        </h5>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="role" class="form-label">Rôle/Fonction <span class="text-danger">*</span></label>
                        <select class="form-select @error('role') is-invalid @enderror" id="role" name="role" required>
                            <option value="">Sélectionner un rôle...</option>
                            @foreach($roles as $value => $label)
                                <option value="{{ $value }}" {{ old('role', $employe->role) === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                            @if($employe->role === 'admin')
                                <option value="admin" {{ old('role', $employe->role) === 'admin' ? 'selected' : '' }}>Administrateur</option>
                            @endif
                            @php $roleKeys = array_keys($roles); @endphp
                            @if($employe->role && $employe->role !== 'admin' && ! in_array($employe->role, $roleKeys, true))
                                <option value="{{ $employe->role }}" selected>{{ $employe->role }} (actuel)</option>
                            @endif
                        </select>
                        @error('role')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="poste" class="form-label">Poste/Titre</label>
                        <input type="text" class="form-control @error('poste') is-invalid @enderror" 
                               id="poste" name="poste" value="{{ old('poste', $employe->poste) }}">
                        @error('poste')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="responsable_hierarchique_id" class="form-label">Responsable hiérarchique</label>
                        <select class="form-select @error('responsable_hierarchique_id') is-invalid @enderror" id="responsable_hierarchique_id" name="responsable_hierarchique_id">
                            <option value="">Sélectionner</option>
                            @foreach($responsables as $responsable)
                                <option value="{{ $responsable->id }}" {{ (string) old('responsable_hierarchique_id', $employe->responsable_hierarchique_id) === (string) $responsable->id ? 'selected' : '' }}>
                                    {{ trim(($responsable->prenom ?? '').' '.($responsable->nom ?? '')) }}@if($responsable->poste) — {{ $responsable->poste }}@endif
                                </option>
                            @endforeach
                        </select>
                        @error('responsable_hierarchique_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="date_embauche" class="form-label">Date d'Embauche</label>
                        <input type="date" class="form-control @error('date_embauche') is-invalid @enderror" 
                               id="date_embauche" name="date_embauche" 
                               value="{{ old('date_embauche', $employe->date_embauche?->format('Y-m-d')) }}">
                        @error('date_embauche')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    {{-- Champs masqués selon demande --}}
                    {{-- <div class="col-md-6 mb-3">
                        <label for="salaire" class="form-label">Salaire (FCFA)</label>
                        <input type="number" class="form-control @error('salaire') is-invalid @enderror" 
                               id="salaire" name="salaire" value="{{ old('salaire', $employe->salaire) }}" min="0" step="1000">
                        @error('salaire')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="numero_cnss" class="form-label">Numéro CNSS</label>
                        <input type="text" class="form-control @error('numero_cnss') is-invalid @enderror" 
                               id="numero_cnss" name="numero_cnss" value="{{ old('numero_cnss', $employe->numero_cnss) }}">
                        @error('numero_cnss')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div> --}}
                    
                    <div class="col-md-6 mb-3">
                        <label for="status" class="form-label">Statut <span class="text-danger">*</span></label>
                        <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                            <option value="actif" {{ old('status', $employe->status) === 'actif' ? 'selected' : '' }}>Actif</option>
                            <option value="inactif" {{ old('status', $employe->status) === 'inactif' ? 'selected' : '' }}>Inactif</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                
                <!-- Documents d'identité -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h5 class="border-bottom pb-2 mb-3">
                            <i class="fas fa-id-card me-2"></i>Documents d'Identité
                        </h5>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="numero_cni" class="form-label">Numéro CNI</label>
                        <input type="text" class="form-control @error('numero_cni') is-invalid @enderror" 
                               id="numero_cni" name="numero_cni" value="{{ old('numero_cni', $employe->numero_cni) }}">
                        @error('numero_cni')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="numero_passeport" class="form-label">Numéro Passeport</label>
                        <input type="text" class="form-control @error('numero_passeport') is-invalid @enderror" 
                               id="numero_passeport" name="numero_passeport" value="{{ old('numero_passeport', $employe->numero_passeport) }}">
                        @error('numero_passeport')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                
                <!-- Mot de passe -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h5 class="border-bottom pb-2 mb-3">
                            <i class="fas fa-lock me-2"></i>Modifier le Mot de Passe (Optionnel)
                        </h5>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="password" class="form-label">Nouveau Mot de Passe</label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror" 
                               id="password" name="password">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Laissez vide pour conserver le mot de passe actuel. Minimum 8 caractères si modifié.</div>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="password_confirmation" class="form-label">Confirmer le Nouveau Mot de Passe</label>
                        <input type="password" class="form-control" 
                               id="password_confirmation" name="password_confirmation">
                    </div>
                </div>
                
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('employes.show', $employe) }}" class="app-btn app-btn-secondary">
                        <i class="fas fa-times me-2"></i>Annuler
                    </a>
                    <button type="submit" class="app-btn app-btn-primary">
                        <i class="fas fa-save me-2"></i>Mettre à jour
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
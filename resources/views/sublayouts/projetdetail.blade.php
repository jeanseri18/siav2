
<div class="project-theme">
    <div class="project-current-wrapper">
        <div class="project-header-card">
            <div class="project-info-wrapper">
                <div class="project-icon-wrapper">
                    <i class="fas fa-folder-open"></i>
                </div>
                <div class="project-details">
                    <h2 class="project-title-text">Projet Actuel {{ session('projet_nom') }}</h2>
                    <div class="project-change-wrapper">
                        <form action="{{ route('projets.change') }}" method="POST" class="project-change-form">
                            @csrf
                            <div class="project-select-group">
                                <label for="projet_id" class="project-select-label">
                                    <i class="fas fa-exchange-alt"></i> Changer de projet
                                </label>
                                <select name="projet_id" id="projet_id" class="project-select" onchange="this.form.submit()">
                                    <option value="">Sélectionner un projet</option>
                                    @if(isset($projets))
                                        @foreach($projets as $projet)
                                            <option value="{{ $projet->id }}" {{ session('projet_id') == $projet->id ? 'selected' : '' }}>
                                                {{ $projet->nom_projet }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            @if(!empty($projectStats))
            <div class="project-header-stats" title="Somme des contrats du projet">
                @foreach($projectStats as $label => $value)
                    <div class="project-header-stat">
                        <span class="project-header-stat-label">{{ $label }}</span>
                        <span class="project-header-stat-value {{ $value < 0 ? 'is-negative' : '' }}">{{ number_format($value, 0, ',', ' ') }}</span>
                    </div>
                @endforeach
            </div>
            @endif
            
            <div class="project-status-wrapper">
                <span class="project-status-indicator active"></span>
                <span class="project-status-text">En cours</span>
            </div>
        </div>

    </div>
<style>
 /* Encapsulez vos styles spécifiques dans des classes conteneurs */
/* Au lieu de :root, utilisez un préfixe pour vos variables CSS */

.project-theme {
    --project-primary-color: #033d71;
    --project-secondary-color: #033d71;
    --project-success-color: #28a745;
    --project-accent-color: #ffffff;
    --project-gradient-primary: linear-gradient(135deg, #033d71 0%, #033d71 100%);
    --project-gradient-success: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    --project-gradient-card: linear-gradient(135deg, #ffffff 0%, #f8f9ff 100%);
    --project-shadow-card: 0 10px 30px rgba(3, 55, 101, 0.1);
    --project-shadow-hover: 0 20px 40px rgba(3, 55, 101, 0.2);
    --project-border-radius: 16px;
    --project-transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Section Gestion des Projets - Préfixez les classes pour éviter les conflits */
.project-dashboard-section {
    background: var(--project-gradient-primary);
    border-radius: var(--project-border-radius);
    padding: 3rem 2rem;
    margin: 2rem auto;
    max-width: 2500px;
    box-shadow: var(--project-shadow-card);
    position: relative;
    overflow: hidden;
}

.project-dashboard-section::before {
    content: '';
    position: absolute;
    top: -100px;
    right: -100px;
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
    animation: project-rotate 20s linear infinite;
}

@keyframes project-rotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.project-section-title {
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--project-accent-color);
    margin-bottom: 2.5rem;
    text-align: center;
    text-shadow: 0 2px 10px rgba(0,0,0,0.2);
    position: relative;
    z-index: 1;
}

.project-section-title i {
    margin-right: 1rem;
    background: linear-gradient(45deg, #FF6B6B, #4ECDC4);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
}

.project-dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 2rem;
    position: relative;
    z-index: 1;
}

.project-dashboard-card {
    background: var(--project-gradient-card);
    border-radius: var(--project-border-radius);
    padding: 2.5rem;
    text-decoration: none;
    color: var(--project-primary-color);
    transition: var(--project-transition);
    box-shadow: var(--project-shadow-card);
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    min-height: 150px;
}

.project-dashboard-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    transition: var(--project-transition);
    z-index: -1;
}

.project-dashboard-card.primary::before {
    background: var(--project-gradient-primary);
}

.project-dashboard-card.success::before {
    background: var(--project-gradient-success);
}

.project-dashboard-card:hover {
    transform: translateY(-10px) scale(1.02);
    box-shadow: var(--project-shadow-hover);
    color: white;
}

.project-dashboard-card:hover::before {
    left: 0;
}

.project-card-icon {
    font-size: 4rem;
    margin-bottom: 1.5rem;
    transition: var(--project-transition);
}

.project-dashboard-card.primary .project-card-icon {
    color: var(--project-primary-color);
}

.project-dashboard-card.success .project-card-icon {
    color: var(--project-success-color);
}

.project-dashboard-card:hover .project-card-icon {
    color: white;
    transform: scale(1.15) rotateY(360deg);
}

.project-card-content h3 {
    font-size: 1.5rem;
    font-weight: 600;
    margin-bottom: 0.8rem;
}

.project-card-content p {
    opacity: 0.8;
    margin-bottom: 1.5rem;
}

.project-card-stats, 
.project-card-action {
    margin-top: auto;
}

.project-card-stats {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 1rem;
    background: rgba(10, 140, 255, 0.1);
    border-radius: 12px;
    transition: var(--project-transition);
}

.project-stat-number {
    font-size: 2rem;
    font-weight: 700;
    color: var(--project-primary-color);
}

.project-stat-label {
    font-size: 0.9rem;
    opacity: 0.7;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Projet Actuel */
.project-current-wrapper {
    margin: 2rem auto;
    max-width: 2600px;
    padding: 0 1rem;
}

.project-header-card {
    background: var(--project-gradient-card);
    border-radius: var(--project-border-radius);
    padding: 1.1rem 1.25rem;
    box-shadow: var(--project-shadow-card);
    display: grid;
    grid-template-columns: minmax(260px, 320px) minmax(0, 1fr) auto;
    align-items: center;
    margin-bottom: 2rem;
    position: relative;
    overflow: visible;
    gap: 1.25rem 1.5rem;
}

.project-header-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: var(--project-gradient-primary);
}

.project-info-wrapper {
    display: flex;
    align-items: flex-start;
    gap: 0.85rem;
    min-width: 0;
    max-width: 100%;
    position: relative;
    z-index: 2;
}

.project-details {
    min-width: 0;
    flex: 1;
}

.project-icon-wrapper {
    background: var(--project-gradient-primary);
    color: white;
    padding: 1rem;
    border-radius: 50%;
    font-size: 1.5rem;
}

.project-title-text {
    font-size: 1rem;
    font-weight: 700;
    color: var(--project-primary-color);
    margin: 0 0 0.35rem 0;
    line-height: 1.25;
}

.project-name-text {
    font-size: 1.2rem;
    color: var(--project-secondary-color);
    font-weight: 600;
}

.project-header-stats {
    min-width: 0;
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 0.45rem 0.75rem;
    align-content: center;
    position: relative;
    z-index: 1;
}

.project-header-stat {
    min-width: 0;
    padding: 0.15rem 0.35rem 0.15rem 0;
    border-left: 2px solid rgba(3, 61, 113, 0.12);
    padding-left: 0.55rem;
}

.project-header-stat-label {
    display: block;
    font-size: 0.78rem;
    line-height: 1.25;
    color: #5c6770;
    white-space: normal;
}

.project-header-stat-value {
    display: block;
    margin-top: 0.12rem;
    font-size: 0.9rem;
    line-height: 1.2;
    font-weight: 700;
    color: #033d71;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.project-header-stat-value.is-negative {
    color: #dc3545;
}

.project-status-wrapper {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-shrink: 0;
}

.project-status-indicator {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    animation: project-pulse 2s infinite;
}

@keyframes project-pulse {
    0% { transform: scale(0.95); opacity: 0.7; }
    50% { transform: scale(1.05); opacity: 1; }
    100% { transform: scale(0.95); opacity: 0.7; }
}

.project-status-indicator.active {
    background: var(--project-success-color);
}

.project-status-text {
    font-weight: 600;
    color: var(--project-success-color);
}

/* Styles pour le changement de projet */
.project-change-wrapper {
    display: block;
    width: 100%;
    min-width: 0;
}

.project-change-form {
    width: 100%;
}

.project-select-group {
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
    min-width: 0;
}

.project-select-label {
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--project-primary-color);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.project-select {
    display: block;
    width: 100%;
    max-width: 100%;
    min-width: 0;
    box-sizing: border-box;
    padding: 0.55rem 0.75rem;
    border: 2px solid #e1e5e9;
    border-radius: 8px;
    font-size: 0.9rem;
    background: white;
    color: var(--project-primary-color);
    transition: var(--project-transition);
    cursor: pointer;
}

.project-select:focus {
    outline: none;
    border-color: var(--project-secondary-color);
    box-shadow: 0 0 0 3px rgba(10, 140, 255, 0.1);
}

.project-select:hover {
    border-color: var(--project-secondary-color);
}

.project-navigation-wrapper {
    background: white;
    border-radius: var(--project-border-radius);
    padding: 2rem;
    box-shadow: var(--project-shadow-card);
}

.project-nav-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
}

.project-nav-card {
    background: var(--project-gradient-card);
    border-radius: 12px;
    padding: 1.5rem;
    text-decoration: none;
    color: var(--project-primary-color);
    transition: var(--project-transition);
    text-align: center;
    position: relative;
    overflow: hidden;
    border: 2px solid transparent;
}

.project-nav-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    transition: var(--project-transition);
    z-index: -1;
}

.project-nav-card.detail::before { background: linear-gradient(135deg, #2196F3 0%, #21CBF3 100%); }
.project-nav-card.contracts::before { background: linear-gradient(135deg, #4CAF50 0%, #8BC34A 100%); }
.project-nav-card.documents::before { background: linear-gradient(135deg, #FF9800 0%, #FFC107 100%); }
.project-nav-card.stock::before { background: linear-gradient(135deg, #9C27B0 0%, #BA68C8 100%); }
.project-nav-card.transfers::before { background: linear-gradient(135deg, #E91E63 0%, #F06292 100%); }

.project-nav-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--project-shadow-hover);
    color: white;
    border-color: rgba(255,255,255,0.3);
}

.project-nav-card:hover::before {
    left: 0;
}

.project-nav-icon {
    font-size: 2.5rem;
    margin-bottom: 1rem;
    transition: var(--project-transition);
}

.project-nav-card:hover .project-nav-icon {
    transform: scale(1.1);
}

.project-nav-card h4 {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.project-nav-card p {
    font-size: 0.9rem;
    opacity: 0.8;
    margin: 0;
}

/* Modal Transfert */
.project-modern-modal {
    border: none;
    border-radius: var(--project-border-radius);
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
}

.project-modern-header {
    background: var(--project-gradient-primary);
    color: white;
    border: none;
    padding: 1.5rem 2rem;
}

.project-modern-header h5 {
    margin: 0;
    font-weight: 600;
}

.project-modern-close {
    background: rgba(255,255,255,0.2);
    border: none;
    border-radius: 50%;
    width: 35px;
    height: 35px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.project-modern-body {
    padding: 2rem;
}

.project-transfer-form .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 1rem;
}

.project-form-group {
    margin-bottom: 1.5rem;
}

.project-form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: var(--project-primary-color);
}

.project-form-group label i {
    margin-right: 0.5rem;
    color: var(--project-secondary-color);
}

.project-modern-select, 
.project-modern-input {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 2px solid #e1e5e9;
    border-radius: 8px;
    font-size: 1rem;
    transition: var(--project-transition);
    background: #f8f9fa;
}

.project-modern-select:focus, 
.project-modern-input:focus {
    outline: none;
    border-color: var(--project-secondary-color);
    background: white;
    box-shadow: 0 0 0 3px rgba(10, 140, 255, 0.1);
}

.project-form-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
    margin-top: 2rem;
}

.project-modern-btn {
    padding: 0.75rem 1.5rem;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    transition: var(--project-transition);
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

/* Responsive */
@media (max-width: 768px) {
    .project-dashboard-section {
        padding: 2rem 1rem;
        margin: 1rem;
    }
    
    .project-dashboard-grid {
        grid-template-columns: 1fr;
    }
    
    .project-header-card {
        grid-template-columns: 1fr;
        gap: 1rem;
        text-align: left;
    }

    .project-info-wrapper {
        max-width: none;
        width: 100%;
    }

    .project-header-stats {
        width: 100%;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        text-align: left;
    }
    
    .project-change-wrapper {
        width: 100%;
    }
    
    .project-select {
        width: 100%;
    }
    
    .project-nav-grid {
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 1rem;
    }
    
    .project-transfer-form .form-row {
        grid-template-columns: 1fr;
    }
}
</style>


<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

<!-- Chrome Style Project Navigation -->
<div class="chrome-nav-section">
    <div class="chrome-tab-bar">
        <div class="chrome-tabs-container">
            @if(auth()->user()->hasPermission('projets.show'))
            <div class="chrome-tab {{ request()->routeIs('projets.show') ? 'active' : '' }}">
                <i class="fas fa-info-circle"></i>
                <span>Détails</span>
                <a href="{{ session('projet_id') ? route('projets.show', ['projet' => session('projet_id')]) : route('projets.index') }}"></a>
            </div>
            @endif
            @if(auth()->user()->hasPermission('contrats.index') || auth()->user()->hasPermission('contrats.show'))
            <div class="chrome-tab {{ request()->routeIs('contrats.*') ? 'active' : '' }}">
                <i class="fas fa-handshake"></i>
                <span>Contrats</span>
                <a href="{{ route('contrats.index') }}"></a>
            </div>
            @endif
            @if(auth()->user()->hasPermission('documents.create') || auth()->user()->hasPermission('documents.index'))
            <div class="chrome-tab {{ request()->routeIs('documents.*') ? 'active' : '' }}">
                <i class="fas fa-file-alt"></i>
                <span>Documents</span>
                <a href="{{ route('documents.index') }}"></a>
            </div>
            @endif
            @if(auth()->user()->hasPermission('stock.index') || auth()->user()->hasPermission('stock.show'))
            <div class="chrome-tab {{ request()->routeIs('stock.*') ? 'active' : '' }}">
                <i class="fas fa-box"></i>
                <span>Stock</span>
                <a href="{{ route('stock.index') }}"></a>
            </div>
            @endif
            @if(auth()->user()->hasPermission('transferts.stock_projet') || auth()->user()->hasPermission('transferts.index'))
            <div class="chrome-tab {{ request()->routeIs('transferts.*') ? 'active' : '' }}">
                <i class="fas fa-exchange-alt"></i>
                <span>Transferts</span>
                <a href="{{ route('transferts.index') }}"></a>
            </div>
            @endif
            @if(auth()->user()->hasPermission('rapports.index')
                || auth()->user()->hasPermission('rapports-journaliers.index')
                || auth()->user()->hasPermission('rapports-hebdomadaires.index')
                || auth()->user()->hasPermission('rapports-journaliers.create')
                || in_array(auth()->user()->role, ['admin', 'chef_chantier', 'conducteur_travaux', 'rt', 'dg', 'gestion_projets'], true))
            <div class="chrome-tab {{ request()->routeIs('rapports.*') || request()->routeIs('rapports-journaliers.*') || request()->routeIs('rapports-hebdomadaires.*') ? 'active' : '' }}">
                <i class="fas fa-clipboard-list"></i>
                <span>Rapports</span>
                <a href="{{ route('rapports.index') }}"></a>
            </div>
            @endif
        </div>
        <div class="chrome-contract-info">
            <span class="contract-name">{{ session('projet_nom') }}</span>
            <span class="status-indicator active"></span>
        </div>
    </div>
</div>

<style>
/* Chrome Style Navigation */
.chrome-nav-section {
    background: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
    position: sticky;
    top: 0;
    z-index: 100;
    backdrop-filter: blur(10px);
}

.chrome-tab-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.5rem 1rem;
    max-width: 100%;
    margin: 0 auto;
}

.chrome-tabs-container {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    overflow-x: auto;
    scrollbar-width: thin;
    padding: 0.25rem 0;
}

.chrome-tabs-container::-webkit-scrollbar {
    height: 4px;
}

.chrome-tabs-container::-webkit-scrollbar-track {
    background: transparent;
}

.chrome-tabs-container::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 2px;
}

.chrome-tab {
    position: relative;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    background: #e9ecef;
    border: 1px solid #dee2e6;
    border-radius: 8px 8px 0 0;
    border-bottom: none;
    cursor: pointer;
    transition: all 0.2s ease;
    min-width: max-content;
    font-size: 0.85rem;
    color: #495057;
    text-decoration: none;
    white-space: nowrap;
}

.chrome-tab:hover {
    background: #dee2e6;
    transform: translateY(-1px);
}

.chrome-tab.active {
    background: #ffffff;
    color: #033d71;
    font-weight: 600;
    box-shadow: 0 -2px 4px rgba(0,0,0,0.1);
    border-color: #033d71;
    border-bottom: 2px solid #ffffff;
    margin-bottom: -1px;
}

.chrome-tab i {
    font-size: 0.9rem;
    opacity: 0.8;
}

.chrome-tab.active i {
    opacity: 1;
    color: #033d71;
}

.chrome-tab a {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    text-decoration: none;
    color: inherit;
}

.chrome-contract-info {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.5rem 1rem;
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    font-size: 0.8rem;
    margin-left: 1rem;
    white-space: nowrap;
}

.chrome-contract-info .contract-name {
    font-weight: 600;
    color: #212529;
}

.status-indicator {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #28a745;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.5; }
    100% { opacity: 1; }
}

@media (max-width: 768px) {
    .chrome-tab-bar {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
    
    .chrome-tabs-container {
        width: 100%;
        overflow-x: auto;
    }
    
    .chrome-tab {
        font-size: 0.75rem;
        padding: 0.4rem 0.8rem;
    }
    
    .chrome-contract-info {
        margin-left: 0;
        margin-top: 0.5rem;
        width: 100%;
        justify-content: space-between;
    }
}
</style>



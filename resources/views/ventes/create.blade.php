{{-- Page Create - Nouvelle Vente --}}
@extends('layouts.app')

@section('title', isset($vente) ? 'Modifier la vente' : 'Nouvelle Vente')
@section('page-title', isset($vente) ? 'Modifier la vente' : 'Nouvelle Vente')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('ventes.index') }}">Ventes</a></li>
<li class="breadcrumb-item active">{{ isset($vente) ? 'Modifier' : 'Nouvelle Vente' }}</li>
@endsection

@section('content')

<div class=" app-fade-in">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="app-card app-hover-shadow">
                <div class="app-card-header">
                    <h2 class="app-card-title">
                        <i class="fas fa-shopping-cart me-2"></i>{{ isset($vente) ? 'Modifier la vente #'.str_pad($vente->id, 4, '0', STR_PAD_LEFT) : 'Nouvelle Vente' }}
                    </h2>
                </div>
                
                <div class="app-card-body">
                    <form action="{{ isset($vente) ? route('ventes.update', $vente) : route('ventes.store') }}" method="POST" id="venteForm" class="app-form">
                        @csrf
                        @if(isset($vente))
                            @method('PUT')
                        @endif
                        
                        <!-- Sélection du client -->
                        <div class="app-form-group">
                            <label for="client_id" class="app-form-label">
                                <i class="fas fa-user me-2"></i>Client *
                            </label>
                            <select name="client_id" id="client_id" class="app-form-select @error('client_id') is-invalid @enderror" required>
                                <option value="">Sélectionner un client</option>
                                @foreach($clients as $client)
                                    <option value="{{ $client->id }}" {{ old('client_id', $vente->client_id ?? null) == $client->id ? 'selected' : '' }}>
                                        {{ $client->nom ?? $client->nom_raison_sociale }}
                                    </option>
                                @endforeach
                            </select>
                            @error('client_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Informations client -->
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <div class="app-form-group">
                                    <label for="numero_client" class="app-form-label">Numéro Client *</label>
                                    <input type="text" name="numero_client" id="numero_client" class="app-form-control @error('numero_client') is-invalid @enderror" value="{{ old('numero_client', $vente->numero_client ?? '') }}" required>
                                    @error('numero_client')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="app-form-group">
                                    <label for="nom_client" class="app-form-label">Nom Client *</label>
                                    <input type="text" name="nom_client" id="nom_client" class="app-form-control @error('nom_client') is-invalid @enderror" value="{{ old('nom_client', $vente->nom_client ?? '') }}" required>
                                    @error('nom_client')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="app-form-group">
                                    <label for="commentaire" class="app-form-label">Commentaire</label>
                                    <textarea name="commentaire" id="commentaire" class="app-form-control @error('commentaire') is-invalid @enderror" rows="1">{{ old('commentaire', $vente->commentaire ?? '') }}</textarea>
                                    @error('commentaire')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Sélection de devis -->
                        <div class="app-form-group">
                            <label for="devis_id" class="app-form-label">
                                <i class="fas fa-file-invoice me-2"></i>Devis (optionnel)
                            </label>
                            <select name="devis_id" id="devis_id" class="app-form-select @error('devis_id') is-invalid @enderror">
                                <option value="">Sélectionner un devis ou créer une nouvelle vente</option>
                            </select>
                            @error('devis_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="app-form-text">Sélectionnez un client d'abord pour voir ses devis disponibles</div>
                        </div>

                        <div class="app-form-group mb-4">
                            <label for="description" class="app-form-label">Description</label>
                            <textarea name="description" id="description" class="app-form-control @error('description') is-invalid @enderror" rows="3" placeholder="Saisir la description du document de vente">{{ old('description', $vente->description ?? '') }}</textarea>
                            <div class="app-form-text">Sans devis, saisissez la description ici. Si un devis est choisi, sa description est reprise et reste modifiable.</div>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Section Articles -->
                        <div class="app-card-header mt-4">
                            <h3 class="app-card-title">
                                <i class="fas fa-boxes me-2"></i>Articles
                            </h3>
                            <div class="app-card-actions">
                                <button type="button" id="add-article-btn" class="app-btn app-btn-success app-btn-sm">
                                    <i class="fas fa-plus me-2"></i>Ajouter un article
                                </button>
                            </div>
                        </div>
                        
                        <!-- Zone dynamique pour les articles -->
                        <div id="articles-container" class="app-gap-3">
                            <div class="text-center text-muted py-4" id="no-articles-message">
                                <i class="fas fa-box-open fa-3x mb-3"></i>
                                <p>Aucun article ajouté. Cliquez sur "Ajouter un article" pour commencer.</p>
                            </div>
                        </div>

                        <!-- Section des prestations -->
                        <div class="app-card-header mt-4">
                            <h4 class="app-card-title">
                                <i class="fas fa-tools me-2"></i>Prestations
                            </h4>
                            <div class="app-card-tools">
                                <button type="button" class="app-btn app-btn-secondary app-btn-sm" id="add-prestation-btn">
                                    <i class="fas fa-plus me-2"></i>Ajouter une prestation
                                </button>
                            </div>
                        </div>
                        
                        <!-- Zone dynamique pour les prestations -->
                        <div id="prestations-container" class="app-gap-3">
                            <div class="text-center text-muted py-4" id="no-prestations-message">
                                <i class="fas fa-tools fa-3x mb-3"></i>
                                <p>Aucune prestation ajoutée. Cliquez sur "Ajouter une prestation" pour commencer.</p>
                            </div>
                        </div>

                        <!-- Affichage du total -->
                        <div class="app-card mt-4">
                            <div class="app-card-body">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="app-d-flex app-justify-content-between app-align-items-center">
                                            <h5 class="mb-0">Total HT :</h5>
                                            <h4 class="mb-0 text-info">
                                                <span id="total-ht">0</span> FCFA
                                            </h4>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="app-d-flex app-justify-content-between app-align-items-center">
                                            <h5 class="mb-0">TVA (18%) :</h5>
                                            <h4 class="mb-0 text-warning">
                                                <span id="total-tva">0</span> FCFA
                                            </h4>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="app-d-flex app-justify-content-between app-align-items-center">
                                            <h5 class="mb-0">Total TTC :</h5>
                                            <h4 class="mb-0 text-success">
                                                <i class="fas fa-coins me-2"></i>
                                                <span id="total-ttc">0</span> FCFA
                                            </h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="app-card-footer">
                            <a href="{{ route('ventes.index') }}" class="app-btn app-btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Retour
                            </a>
                            <button type="submit" class="app-btn app-btn-primary">
                                <i class="fas fa-check me-2"></i>{{ isset($vente) ? 'Enregistrer les modifications' : 'Enregistrer la vente' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let articles = @json($articles);
    let devis = @json($devis);
    let clients = @json($clients);
    let designationsPrestations = @json($designationsPrestations ?? []);
    let articlesContainer = document.getElementById("articles-container");
    let noArticlesMessage = document.getElementById("no-articles-message");
    let articleIndex = 0;
    let prestationsContainer = document.getElementById("prestations-container");
    let noPrestationsMessage = document.getElementById("no-prestations-message");
    let prestationIndex = 0;

    function echapperHtml(valeur) {
        return String(valeur ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function activerRechercheDesignation(select, options) {
        if (!window.jQuery || !jQuery.fn.select2 || !select) {
            return;
        }
        const $select = jQuery(select);
        if ($select.data('select2')) {
            return;
        }
        $select.select2(Object.assign({
            width: '100%',
            dropdownAutoWidth: true,
            dropdownParent: jQuery(document.body),
            placeholder: 'Saisir la désignation…',
            allowClear: true,
            language: {
                noResults: function () { return 'Aucune désignation correspondante'; },
                searching: function () { return 'Recherche…'; }
            }
        }, options || {}));
        $select.on('select2:select select2:clear', function () {
            select.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    document.getElementById('venteForm').addEventListener('submit', function (event) {
        const selects = this.querySelectorAll('select.article-select, select.prestation-nom');
        for (const select of selects) {
            if (!select.value) {
                event.preventDefault();
                if (window.jQuery && jQuery(select).data('select2')) {
                    jQuery(select).select2('open');
                }
                return;
            }
        }
    });

    function retirerRechercheDesignation(select) {
        if (!window.jQuery || !select) {
            return;
        }
        const $select = jQuery(select);
        if ($select.data('select2')) {
            $select.select2('destroy');
        }
    }

    // Gestion de la sélection du client pour charger les devis et remplir les infos
    document.getElementById('client_id').addEventListener('change', function() {
        const clientId = this.value;
        const devisSelect = document.getElementById('devis_id');
        const numeroClientInput = document.getElementById('numero_client');
        const nomClientInput = document.getElementById('nom_client');
        
        // Vider la liste des devis
        devisSelect.innerHTML = '<option value="">Sélectionner un devis ou créer une nouvelle vente</option>';
        
        if (clientId) {
            // Trouver le client sélectionné
            const selectedClient = clients.find(c => c.id == clientId);
            
            // Remplir automatiquement le numéro et le nom du client
            if (selectedClient) {
                numeroClientInput.value = selectedClient.code || '';
                nomClientInput.value = selectedClient.nom || selectedClient.nom_raison_sociale || '';
            }
            
            // Filtrer les devis pour ce client
            const clientDevis = devis.filter(d => d.client_id == clientId);
            
            clientDevis.forEach(function(devis) {
                const option = document.createElement('option');
                option.value = devis.id;
                option.textContent = `Devis #${devis.id} - ${devis.total_ht} FCFA HT`;
                option.dataset.devis = JSON.stringify(devis);
                devisSelect.appendChild(option);
            });
        } else {
            // Vider les champs si aucun client sélectionné
            numeroClientInput.value = '';
            nomClientInput.value = '';
        }
    });

    // Gestion de la sélection d'un devis
    document.getElementById('devis_id').addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        
        if (selectedOption.value && selectedOption.dataset.devis) {
            const devisData = JSON.parse(selectedOption.dataset.devis);
            const descriptionInput = document.getElementById('description');
            if (descriptionInput && devisData.description) {
                descriptionInput.value = devisData.description;
            }
            
            // Vider les articles actuels
            clearArticles();
            articleIndex = 0;
            
            // Ajouter les articles du devis
            (devisData.articles || []).forEach(function(article) {
                addArticleFromDevis(article);
            });
            
            // Désactiver l'ajout manuel d'articles
            document.getElementById('add-article-btn').disabled = true;
        } else {
            // Réactiver l'ajout manuel d'articles
            document.getElementById('add-article-btn').disabled = false;
            clearArticles();
            articleIndex = 0;
        }
        
        updateTotal();
    });

    function clearArticles() {
        const articleItems = articlesContainer.querySelectorAll('.article-item');
        articleItems.forEach(item => item.remove());
        noArticlesMessage.style.display = 'block';
    }

    function addArticleFromDevis(article) {
        noArticlesMessage.style.display = 'none';

        const pivot = article.pivot || {};
        const puHt = parseFloat(pivot.prix_unitaire_ht ?? pivot.prix_unitaire ?? 0) || 0;
        const montantLigne = parseFloat(pivot.montant_total ?? pivot.sous_total ?? 0) || 0;

        let div = document.createElement("div");
        div.classList.add("article-item", "mb-3");

        div.innerHTML = `
                <div class="row">
                    <div class="col-md-4">
                        <div class="app-form-group">
                            <label class="app-form-label">Article</label>
                            <div class="app-form-control bg-light">${article.nom}</div>
                            <input type="hidden" name="articles[${articleIndex}][id]" value="${article.id}">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="app-form-group">
                            <label class="app-form-label">Unité</label>
                            <div class="app-form-control bg-light">${article.unite_mesure?.ref || 'Unité'}</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="app-form-group">
                            <label class="app-form-label">Quantité</label>
                            <div class="app-form-control bg-light">${pivot.quantite}</div>
                            <input type="hidden" name="articles[${articleIndex}][quantite]" value="${pivot.quantite}">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="app-form-group">
                            <label class="app-form-label">Prix Unitaire HT</label>
                            <div class="app-form-control bg-light">${puHt.toLocaleString('fr-FR')} FCFA</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="app-form-group">
                            <label class="app-form-label">Montant Total</label>
                            <div class="app-form-control bg-light article-price">${montantLigne.toLocaleString('fr-FR')} FCFA</div>
                        </div>
                    </div>
                </div>
            
        `;

        articlesContainer.appendChild(div);
        articleIndex++;
    }

    function ajouterLigneArticle(donnees) {
        donnees = donnees || {};
        noArticlesMessage.style.display = 'none';
        
        let div = document.createElement("div");
        div.classList.add("article-item", "mb-3");

        div.innerHTML = `
                <div class="row">
                    <div class="col-md-3">
                        <div class="app-form-group">
                            <label class="app-form-label">
                                <i class="fas fa-box me-2"></i>Désignation
                            </label>
                            <select name="articles[${articleIndex}][id]" class="app-form-select article-select">
                                <option value=""></option>
                                ${articles.map(article => `<option value="${article.id}" data-price="${article.cout_moyen_pondere || article.prix_unitaire}" data-unite="${article.unite_mesure?.ref || 'Unité'}">${article.nom}</option>`).join('')}
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="app-form-group">
                            <label class="app-form-label">Unité</label>
                            <div class="app-form-control bg-light article-unite">-</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="app-form-group">
                            <label class="app-form-label">
                                <i class="fas fa-sort-numeric-up me-2"></i>Quantité
                            </label>
                            <input type="number" name="articles[${articleIndex}][quantite]" class="app-form-control quantity-input" min="1" value="1" required>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="app-form-group">
                            <label class="app-form-label">
                                <i class="fas fa-money-bill-wave me-2"></i>Prix Unitaire HT
                            </label>
                            <input type="number" name="articles[${articleIndex}][prix_unitaire]" class="app-form-control price-input" min="0" step="0.01" placeholder="Prix HT" required>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="app-form-group">
                            <label class="app-form-label">Montant Total</label>
                            <div class="app-form-control bg-light article-price">0 FCFA</div>
                        </div>
                    </div>
                    <div class="col-md-1">
                        <div class="app-form-group">
                            <label class="app-form-label">&nbsp;</label>
                            <button type="button" class="app-btn app-btn-danger app-btn-sm remove-article w-100">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            
        `;

        articlesContainer.appendChild(div);
        articleIndex++;

        updateTotal();

        // Ajouter l'événement de suppression
        div.querySelector(".remove-article").addEventListener("click", function () {
            retirerRechercheDesignation(select);
            div.remove();
            updateTotal();
            
            // Afficher le message si aucun article
            if (articlesContainer.children.length === 1) {
                noArticlesMessage.style.display = 'block';
            }
        });

        // Mise à jour du sous-total affiché
        let select = div.querySelector(".article-select");
        let quantityInput = div.querySelector(".quantity-input");
        let priceInput = div.querySelector(".price-input");
        let priceSpan = div.querySelector(".article-price");
        let uniteSpan = div.querySelector(".article-unite");

        function updateSubtotal() {
            let selectedOption = select.options[select.selectedIndex];
            let unite = (selectedOption && selectedOption.dataset && selectedOption.dataset.unite) || '-';
            let price = parseFloat(priceInput.value) || 0;
            let quantity = parseInt(quantityInput.value) || 1;
            let subtotal = price * quantity;
            
            uniteSpan.textContent = unite;
            priceSpan.textContent = subtotal.toLocaleString() + " FCFA";
            updateTotal();
        }

        function fillDefaultPrice() {
            let selectedOption = select.options[select.selectedIndex];
            let defaultPrice = parseFloat((selectedOption && selectedOption.dataset && selectedOption.dataset.price) || 0);
            if (defaultPrice > 0 && !priceInput.value) {
                priceInput.value = defaultPrice;
                updateSubtotal();
            }
        }

        select.addEventListener("change", function() {
            fillDefaultPrice();
            updateSubtotal();
        });
        if (donnees.quantite) {
            quantityInput.value = donnees.quantite;
        }
        if (donnees.prix_unitaire !== undefined && donnees.prix_unitaire !== null && donnees.prix_unitaire !== '') {
            priceInput.value = donnees.prix_unitaire;
        }
        if (donnees.id) {
            const valeur = String(donnees.id);
            if (!select.querySelector('option[value="' + valeur + '"]')) {
                const option = document.createElement('option');
                option.value = valeur;
                option.textContent = donnees.nom || ('Article #' + valeur);
                select.appendChild(option);
            }
            select.value = valeur;
        }
        activerRechercheDesignation(select);
        if (donnees.id && window.jQuery && jQuery(select).data('select2')) {
            jQuery(select).val(String(donnees.id)).trigger('change.select2');
        }
        updateSubtotal();
        quantityInput.addEventListener("input", updateSubtotal);
        priceInput.addEventListener("input", updateSubtotal);
    }

    document.getElementById("add-article-btn").addEventListener("click", function () {
        ajouterLigneArticle();
    });

    // Gestion des prestations
    function ajouterLignePrestation(donnees) {
        donnees = donnees || {};
        noPrestationsMessage.style.display = 'none';
        
        let div = document.createElement("div");
        div.classList.add("prestation-item", "mb-3");

        div.innerHTML = `
         
                <div class="row">
                    <div class="col-md-6">
                        <div class="app-form-group">
                            <label class="app-form-label">
                                <i class="fas fa-tools me-2"></i>Désignation
                            </label>
                            <select name="prestations[${prestationIndex}][nom]" class="app-form-select prestation-nom">
                                <option value=""></option>
                                ${designationsPrestations.map(function (nom) {
                                    const safe = echapperHtml(nom);
                                    return `<option value="${safe}">${safe}</option>`;
                                }).join('')}
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="app-form-group">
                            <label class="app-form-label">
                                <i class="fas fa-sort-numeric-up me-2"></i>Quantité
                            </label>
                            <input type="number" name="prestations[${prestationIndex}][quantite]" class="app-form-control prestation-quantity" min="1" value="1" required>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="app-form-group">
                            <label class="app-form-label">
                                <i class="fas fa-money-bill-wave me-2"></i>Montant
                            </label>
                            <input type="number" name="prestations[${prestationIndex}][montant]" class="app-form-control prestation-montant" min="0" step="0.01" placeholder="Montant" required>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="app-form-group">
                            <label class="app-form-label">&nbsp;</label>
                            <button type="button" class="app-btn app-btn-danger app-btn-sm remove-prestation w-100">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            
        `;

        prestationsContainer.appendChild(div);
        prestationIndex++;

        updateTotal();

        // Ajouter l'événement de suppression
        const nomPrestation = div.querySelector(".prestation-nom");
        activerRechercheDesignation(nomPrestation, { tags: true });

        div.querySelector(".remove-prestation").addEventListener("click", function () {
            retirerRechercheDesignation(nomPrestation);
            div.remove();
            updateTotal();
            
            // Afficher le message si aucune prestation
            if (prestationsContainer.children.length === 1) {
                noPrestationsMessage.style.display = 'block';
            }
        });

        // Mise à jour du total lors des changements
        let quantityInput = div.querySelector(".prestation-quantity");
        let montantInput = div.querySelector(".prestation-montant");

        if (donnees.quantite) {
            quantityInput.value = donnees.quantite;
        }
        if (donnees.montant !== undefined && donnees.montant !== null && donnees.montant !== '') {
            montantInput.value = donnees.montant;
        }
        if (donnees.nom) {
            const existe = Array.from(nomPrestation.options).some(function (option) {
                return option.value === donnees.nom;
            });
            if (!existe) {
                const option = new Option(donnees.nom, donnees.nom, true, true);
                nomPrestation.add(option);
            }
            nomPrestation.value = donnees.nom;
            if (window.jQuery && jQuery(nomPrestation).data('select2')) {
                jQuery(nomPrestation).val(donnees.nom).trigger('change.select2');
            }
        }
        quantityInput.addEventListener("input", updateTotal);
        montantInput.addEventListener("input", updateTotal);
        updateTotal();
    }

    document.getElementById("add-prestation-btn").addEventListener("click", function () {
        ajouterLignePrestation();
    });

    function updateTotal() {
        let totalHT = 0;

        // Calculer le total des articles
        document.querySelectorAll(".article-item").forEach(function (item) {
            let priceElement = item.querySelector(".article-price");
            if (priceElement) {
                // Extraire le montant du texte (enlever "FCFA" et les espaces)
                let priceText = priceElement.textContent.replace(/[^0-9,]/g, '').replace(/,/g, '');
                let price = parseFloat(priceText) || 0;
                totalHT += price;
            } else {
                // Pour les articles ajoutés manuellement
                let select = item.querySelector(".article-select");
                let quantityInput = item.querySelector(".quantity-input");
                
                if (select && quantityInput) {
                    let priceInput = item.querySelector(".price-input");
                    let price = priceInput ? parseFloat(priceInput.value) || 0 : 0;
                    let quantity = parseInt(quantityInput.value) || 1;
                    totalHT += price * quantity;
                }
            }
        });

        // Calculer le total des prestations
        document.querySelectorAll(".prestation-item").forEach(function (item) {
            let quantityInput = item.querySelector(".prestation-quantity");
            let montantInput = item.querySelector(".prestation-montant");
            
            if (quantityInput && montantInput) {
                let quantity = parseInt(quantityInput.value) || 1;
                let montant = parseFloat(montantInput.value) || 0;
                totalHT += quantity * montant;
            }
        });

        let tva = totalHT * 0.18;
        let totalTTC = totalHT + tva;

        document.getElementById("total-ht").textContent = totalHT.toLocaleString();
        document.getElementById("total-tva").textContent = tva.toLocaleString();
        document.getElementById("total-ttc").textContent = totalTTC.toLocaleString();
    }

    const lignesVente = @json(old('articles', $lignesVente ?? []));
    const prestationsVente = @json(old('prestations', $prestationsVente ?? []));
    lignesVente.forEach(function (ligne) { ajouterLigneArticle(ligne); });
    prestationsVente.forEach(function (ligne) { ajouterLignePrestation(ligne); });
</script>
@endpush
@endsection
<tr class="task-row" data-planning-id="{{ $planning->id }}" @if(!empty($categorieId)) data-categorie="{{ $categorieId }}" @endif @if(!empty($rubriqueId)) data-rubrique="{{ $rubriqueId }}" @endif>
    <td class="task-col" style="padding-left: {{ !empty($rubriqueId) ? '36px' : (!empty($sansCategorie) ? '10px' : '40px') }};">
        @if($canEdit)
            <input type="text" class="form-control form-control-sm planning-nom" value="{{ $planning->nom_tache_planning }}" style="font-size:0.75rem;" @if($planning->prestation_id || !empty($nomVerrouille)) readonly @endif>
        @else
            {{ $planning->nom_tache_planning }}
        @endif
        @if($planning->prestation)
            <div class="text-muted" style="font-size:0.65rem;">
                {{ $planning->prestation->corpMetier->nom ?? 'Prestation' }}
                — avancement artisan {{ $planning->prestation->taux_avancement ?? 0 }}%
            </div>
        @endif
        @if(!empty($sansCategorie))
            <span class="badge bg-secondary" style="font-size: 0.65rem;">Sans catégorie</span>
        @endif
    </td>
    <td class="text-center date-input-col">
        @if($canEdit)
            <input type="date" class="form-control form-control-sm planning-debut" value="{{ $planning->date_debut->format('Y-m-d') }}">
        @else
            {{ $planning->date_debut->format('d/m/Y') }}
        @endif
    </td>
    <td class="text-center date-input-col">
        @if($canEdit)
            <input type="date" class="form-control form-control-sm planning-fin" value="{{ $planning->date_fin->format('Y-m-d') }}">
        @else
            {{ $planning->date_fin->format('d/m/Y') }}
        @endif
    </td>
    @if($canEdit)
    <td class="text-center text-nowrap actions-col">
        <button type="button" class="btn btn-sm btn-primary" onclick="updatePlanningRow({{ $planning->id }}, this)" title="Enregistrer">
            <i class="fas fa-save"></i>
        </button>
        <button type="button" class="btn btn-sm btn-danger" onclick="deletePlanningRow({{ $planning->id }})" title="Supprimer">
            <i class="fas fa-trash"></i>
        </button>
    </td>
    @endif
    @foreach($jours as $jour)
        @php
            $isLocked = !empty($jour['isLocked']);
            $isInRange = $jour['date']->between($planning->date_debut, $planning->date_fin);
            $showBar = $isInRange && ! $isLocked;
            $lockTitle = $jour['lockReason'] ?? 'Jour verrouillé';
        @endphp
        <td class="date-col
            {{ !empty($jour['isWeekend']) ? 'weekend-col' : '' }}
            {{ !empty($jour['isSunday']) ? 'sunday-col' : '' }}
            {{ !empty($jour['isHoliday']) ? 'holiday-col' : '' }}
            {{ $isLocked ? 'locked-col' : '' }}"
            style="padding: 2px; vertical-align: middle;"
            @if($isLocked) title="{{ $lockTitle }} — non travaillé" @endif>
            @if($isLocked && $isInRange)
                <div class="locked-day-marker" title="{{ $lockTitle }}"></div>
            @elseif($showBar)
                <div class="task-bar {{ $planning->statut }}"
                     style="{{ $jour['date']->isSameDay($planning->date_debut) ? '' : 'border-radius: 0;' }}"
                     title="{{ $planning->nom_tache_planning }} ({{ $planning->duree_jours }} j. ouvrables)"></div>
            @endif
        </td>
    @endforeach
</tr>

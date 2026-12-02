<tr class="task-row dqe-line-row" data-nom="{{ $designation }}" data-souscategorie="{{ $sousCategorieId }}">
    <td class="task-col" style="padding-left: 40px;">
        <span style="font-size:0.75rem;">{{ $designation }}</span>
    </td>
    <td class="text-center date-input-col">
        @if($canEdit)
            <input type="date" class="form-control form-control-sm planning-debut">
        @endif
    </td>
    <td class="text-center date-input-col">
        @if($canEdit)
            <input type="date" class="form-control form-control-sm planning-fin">
        @endif
    </td>
    @if($canEdit)
    <td class="text-center text-nowrap">
        <button type="button" class="btn btn-sm btn-primary" onclick="saveLigneDqe(this)" title="Enregistrer les dates">
            <i class="fas fa-save"></i>
        </button>
    </td>
    @endif
    @foreach($jours as $jour)
        <td class="date-col
            {{ !empty($jour['isWeekend']) ? 'weekend-col' : '' }}
            {{ !empty($jour['isSunday']) ? 'sunday-col' : '' }}
            {{ !empty($jour['isHoliday']) ? 'holiday-col' : '' }}
            {{ !empty($jour['isLocked']) ? 'locked-col' : '' }}"
            style="padding: 2px;"></td>
    @endforeach
</tr>

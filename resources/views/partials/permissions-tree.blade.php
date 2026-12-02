{{--
  Arbre permissions 3 niveaux (FR métier).
  Variables attendues :
  - $permissionTree : résultat de PermissionTreeBuilder::build()
  - $assignedIds : array d'IDs cochés (rôles)
  - $inputName : name des checkboxes (défaut permissions[])
  - $valueField : 'id' (rôles) ou 'name' (permissions user)
  - $inheritedNames : optional array de names hérités (users) → disabled
--}}
@php
    $inputName = $inputName ?? 'permissions[]';
    $valueField = $valueField ?? 'id';
    $assignedIds = $assignedIds ?? [];
    $inheritedNames = $inheritedNames ?? [];
    $firstKey = $permissionTree[0]['key'] ?? null;
@endphp

<div class="perm-tree" id="permTree">
    <div class="perm-tree__toolbar app-d-flex app-align-items-center app-gap-2 mb-3" style="flex-wrap:wrap;">
        <input type="text" id="permTreeSearch" class="form-control" style="max-width:320px;" placeholder="Rechercher (ex : supprimer, caisse, devis)…">
        <button type="button" class="app-btn app-btn-outline-primary app-btn-sm" onclick="permTreeToggleVisible(true)">
            <i class="fas fa-check-double"></i> Tout cocher (visible)
        </button>
        <button type="button" class="app-btn app-btn-outline-secondary app-btn-sm" onclick="permTreeToggleVisible(false)">
            <i class="fas fa-times"></i> Tout décocher (visible)
        </button>
        <span class="app-badge app-badge-info app-badge-pill ms-auto">
            <span id="permTreeCount">0</span> sélectionnée(s)
        </span>
    </div>

    <div class="perm-tree__layout">
        <aside class="perm-tree__nav">
            @foreach($permissionTree as $module)
            <button type="button"
                    class="perm-tree__nav-item {{ $loop->first ? 'is-active' : '' }}"
                    data-module="{{ $module['key'] }}"
                    style="--module-color: {{ $module['color'] }};"
                    onclick="permTreeSelectModule('{{ $module['key'] }}', this)">
                <span class="perm-tree__nav-bar"></span>
                <i class="fas {{ $module['icon'] }}"></i>
                <span class="perm-tree__nav-label">{{ $module['label'] }}</span>
                <span class="perm-tree__nav-count">{{ $module['count'] }}</span>
            </button>
            @endforeach
        </aside>

        <div class="perm-tree__panel">
            @foreach($permissionTree as $module)
            <div class="perm-tree__module {{ $loop->first ? '' : 'd-none' }}" data-module-panel="{{ $module['key'] }}">
                <div class="perm-tree__module-head" style="border-left:4px solid {{ $module['color'] }};">
                    <h3 class="mb-0">
                        <i class="fas {{ $module['icon'] }} me-2" style="color:{{ $module['color'] }};"></i>
                        {{ $module['label'] }}
                    </h3>
                    <label class="perm-tree__check-all">
                        <input type="checkbox" class="module-toggle" onchange="permTreeToggleModule(this, '{{ $module['key'] }}')">
                        Tout le module
                    </label>
                </div>

                @foreach($module['resources'] as $resource)
                <div class="perm-tree__resource" data-search="{{ strtolower($module['label'].' '.$resource['label'].' '.collect($resource['actions'])->pluck('label')->implode(' ').' '.collect($resource['actions'])->pluck('name')->implode(' ')) }}">
                    <div class="perm-tree__resource-head">
                        <strong>{{ $resource['label'] }}</strong>
                        <label class="perm-tree__check-all">
                            <input type="checkbox" class="resource-toggle" onchange="permTreeToggleResource(this)">
                            Tout cocher
                        </label>
                    </div>
                    <div class="row g-2 perm-tree__actions">
                        @foreach($resource['actions'] as $action)
                        @php
                            $value = $valueField === 'name' ? $action['name'] : $action['id'];
                            $inherited = in_array($action['name'], $inheritedNames, true);
                            $checked = $inherited
                                || ($valueField === 'name'
                                    ? in_array($action['name'], $assignedIds, true)
                                    : in_array($action['id'], $assignedIds, true));
                        @endphp
                        <div class="col-md-4 col-sm-6 perm-tree__action" data-search="{{ strtolower($action['label'].' '.$action['name'].' '.$resource['label'].' '.$module['label']) }}">
                            <label class="perm-tree__action-label {{ $inherited ? 'is-inherited' : '' }}">
                                <input type="checkbox"
                                       class="perm-tree-check"
                                       name="{{ $inputName }}"
                                       value="{{ $value }}"
                                       data-module="{{ $module['key'] }}"
                                       {{ $checked ? 'checked' : '' }}
                                       {{ $inherited ? 'disabled' : '' }}
                                       onchange="permTreeUpdateCount()">
                                <span>
                                    {{ $action['label'] }}
                                    <small class="d-block text-muted" style="font-size:.72rem;">{{ $action['name'] }}</small>
                                    @if($inherited)
                                        <span class="app-badge app-badge-secondary" style="font-size:.65rem;">rôle</span>
                                    @endif
                                </span>
                            </label>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endforeach
            </div>
            @endforeach
        </div>
    </div>
</div>

<style>
.perm-tree__layout {
    display: grid;
    grid-template-columns: 240px 1fr;
    gap: 1rem;
    min-height: 420px;
}
.perm-tree__nav {
    background: #f8fafc;
    border-radius: 12px;
    padding: .5rem;
    border: 1px solid #e2e8f0;
    align-self: start;
    position: sticky;
    top: 1rem;
    max-height: 70vh;
    overflow-y: auto;
}
.perm-tree__nav-item {
    width: 100%;
    display: flex;
    align-items: center;
    gap: .6rem;
    padding: .65rem .75rem;
    border: none;
    background: transparent;
    border-radius: 8px;
    text-align: left;
    cursor: pointer;
    color: #334155;
    font-weight: 500;
    position: relative;
    margin-bottom: .25rem;
}
.perm-tree__nav-item:hover { background: #fff; }
.perm-tree__nav-item.is-active {
    background: #fff;
    box-shadow: 0 1px 4px rgba(0,0,0,.08);
    font-weight: 700;
}
.perm-tree__nav-bar {
    width: 4px;
    height: 1.4rem;
    border-radius: 2px;
    background: var(--module-color);
    flex-shrink: 0;
}
.perm-tree__nav-item i { color: var(--module-color); width: 1.1rem; text-align: center; }
.perm-tree__nav-label { flex: 1; font-size: .92rem; }
.perm-tree__nav-count {
    font-size: .75rem;
    background: #e2e8f0;
    border-radius: 999px;
    padding: .1rem .45rem;
    color: #475569;
}
.perm-tree__panel {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1rem 1.25rem;
    background: #fff;
    max-height: 70vh;
    overflow-y: auto;
}
.perm-tree__module-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    padding: .5rem .75rem;
    margin-bottom: 1rem;
    background: #f8fafc;
    border-radius: 8px;
}
.perm-tree__module-head h3 { font-size: 1.1rem; color: #0f172a; }
.perm-tree__resource {
    border: 1px solid #eef2f7;
    border-radius: 10px;
    padding: .75rem 1rem;
    margin-bottom: .85rem;
}
.perm-tree__resource-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: .65rem;
    color: #033d71;
}
.perm-tree__check-all {
    font-size: .8rem;
    color: #64748b;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: .35rem;
    margin: 0;
}
.perm-tree__action-label {
    display: flex;
    align-items: flex-start;
    gap: .5rem;
    cursor: pointer;
    padding: .35rem .25rem;
    font-size: .92rem;
    color: #1e293b;
}
.perm-tree__action-label.is-inherited { opacity: .7; cursor: not-allowed; }
@media (max-width: 768px) {
    .perm-tree__layout { grid-template-columns: 1fr; }
    .perm-tree__nav { position: static; max-height: none; display: flex; flex-wrap: wrap; gap: .25rem; }
    .perm-tree__nav-item { width: auto; flex: 1 1 auto; }
}
</style>

<script>
function permTreeSelectModule(key, btn) {
    document.querySelectorAll('.perm-tree__nav-item').forEach(function (el) { el.classList.remove('is-active'); });
    if (btn) btn.classList.add('is-active');
    document.querySelectorAll('.perm-tree__module').forEach(function (panel) {
        panel.classList.toggle('d-none', panel.getAttribute('data-module-panel') !== key);
    });
}

function permTreeUpdateCount() {
    var n = document.querySelectorAll('.perm-tree-check:checked').length;
    var el = document.getElementById('permTreeCount');
    if (el) el.textContent = n;

    document.querySelectorAll('.perm-tree__resource').forEach(function (res) {
        var boxes = res.querySelectorAll('.perm-tree-check:not(:disabled)');
        var on = res.querySelectorAll('.perm-tree-check:not(:disabled):checked');
        var toggle = res.querySelector('.resource-toggle');
        if (toggle && boxes.length) {
            toggle.checked = on.length === boxes.length;
            toggle.indeterminate = on.length > 0 && on.length < boxes.length;
        }
    });

    document.querySelectorAll('.perm-tree__module').forEach(function (mod) {
        var boxes = mod.querySelectorAll('.perm-tree-check:not(:disabled)');
        var on = mod.querySelectorAll('.perm-tree-check:not(:disabled):checked');
        var toggle = mod.querySelector('.module-toggle');
        if (toggle && boxes.length) {
            toggle.checked = on.length === boxes.length;
            toggle.indeterminate = on.length > 0 && on.length < boxes.length;
        }
    });
}

function permTreeToggleResource(toggle) {
    var res = toggle.closest('.perm-tree__resource');
    res.querySelectorAll('.perm-tree__action:not(.d-none) .perm-tree-check:not(:disabled)').forEach(function (cb) {
        cb.checked = toggle.checked;
    });
    permTreeUpdateCount();
}

function permTreeToggleModule(toggle, moduleKey) {
    var panel = document.querySelector('[data-module-panel="' + moduleKey + '"]');
    if (!panel) return;
    panel.querySelectorAll('.perm-tree__action:not(.d-none) .perm-tree-check:not(:disabled)').forEach(function (cb) {
        cb.checked = toggle.checked;
    });
    permTreeUpdateCount();
}

function permTreeToggleVisible(state) {
    document.querySelectorAll('.perm-tree__module:not(.d-none) .perm-tree__action:not(.d-none) .perm-tree-check:not(:disabled)').forEach(function (cb) {
        cb.checked = state;
    });
    permTreeUpdateCount();
}

document.addEventListener('DOMContentLoaded', function () {
    var search = document.getElementById('permTreeSearch');
    if (search) {
        search.addEventListener('input', function () {
            var q = this.value.toLowerCase().trim();
            document.querySelectorAll('.perm-tree__module').forEach(function (panel) {
                panel.classList.toggle('d-none', q === '' && panel.getAttribute('data-module-panel') !== (document.querySelector('.perm-tree__nav-item.is-active') || {}).dataset?.module);
            });
            if (q !== '') {
                document.querySelectorAll('.perm-tree__module').forEach(function (panel) {
                    panel.classList.remove('d-none');
                });
            }
            document.querySelectorAll('.perm-tree__action').forEach(function (item) {
                item.classList.toggle('d-none', q !== '' && !(item.dataset.search || '').includes(q));
            });
            document.querySelectorAll('.perm-tree__resource').forEach(function (res) {
                var visible = res.querySelectorAll('.perm-tree__action:not(.d-none)').length;
                var matchRes = !q || (res.dataset.search || '').includes(q);
                res.classList.toggle('d-none', q !== '' && visible === 0 && !matchRes);
                if (matchRes && q) {
                    res.querySelectorAll('.perm-tree__action').forEach(function (a) { a.classList.remove('d-none'); });
                    res.classList.remove('d-none');
                }
            });
            document.querySelectorAll('.perm-tree__module').forEach(function (panel) {
                if (q === '') {
                    return;
                }
                var visible = panel.querySelectorAll('.perm-tree__resource:not(.d-none)').length;
                panel.classList.toggle('d-none', visible === 0);
            });
            document.querySelectorAll('.perm-tree__nav-item').forEach(function (btn) {
                if (q === '') {
                    btn.classList.remove('d-none');
                    return;
                }
                var panel = document.querySelector('[data-module-panel="' + btn.getAttribute('data-module') + '"]');
                btn.classList.toggle('d-none', !panel || panel.classList.contains('d-none'));
            });
        });
    }
    permTreeUpdateCount();
});
</script>

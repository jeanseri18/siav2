<?php

namespace App\Http\Controllers;

use App\Models\BuBudgetExcel;
use App\Models\BuBudgetExcelRow;
use App\Models\BuBudgetExcelValue;
use App\Models\BuBudgetRevision;
use App\Models\TypeTravaux;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BuBudgetExcelController extends Controller
{
    public function index()
    {
        $buId = session('selected_bu');
        if (! $buId) {
            return redirect()->route('select.bu')->withErrors(['error' => 'Veuillez sélectionner un bus avant d\'accéder à cette page.']);
        }

        $budgets = BuBudgetExcel::where('bu_id', $buId)
            ->with(['revisionActive', 'revisionAcceptee'])
            ->orderByDesc('annee')
            ->get();

        $anneeCourante = (int) now()->format('Y');
        foreach ($budgets as $budget) {
            $budget->syncStatutCalendaire($anneeCourante);
        }

        $revisionAcceptee = BuBudgetRevision::query()
            ->where('statut', BuBudgetRevision::STATUT_ACCEPTEE)
            ->whereHas('budget', fn ($q) => $q->where('bu_id', $buId))
            ->with('budget')
            ->latest('decide_at')
            ->first();

        $anneeSuggestion = $anneeCourante;

        return view('bu-budget.index', compact(
            'budgets',
            'revisionAcceptee',
            'anneeCourante',
            'anneeSuggestion'
        ));
    }

    public function store(Request $request)
    {
        $buId = session('selected_bu');
        if (! $buId) {
            return redirect()->route('select.bu')->withErrors(['error' => 'Veuillez sélectionner un bus avant d\'accéder à cette page.']);
        }

        $request->validate([
            'annee' => 'required|integer|min:2000|max:2100',
        ]);

        $annee = (int) $request->annee;

        $budget = BuBudgetExcel::firstOrCreate(
            [
                'bu_id' => $buId,
                'annee' => $annee,
            ],
            [
                'statut' => BuBudgetExcel::statutInitialPourAnnee($annee),
            ]
        );

        $budget->syncStatutCalendaire();

        return redirect()->route('bu-budget.show', $budget);
    }

    public function valider(BuBudgetExcel $budget)
    {
        $this->assertBudgetBu($budget);

        if (! auth()->user()->hasPermission('bu-budget.valider')) {
            abort(403, 'Seul le DG (ou un profil autorisé) peut valider le budget.');
        }

        if ($budget->isValide()) {
            return back()->withErrors(['error' => 'Ce budget est déjà validé.']);
        }

        if ($budget->isNonDebute()) {
            return back()->withErrors(['error' => 'Ce budget n\'est pas encore débuté (année future). Attendez le démarrage de l\'année ou ouvrez-le lorsque l\'année est en cours.']);
        }

        if ($budget->revisions()->where('statut', BuBudgetRevision::STATUT_ACCEPTEE)->exists()) {
            return back()->withErrors(['error' => 'Clôturez d\'abord la révision budgétaire en cours.']);
        }

        $budget->update([
            'statut' => BuBudgetExcel::STATUT_VALIDE,
            'valide_at' => now(),
            'valide_par' => auth()->id(),
        ]);

        return redirect()->route('bu-budget.index')->with('success', 'Budget '.$budget->annee.' validé. Les modifications passeront désormais par une révision budgétaire.');
    }

    public function demanderRevision(Request $request, BuBudgetExcel $budget)
    {
        $this->assertBudgetBu($budget);

        if (! auth()->user()->hasPermission('bu-budget.revision.demander')) {
            abort(403, 'Seul le RAF (ou un profil autorisé) peut demander une révision.');
        }

        if (! $budget->isValide()) {
            return back()->withErrors(['error' => 'Seuls les budgets validés nécessitent une révision budgétaire.']);
        }

        if ($budget->revisions()->whereIn('statut', [BuBudgetRevision::STATUT_DEMANDE, BuBudgetRevision::STATUT_ACCEPTEE])->exists()) {
            return back()->withErrors(['error' => 'Une demande ou une révision est déjà en cours pour ce budget.']);
        }

        $data = $request->validate([
            'motif' => 'nullable|string|max:2000',
            'annee' => 'nullable|integer|min:2000|max:2100',
        ]);

        BuBudgetRevision::create([
            'bu_budget_excel_id' => $budget->id,
            'annee' => (int) ($data['annee'] ?? $budget->annee),
            'statut' => BuBudgetRevision::STATUT_DEMANDE,
            'motif' => $data['motif'] ?? null,
            'demande_par' => auth()->id(),
            'demande_at' => now(),
        ]);

        return redirect()->route('bu-budget.index')->with('success', 'Demande de révision budgétaire envoyée au DG.');
    }

    public function accepterRevision(Request $request, BuBudgetRevision $revision)
    {
        $budget = $revision->budget;
        $this->assertBudgetBu($budget);

        if (! auth()->user()->hasPermission('bu-budget.revision.decider')) {
            abort(403, 'Seul le DG (ou un profil autorisé) peut accepter une révision.');
        }

        if (! $revision->isDemande()) {
            return back()->withErrors(['error' => 'Cette demande n\'est plus en attente.']);
        }

        $data = $request->validate([
            'commentaire_decision' => 'nullable|string|max:2000',
        ]);

        $revision->update([
            'statut' => BuBudgetRevision::STATUT_ACCEPTEE,
            'commentaire_decision' => $data['commentaire_decision'] ?? null,
            'decide_par' => auth()->id(),
            'decide_at' => now(),
        ]);

        return redirect()->route('bu-budget.index')->with('success', 'Révision acceptée. Les informations de l\'année '.$revision->annee.' sont disponibles dans la zone de révision pour modification.');
    }

    public function refuserRevision(Request $request, BuBudgetRevision $revision)
    {
        $budget = $revision->budget;
        $this->assertBudgetBu($budget);

        if (! auth()->user()->hasPermission('bu-budget.revision.decider')) {
            abort(403, 'Seul le DG (ou un profil autorisé) peut refuser une révision.');
        }

        if (! $revision->isDemande()) {
            return back()->withErrors(['error' => 'Cette demande n\'est plus en attente.']);
        }

        $data = $request->validate([
            'commentaire_decision' => 'nullable|string|max:2000',
        ]);

        $revision->update([
            'statut' => BuBudgetRevision::STATUT_REFUSEE,
            'commentaire_decision' => $data['commentaire_decision'] ?? null,
            'decide_par' => auth()->id(),
            'decide_at' => now(),
        ]);

        return redirect()->route('bu-budget.index')->with('success', 'Demande de révision refusée.');
    }

    public function cloturerRevision(BuBudgetRevision $revision)
    {
        $budget = $revision->budget;
        $this->assertBudgetBu($budget);

        if (! auth()->user()->hasPermission('bu-budget.revision.cloturer')) {
            abort(403, 'Vous n\'êtes pas autorisé à clôturer cette révision.');
        }

        if (! $revision->isAcceptee()) {
            return back()->withErrors(['error' => 'Aucune révision ouverte à clôturer.']);
        }

        $revision->update([
            'statut' => BuBudgetRevision::STATUT_APPLIQUEE,
            'applique_at' => now(),
        ]);

        // Le budget reste validé : les prochaines mods nécessitent une nouvelle révision.
        if ($budget->isEnCours()) {
            $budget->update([
                'statut' => BuBudgetExcel::STATUT_VALIDE,
                'valide_at' => now(),
                'valide_par' => auth()->id(),
            ]);
        }

        return redirect()->route('bu-budget.index')->with('success', 'Révision clôturée. Le budget '.$budget->annee.' est de nouveau verrouillé (Validé).');
    }

    public function show(Request $request, BuBudgetExcel $budget)
    {
        $buId = session('selected_bu');
        if (! $buId) {
            return redirect()->route('select.bu')->withErrors(['error' => 'Veuillez sélectionner un bus avant d\'accéder à cette page.']);
        }

        if ((int) $budget->bu_id !== (int) $buId) {
            abort(404);
        }

        $budget->syncStatutCalendaire();

        $tab = (string) $request->query('tab', 'hypotheses');

        $rowsBySheet = BuBudgetExcelRow::where('bu_budget_excel_id', $budget->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('sheet')
            ->map(fn ($rows) => $rows->values())
            ->all();

        $calc = $this->calculs($rowsBySheet);
        $seuilCommentaire = (string) BuBudgetExcelValue::where('bu_budget_excel_id', $budget->id)
            ->where('sheet', 'seuil_rentabilite')
            ->where('key', 'commentaire')
            ->value('value_text');
        $calc['seuil_rentabilite']['commentaire'] = $seuilCommentaire;

        $typesTravaux = TypeTravaux::query()->orderBy('nom')->get(['id', 'nom']);

        $hypothesesRows = $rowsBySheet['hypotheses'] ?? collect();
        $editable = $budget->isEditable();
        $revisionAcceptee = $budget->revisionAcceptee;

        return view('bu-budget.show', compact(
            'budget',
            'tab',
            'rowsBySheet',
            'hypothesesRows',
            'calc',
            'seuilCommentaire',
            'typesTravaux',
            'editable',
            'revisionAcceptee'
        ));
    }

    public function saveSeuilCommentaire(Request $request, BuBudgetExcel $budget)
    {
        $this->assertBudgetBu($budget);
        $this->assertBudgetEditable($budget);

        $request->validate([
            'commentaire' => 'nullable|string|max:5000',
        ]);

        BuBudgetExcelValue::updateOrCreate(
            [
                'bu_budget_excel_id' => $budget->id,
                'sheet' => 'seuil_rentabilite',
                'key' => 'commentaire',
            ],
            [
                'value_text' => $request->input('commentaire'),
                'value_decimal' => null,
            ]
        );

        return redirect()->route('bu-budget.show', ['budget' => $budget->id, 'tab' => 'seuil_rentabilite'])->with('success', 'Commentaire enregistré.');
    }

    public function addRow(Request $request, BuBudgetExcel $budget)
    {
        $this->assertBudgetBu($budget);
        $this->assertBudgetEditable($budget);

        $sheet = (string) $request->sheet;
        $this->mergeParsedAmountDecimal($request);

        $rules = [
            'sheet' => 'required|string|max:50',
            'amount_decimal' => 'required|numeric',
            'tab' => 'nullable|string|max:50',
        ];

        if ($sheet === 'hypotheses') {
            $rules['reference'] = ['required', 'string', 'max:255', Rule::exists('type_travaux', 'nom')];
            $rules['parametre'] = 'required|numeric';
        } else {
            $rules['label'] = 'required|string|max:255';
        }

        $request->validate($rules);

        $maxSort = (int) BuBudgetExcelRow::where('bu_budget_excel_id', $budget->id)->where('sheet', $sheet)->max('sort_order');

        $label = $sheet === 'hypotheses'
            ? (string) $request->parametre
            : (string) $request->label;

        BuBudgetExcelRow::create([
            'bu_budget_excel_id' => $budget->id,
            'sheet' => $sheet,
            'reference' => $sheet === 'hypotheses' ? (string) $request->reference : null,
            'parametre' => $sheet === 'hypotheses' ? (string) $request->parametre : $label,
            'label' => $label,
            'amount_decimal' => $request->amount_decimal,
            'sort_order' => $maxSort + 1,
        ]);

        $tab = (string) $request->input('tab', $sheet);

        return redirect()->route('bu-budget.show', ['budget' => $budget->id, 'tab' => $tab])->with('success', 'Ligne ajoutée.');
    }

    public function updateRow(Request $request, BuBudgetExcel $budget, BuBudgetExcelRow $row)
    {
        $this->assertBudgetBu($budget);
        $this->assertBudgetEditable($budget);

        if ($row->bu_budget_excel_id !== $budget->id) {
            abort(404);
        }

        $rules = [
            'amount_decimal' => 'required|numeric',
            'tab' => 'nullable|string|max:50',
        ];

        if ($row->sheet === 'hypotheses') {
            $allowedRefs = $this->typeTravauxNoms();
            $cur = trim((string) $row->reference);
            if ($cur !== '' && ! in_array($cur, $allowedRefs, true)) {
                $allowedRefs[] = $cur;
            }
            $rules['reference'] = ['required', 'string', 'max:255', Rule::in($allowedRefs)];
            $rules['parametre'] = 'required|numeric';
        } else {
            $rules['label'] = 'required|string|max:255';
        }

        $this->mergeParsedAmountDecimal($request);

        $request->validate($rules);

        $row->update([
            'reference' => $row->sheet === 'hypotheses' ? (string) $request->reference : $row->reference,
            'parametre' => $row->sheet === 'hypotheses' ? (string) $request->parametre : (string) $request->label,
            'label' => $row->sheet === 'hypotheses' ? (string) $request->parametre : (string) $request->label,
            'amount_decimal' => $request->amount_decimal,
        ]);

        $tab = (string) $request->input('tab', $row->sheet);

        return redirect()->route('bu-budget.show', ['budget' => $budget->id, 'tab' => $tab])->with('success', 'Ligne mise à jour.');
    }

    public function deleteRow(Request $request, BuBudgetExcel $budget, BuBudgetExcelRow $row)
    {
        $this->assertBudgetBu($budget);
        $this->assertBudgetEditable($budget);

        if ($row->bu_budget_excel_id !== $budget->id) {
            abort(404);
        }

        $tab = (string) $request->input('tab', $row->sheet);

        $row->delete();

        return redirect()->route('bu-budget.show', ['budget' => $budget->id, 'tab' => $tab])->with('success', 'Ligne supprimée.');
    }

    protected function assertBudgetBu(BuBudgetExcel $budget): void
    {
        $buId = session('selected_bu');
        if (! $buId) {
            redirect()->route('select.bu')->withErrors(['error' => 'Veuillez sélectionner un bus avant d\'accéder à cette page.'])->throwResponse();
        }

        if ((int) $budget->bu_id !== (int) $buId) {
            abort(404);
        }
    }

    protected function assertBudgetEditable(BuBudgetExcel $budget): void
    {
        if (! $budget->isEditable()) {
            abort(403, 'Budget validé : toute modification doit passer par une révision budgétaire acceptée par le DG.');
        }
    }

    /**
     * Interprète un montant saisi avec espaces (milliers) et virgule décimale (ex. "1 234 567,50").
     */
    protected function parseBudgetAmountInput(string $value): ?float
    {
        $s = trim($value);
        if ($s === '') {
            return null;
        }
        $s = preg_replace('/[\s\x{00A0}\x{202F}]/u', '', $s);
        if (str_contains($s, ',')) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        }
        if (! is_numeric($s)) {
            return null;
        }

        return (float) $s;
    }

    /**
     * Remplace amount_decimal dans la requête par une valeur numérique exploitable par la validation.
     */
    protected function mergeParsedAmountDecimal(Request $request): void
    {
        if (! $request->has('amount_decimal') || ! $request->filled('amount_decimal')) {
            return;
        }
        $parsed = $this->parseBudgetAmountInput((string) $request->input('amount_decimal'));
        if ($parsed !== null) {
            $request->merge(['amount_decimal' => $parsed]);
        }
    }

    /**
     * @return list<string>
     */
    private function typeTravauxNoms(): array
    {
        return TypeTravaux::query()->orderBy('nom')->pluck('nom')->all();
    }

    private function sumRows(array $rowsBySheet, string $sheet): float
    {
        if (! array_key_exists($sheet, $rowsBySheet)) {
            return 0.0;
        }

        return (float) collect($rowsBySheet[$sheet])->sum('amount_decimal');
    }

    private function calculs(array $rowsBySheet): array
    {
        $caRows = [];
        $hypotheses = $rowsBySheet['hypotheses'] ?? [];
        foreach ($hypotheses as $row) {
            $ref = trim((string) $row->reference);
            if ($ref === '') {
                continue;
            }

            $nombre = (float) $row->parametre;
            $mu = (float) $row->amount_decimal;

            $caRows[] = [
                'type_travaux' => $ref,
                'nombre' => $nombre,
                'montant_unitaire' => $mu,
                'montant_annuel' => $nombre * $mu,
            ];
        }
        usort($caRows, fn ($a, $b) => strcmp((string) $a['type_travaux'], (string) $b['type_travaux']));

        $totalCa = array_reduce($caRows, fn ($carry, $r) => $carry + (float) $r['montant_annuel'], 0.0);

        $totalCoutChantiers = $this->sumRows($rowsBySheet, 'cout_chantiers');
        $totalCoutVentes = $this->sumRows($rowsBySheet, 'cout_ventes');
        $totalChargesFixes = $this->sumRows($rowsBySheet, 'charges_fixes');
        $totalInvestDepart = $this->sumRows($rowsBySheet, 'investissements_depart');
        $totalFinancement = $this->sumRows($rowsBySheet, 'plan_financement_initial');

        $resultatNet = $totalCa - $totalCoutChantiers - $totalChargesFixes;

        $tauxMarge = 0.0;
        if ($totalCa > 0) {
            $tauxMarge = ($totalCa - $totalCoutChantiers) / $totalCa;
        }

        $seuilRentabilite = 0.0;
        if ($tauxMarge > 0) {
            $seuilRentabilite = $totalChargesFixes / $tauxMarge;
        }

        return [
            'ca' => [
                'rows' => $caRows,
                'total' => $totalCa,
            ],
            'totaux' => [
                'cout_chantiers' => $totalCoutChantiers,
                'cout_ventes' => $totalCoutVentes,
                'charges_fixes' => $totalChargesFixes,
                'investissements_depart' => $totalInvestDepart,
                'financement_initial' => $totalFinancement,
            ],
            'resultat_previsionnel' => [
                'ca_total' => $totalCa,
                'cout_chantiers' => $totalCoutChantiers,
                'charges_fixes' => $totalChargesFixes,
                'cout_ventes' => $totalCoutVentes,
                'resultat_net' => $resultatNet,
            ],
            'seuil_rentabilite' => [
                'charges_fixes' => $totalChargesFixes,
                'taux_marge' => $tauxMarge,
                'seuil' => $seuilRentabilite,
                'commentaire' => '',
            ],
            'plan_financement_initial' => [
                'total' => $totalFinancement,
                'ecart_vs_invest' => $totalFinancement - $totalInvestDepart,
            ],
        ];
    }
}

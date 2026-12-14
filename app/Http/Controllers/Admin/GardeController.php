<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use App\Support\SheetReader;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/** Planning des gardes par mois : brouillon, puis publié dans les applications ; modifications en cours de mois avec motif. */
class GardeController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $today = now();
        $months = collect([-1, 0, 1])->mapWithKeys(fn ($i) => [$k = $today->copy()->startOfMonth()->addMonths($i)->format('Y-m') => $this->api->get("garde/{$k}")['data']]);
        [$previous, $current, $next] = $months->keys()->all();
        $selected = $months->has($request->query('mois')) && $request->query('mois') !== $previous ? $request->query('mois') : $current;

        // Semaine en cours : elle peut avoir commencé un samedi du mois précédent.
        $week = $months->flatMap(fn ($m) => $m['status'] === 'published' ? $m['weeks'] : [])
            ->first(fn ($w) => $w['started'] && ! $w['ended']);

        return view('garde.index', [
            'months' => $months,
            'previous' => $previous,
            'current' => $current,
            'next' => $next,
            'selected' => $selected,
            'planning' => $months[$selected],
            'week' => $week,
            'manual' => $request->boolean('saisie'),
            'label' => fn (string $m) => ucfirst(Carbon::createFromFormat('!Y-m', $m)->locale('fr')->isoFormat('MMMM YYYY')),
            'pharmacies' => auth('admin')->user()->canWrite('garde') ? collect($this->api->all('pharmacies', ['status' => 'active']))->sortBy('name')->values() : collect(),
            'alert' => $months[$next]['status'] !== 'published' && $today->day >= 20,
        ]);
    }

    /** Ajoute ou retire une officine d'une semaine (la semaine entière est renvoyée à l'API). */
    public function save(Request $request, string $month)
    {
        $data = $request->validate([
            'week' => ['required', 'date_format:Y-m-d'],
            'codes' => ['array'],
            'codes.*' => ['string', 'max:20'],
            'add' => ['nullable', 'string', 'max:20'],
            'remove' => ['nullable', 'string', 'max:20'],
        ]);
        $codes = collect($data['codes'] ?? [])->push($data['add'] ?? null)->filter()->reject(fn ($c) => $c === ($data['remove'] ?? null))->unique()->values();
        $this->api->put("garde/{$month}", ['weeks' => [$data['week'] => $codes->all()]]);

        return redirect()->route('admin.garde.index', ['mois' => $month])->with('status', isset($data['add']) ? 'Officine ajoutée à la semaine.' : 'Officine retirée de la semaine.');
    }

    /** Remplacement en cours de mois : motif obligatoire, l'officine ajoutée est notifiée. */
    public function replace(Request $request, string $month)
    {
        $data = $request->validate([
            'week' => ['required', 'date_format:Y-m-d'],
            'from' => ['nullable', 'string', 'max:20'],
            'to' => ['required', 'string', 'max:20', 'different:from'],
            'reason' => ['required', 'string', 'min:5', 'max:200'],
        ], [], ['from' => 'officine remplacée', 'to' => 'remplaçante', 'reason' => 'motif']);
        $week = collect($this->api->get("garde/{$month}")['data']['weeks'])->first(fn ($w) => Carbon::parse($w['starts_at'])->setTimezone(config('app.timezone'))->toDateString() === $data['week']);
        if (! $week) {
            throw ValidationException::withMessages(['week' => 'Cette semaine ne fait pas partie du planning.']);
        }
        $codes = collect($week['pharmacies'])->pluck('code')->reject(fn ($c) => $c === $data['from'])->push($data['to'])->unique()->values();
        $this->api->put("garde/{$month}", ['weeks' => [$data['week'] => $codes->all()], 'reason' => $data['reason']]);

        return redirect()->route('admin.garde.index', ['mois' => $month])->with('status', 'Modification enregistrée : les officines concernées sont notifiées.');
    }

    /**
     * Fichier de l'association, Excel (.xlsx) ou CSV : une ligne par garde, avec une date (AAAA-MM-JJ ou JJ/MM/AAAA) et un code d'officine (OFF-0000).
     * Chaque date est rattachée à la semaine de garde (du samedi 8 h) qui la contient.
     */
    public function import(Request $request, string $month)
    {
        $request->validate(['file' => ['required', 'file', 'max:4096', 'extensions:csv,txt,xlsx']], ['file.extensions' => 'Envoyez un fichier Excel (.xlsx) ou CSV.']);
        $weeks = [];
        $skipped = 0;
        foreach (SheetReader::rows($request->file('file')) as $cells) {
            $code = collect($cells)->map(fn ($c) => strtoupper($c))->first(fn ($c) => preg_match('/^OFF-\d{4}$/', $c));
            $day = collect($cells)->map(fn ($c) => SheetReader::date($c))->filter()->first();
            if (! $code || ! $day) {
                $skipped++;

                continue;
            }
            $saturday = $day->isSaturday() ? $day : $day->copy()->previous(Carbon::SATURDAY);
            if ($saturday->format('Y-m') !== $month) {
                $skipped++;

                continue;
            }
            $weeks[$saturday->toDateString()][] = $code;
        }
        if (! $weeks) {
            throw ValidationException::withMessages(['file' => 'Aucune garde de '.Carbon::createFromFormat('!Y-m', $month)->locale('fr')->isoFormat('MMMM YYYY').' trouvée : chaque ligne doit porter une date et un code OFF-0000.']);
        }
        $this->api->put("garde/{$month}", ['weeks' => array_map(fn ($c) => array_values(array_unique($c)), $weeks)]);

        return redirect()->route('admin.garde.index', ['mois' => $month])->with('status', 'Fichier importé : '.count($weeks).' semaine(s) en brouillon'.($skipped ? ", {$skipped} ligne(s) ignorée(s)" : '').'. Vérifiez puis publiez.');
    }

    public function publish(string $month)
    {
        $this->api->post("garde/{$month}/publish");

        return redirect()->route('admin.garde.index', ['mois' => $month])->with('status', 'Planning publié : visible dans les applications. Les pharmacies de garde sont notifiées.');
    }
}

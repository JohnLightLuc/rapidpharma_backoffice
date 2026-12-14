<?php

namespace App\Http\Controllers\Admin;

use App\Api\Dashboard;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public const PERIODS = ['jour' => 'Aujourd’hui', '7j' => '7 jours', 'mois' => 'Mois en cours', '30j' => '30 jours'];

    /** Icône, fond, couleur et écran de chaque alerte « À traiter ». */
    private const ALERTS = [
        'applications' => ['verified_user', 'warn', 'admin.kyc.index'],
        'garde' => ['calendar_month', 'bad', 'admin.garde.index'],
        'tickets' => ['support_agent', 'warn', 'admin.tickets.index'],
        'contact_messages' => ['mail', 'info', 'admin.contact-messages.index'],
        'organismes' => ['shield_person', 'info', 'admin.organismes.index'],
        'boxes' => ['recycling', 'bad', 'admin.boxes.index'],
        'cabinet' => ['medication', 'bad', 'admin.sante.index'],
        'articles' => ['flag', 'bad', 'admin.content.index'],
        'searches' => ['manage_search', 'warn', 'admin.searches.index'],
        'pharmacies' => ['local_pharmacy', 'bad', 'admin.pharmacies.index'],
    ];

    public function index(Request $request, Dashboard $dashboard)
    {
        $period = array_key_exists($request->query('period'), self::PERIODS) ? $request->query('period') : '7j';
        $data = $dashboard->fetch($period);

        return view('dashboard', [
            'period' => $period,
            'periods' => self::PERIODS,
            'k' => $data['kpis'] ?? null,
            'series' => $this->series($data['series'] ?? [], $period),
            'zones' => $data['zones'] ?? [],
            'revenue' => $data['revenue'] ?? [],
            'relances' => $data['relances'] ?? null,
            'alerts' => collect($data['alerts'])->filter(fn (array $a) => $a['count'] > 0)
                ->map(fn (array $a) => ['title' => $this->alertTitle($a)] + $a + array_combine(['icon', 'tone', 'route'], self::ALERTS[$a['key']] ?? ['notifications', 'mute', 'admin.dashboard']))
                ->values()->all(),
            'latest' => $data['latest_searches'],
        ]);
    }

    private function alertTitle(array $a): string
    {
        $n = $a['count'];
        $s = $n > 1 ? 's' : '';

        return match ($a['key']) {
            'applications' => "{$n} dossier{$s} KYC à examiner",
            'garde' => 'Planning de garde de '.$a['hint'].' non publié',
            'tickets' => "{$n} ticket{$s} non assigné{$s}",
            'contact_messages' => "{$n} message{$s} du site non traité{$s}",
            'organismes' => "{$n} organisme{$s} à valider",
            'boxes' => "{$n} box à vider",
            'cabinet' => 'Médicaments périmés dans les boîtes à pharmacie',
            'articles' => "{$n} article{$s} signalé{$s}",
            'searches' => "{$n} recherche{$s} sans réponse",
            'pharmacies' => "{$n} officine{$s} à relancer",
            default => "{$n} · {$a['label']}",
        };
    }

    /** Chiffres de la période en CSV : agrégats seulement, aucune donnée personnelle. */
    public function export(Request $request, Dashboard $dashboard)
    {
        $period = array_key_exists($request->query('period'), self::PERIODS) ? $request->query('period') : '7j';
        $data = $dashboard->fetch($period);
        $rows = [['Période', self::PERIODS[$period]]];
        foreach ($data['kpis'] ?? [] as $key => $value) {
            $rows[] = ['Indicateur', $key, $value];
        }
        foreach ($data['series'] ?? [] as $p) {
            $rows[] = ['Requêtes', $p['at'], $p['total'], $p['unanswered']];
        }
        foreach ($data['zones'] ?? [] as $z) {
            $rows[] = ['Zone', $z['name'], $z['requests'], $z['answered'], $z['rate'], $z['median_seconds'], $z['pharmacies']];
        }
        foreach ($data['revenue'] ?? [] as $r) {
            $rows[] = ['Recettes', $r['label'], $r['amount'], $r['count']];
        }

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
        }, 'rapidpharma-tableau-de-bord-'.$period.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Barres du graphique : hauteurs relatives, libellés d'axe et info-bulle. */
    private function series(array $points, string $period): array
    {
        $hourly = $period === 'jour';
        $max = max(1, ...array_column($points, 'total')) * 1.08;
        $n = count($points);

        return array_map(function (array $p, int $i) use ($hourly, $max, $n) {
            $at = Carbon::parse($p['at'])->locale('fr');
            $with = $p['total'] - $p['unanswered'];

            return $p + [
                'with' => $with,
                'h1' => round($with / $max * 150, 1),
                'h2' => round($p['unanswered'] / $max * 150, 1),
                'label' => $hourly ? ($i % 2 === 0 || $i === $n - 1 ? $at->hour.' h' : '') : ($n <= 14 || $i % 3 === ($n - 1) % 3 || $i === $n - 1 ? (string) $at->day : ''),
                'date' => $hourly ? 'Aujourd’hui · '.$at->hour.' h – '.($at->hour + 1).' h'.($i === $n - 1 ? ' (en cours)' : '') : ucfirst($at->isoFormat('ddd D MMM YYYY')),
                'rate' => $p['total'] ? round($with / $p['total'] * 100).' %' : '—',
                'edge' => $i < 2 ? 'l' : ($i > $n - 3 ? 'r' : ''),
            ];
        }, $points, array_keys($points));
    }
}

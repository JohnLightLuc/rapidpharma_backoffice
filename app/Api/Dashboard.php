<?php

namespace App\Api;

use Illuminate\Support\Facades\Cache;

/** Tableau de bord, et pastilles du menu qui en reprennent les alertes. */
class Dashboard
{
    private const BADGES_TTL = 60;

    public function __construct(private ApiClient $api) {}

    /** @param  string  $period  jour, 7j, mois ou 30j */
    public function fetch(string $period = '7j'): array
    {
        $data = $this->api->get('dashboard', ['period' => $period])['data'];
        Cache::put($this->key(), $this->counts($data), self::BADGES_TTL);

        return $data;
    }

    /** @return array<string, int> Nombre à traiter par alerte. Vide si l'API ne répond pas : le menu s'affiche quand même. */
    public function badges(): array
    {
        return Cache::get($this->key()) ?? rescue(fn () => $this->counts($this->fetch()), [], false);
    }

    /**
     * Panneau des notifications : une entrée par alerte du tableau de bord, la plus chargée en tête.
     *
     * @return array{unread: int, items: list<array{title: string, sub: ?string, icon: string, tone: string, url: string, count: int}>}
     */
    public function notifications(): array
    {
        $items = collect($this->badges())
            ->filter(fn (int $n, string $key) => isset(self::ALERTS[$key]))
            ->map(function (int $n, string $key) {
                [$label, $icon, $tone, $route] = self::ALERTS[$key];

                return ['title' => $n ? "{$n} ".$label : 'Aucun élément : '.$label, 'sub' => $n ? null : 'Tout est à jour', 'icon' => $icon, 'tone' => $n ? $tone : 'mute', 'url' => route($route), 'count' => $n];
            })
            ->sortByDesc('count')->values()->all();

        return ['unread' => collect($items)->where('count', '>', 0)->count(), 'items' => $items];
    }

    /** Libellé, icône, ton et écran de chaque alerte de l'API. */
    public const ALERTS = [
        'applications' => ['inscription(s) à valider', 'verified_user', 'warn', 'admin.kyc.index'],
        'tickets' => ['ticket(s) non assigné(s)', 'support_agent', 'warn', 'admin.tickets.index'],
        'contact_messages' => ['message(s) du site non traité(s)', 'mail', 'info', 'admin.contact-messages.index'],
        'boxes' => ['box à vider', 'recycling', 'bad', 'admin.boxes.index'],
        'garde' => ['planning de garde à publier', 'calendar_month', 'bad', 'admin.garde.index'],
        'organismes' => ['organisme(s) à valider', 'shield_person', 'info', 'admin.organismes.index'],
        'cabinet' => ['médicament(s) périmé(s) dans les boîtes à pharmacie', 'medication', 'bad', 'admin.sante.index'],
        'articles' => ['article(s) signalé(s)', 'flag', 'bad', 'admin.content.index'],
        'searches' => ['recherche(s) sans réponse', 'manage_search', 'warn', 'admin.searches.index'],
        'pharmacies' => ['pharmacie(s) à relancer', 'local_pharmacy', 'bad', 'admin.pharmacies.index'],
    ];

    /** À appeler après une action qui change un nombre à traiter. */
    public function forgetBadges(): void
    {
        Cache::forget($this->key());
    }

    private function counts(array $data): array
    {
        return array_column($data['alerts'], 'count', 'key');
    }

    private function key(): string
    {
        return 'badges:'.auth('admin')->id();
    }
}

<?php

namespace App\Api;

use Illuminate\Support\Facades\Cache;

/** Tableau de bord, et pastilles du menu qui en reprennent les alertes. */
class Dashboard
{
    private const BADGES_TTL = 60;

    public function __construct(private ApiClient $api) {}

    public function fetch(): array
    {
        $data = $this->api->get('dashboard')['data'];
        Cache::put($this->key(), $this->counts($data), self::BADGES_TTL);

        return $data;
    }

    /** @return array<string, int> Nombre à traiter par alerte. Vide si l'API ne répond pas : le menu s'affiche quand même. */
    public function badges(): array
    {
        return Cache::get($this->key()) ?? rescue(fn () => $this->counts($this->fetch()), [], false);
    }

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

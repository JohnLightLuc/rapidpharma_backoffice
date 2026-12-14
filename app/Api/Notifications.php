<?php

namespace App\Api;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/** Cloche du haut de page : les notifications de l'administrateur connecté, lues ou non par lui seul. */
class Notifications
{
    private const TTL = 30;

    /** Catégorie de l'API : icône, fond, couleur (maquette). */
    public const CATEGORIES = [
        'kyc' => ['verified_user', '#FDF0DE', '#9A5300'],
        'pharma' => ['local_pharmacy', '#FBE6E4', '#A8322A'],
        'garde' => ['calendar_month', '#FBE6E4', '#A8322A'],
        'orgs' => ['shield_person', '#E5EEFB', '#2F5C9E'],
        'recl' => ['support_agent', '#FDF0DE', '#9A5300'],
        'content' => ['flag', '#FBE6E4', '#A8322A'],
        'pay' => ['account_balance_wallet', '#E5EEFB', '#2F5C9E'],
        'treso' => ['account_balance', '#E3F4EF', '#0A6B5A'],
    ];

    public const TABS = ['all' => 'Toutes', 'unread' => 'Non lues', 'off' => 'Officines', 'sup' => 'Support', 'fin' => 'Finances'];

    public function __construct(private ApiClient $api) {}

    /**
     * Les 20 plus récentes, groupées en « Aujourd'hui » et « Plus tôt ». Vide si l'API ne répond pas : la page s'affiche quand même.
     *
     * @return array{unread: int, counts: array<string, int>, groups: array<string, list<array>>}
     */
    public function latest(): array
    {
        $data = Cache::remember($this->key(), self::TTL, fn () => rescue(fn () => $this->api->get('notifications'), null, false));
        if (! $data) {
            Cache::forget($this->key());

            return ['unread' => 0, 'counts' => array_fill_keys(array_keys(self::TABS), 0), 'groups' => []];
        }
        $items = collect($data['data'])->map(fn (array $n) => $n + [
            'icon' => self::CATEGORIES[$n['category']] ?? ['notifications', '#F2F6F5', '#0A4A40'],
            'when' => self::when($n['created_at']),
        ]);

        return [
            'unread' => (int) ($data['counts']['unread'] ?? 0),
            'counts' => $data['counts'],
            'groups' => array_filter(['Aujourd’hui' => $items->where('today', true)->values()->all(), 'Plus tôt' => $items->where('today', false)->values()->all()]),
        ];
    }

    /** Marque la notification lue et donne l'écran à ouvrir. */
    public function open(string $id): string
    {
        $n = $this->api->post("notifications/{$id}/read")['data'];
        Cache::forget($this->key());

        return self::url($n['link'] ?? []);
    }

    public function readAll(): int
    {
        $marked = (int) ($this->api->post('notifications/read')['data']['marked'] ?? 0);
        Cache::forget($this->key());

        return $marked;
    }

    public function forget(): void
    {
        Cache::forget($this->key());
    }

    /** Écran du back office pour un lien de notification de l'API. */
    public static function url(array $link): string
    {
        $ref = $link['ref'] ?? null;

        return match ($link['screen'] ?? null) {
            'kyc' => $ref ? route('admin.kyc.show', $ref) : route('admin.kyc.index'),
            'pharmacies' => $ref ? route('admin.pharmacies.show', $ref) : route('admin.pharmacies.index'),
            'garde' => route('admin.garde.index', $ref ? ['mois' => $ref] : []),
            'organismes' => route('admin.organismes.index'),
            'tickets' => $ref ? route('admin.tickets.index', ['t' => $ref]) : route('admin.tickets.index'),
            'contact-messages' => $ref ? route('admin.contact-messages.show', $ref) : route('admin.contact-messages.index'),
            'content' => route('admin.content.index'),
            'payments' => route('admin.payments.index'),
            'treasury' => route('admin.treasury.index'),
            default => route('admin.dashboard'),
        };
    }

    private static function when(string $at): string
    {
        $at = Carbon::parse($at)->setTimezone(config('app.timezone'))->locale('fr');
        $minutes = (int) $at->diffInMinutes(now(), true);

        return match (true) {
            $minutes < 1 => 'À l’instant',
            $minutes < 60 => "Il y a {$minutes} min",
            $at->isToday() => $at->format('H:i'),
            $at->isYesterday() => 'Hier · '.$at->format('H:i'),
            default => $at->isoFormat('D MMM · HH:mm'),
        };
    }

    private function key(): string
    {
        return 'notifications:'.auth('admin')->id();
    }
}

# RapidPharma · Back office d'administration

Application web Laravel destinée à l'équipe RapidPharma (SKATCHI SARL) pour piloter l'ensemble du système : officines, patients, recherches, box de collecte, finances, support et configuration.

## Stack

- PHP 8.2+, Laravel 11
- MySQL 8 / MariaDB 10.6
- Blade + CSS natif (charte RapidPharma, police Poppins, icônes Material Symbols Rounded)
- Leaflet pour la cartographie des box
- Données et connexion fournies par l'API RapidPharma (`rapidpharma_backend`)

## Installation

```bash
git clone <repo> rapidpharma-admin && cd rapidpharma-admin
composer install
cp .env.example .env
php artisan key:generate
# Renseigner API_URL dans .env
php artisan migrate
php artisan serve --port=8001
```

L'API doit tourner sur `API_URL` (par défaut `http://localhost:8000/api/v1`). Les comptes sont ceux de l'API : `super@example.test` et `support@example.test` après son `db:seed` en local. Avec `MAIL_MAILER=log`, le code de connexion est écrit dans le `storage/logs/laravel.log` de l'API.

## Raccordement à l'API

- `app/Api/ApiClient.php` est le seul point d'appel. Le jeton est gardé chiffré dans la session, jamais envoyé au navigateur.
- Le compte et ses droits sont relus dans l'API à chaque page : un changement de rôle ou une désactivation agit tout de suite.
- Une connexion dure 12 h au plus (réglage de l'API).
- Sur l'API, `TRUSTED_PROXIES` doit contenir l'adresse IP du back office. Sans cela, le journal d'audit enregistre l'adresse du serveur à la place de celle de l'administrateur, et tous partagent la même limite d'envoi de codes.

Tous les écrans passent par l'API : le back office n'a aucune donnée métier en base. Sa propre base ne sert qu'aux sessions et au cache, s'ils y sont rangés (`SESSION_DRIVER`, `CACHE_STORE`).

### Essai rapide sans MySQL

Dans `.env`, mettre `DB_CONNECTION=sqlite` et supprimer les autres lignes `DB_*`, puis `touch database/database.sqlite` et `php artisan migrate`.

## Tests

```bash
composer test                              # toute la suite
php artisan test --filter=AuthTest         # une classe
```

L'API est simulée (`tests/TestCase.php`) : un appel non prévu fait échouer le test. Les noms de test reprennent les identifiants `RG-xx` de [docs/01-regles-metier.md](docs/01-regles-metier.md).

## Arborescence

| Dossier | Contenu |
|---|---|
| `app/Api` | Client de l'API, compte connecté, tableau de bord |
| `app/Http/Controllers/Admin` | Contrôleurs par module |
| `app/Http/Middleware` | Contrôle d'accès par rôle |
| `database/migrations` | Sessions et cache |
| `config/navigation.php` | Menu ; les droits de chaque compte viennent de l'API |
| `config/roles.php` | Copie des rôles de l'API, pour les libellés et les tests |
| `resources/views` | Gabarits Blade |
| `public/assets` | Logo, symbole, CSS, JS |
| `docs/` | Règles métier, architectures, navigation, charte graphique |

## Documentation

- [Vue d'ensemble de la solution](docs/00-vue-ensemble.md)
- [Règles métier](docs/01-regles-metier.md)
- [Architecture fonctionnelle](docs/02-architecture-fonctionnelle.md)
- [Architecture de navigation](docs/03-architecture-navigation.md)
- [Rôles et accès](docs/04-roles-acces.md)
- [Charte graphique](docs/05-charte-graphique.md)
- [Modèle de données](docs/06-modele-donnees.md)

## Maquette de référence

Le prototype interactif `maquette/Interface d'administration.html` (à joindre) sert de référence visuelle et fonctionnelle pour chaque écran.

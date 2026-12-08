# RapidPharma · Back office d'administration

Application web Laravel destinée à l'équipe RapidPharma (SKATCHI SARL) pour piloter l'ensemble du système : officines, patients, recherches, box de collecte, finances, support et configuration.

## Stack

- PHP 8.2+, Laravel 11
- MySQL 8 / MariaDB 10.6
- Blade + CSS natif (charte RapidPharma, police Poppins, icônes Material Symbols Rounded)
- Leaflet pour la cartographie des box
- Authentification par e-mail + code OTP (6 chiffres, 10 min, 3 essais → blocage 15 min)

## Installation

```bash
git clone <repo> rapidpharma-admin && cd rapidpharma-admin
composer install
cp .env.example .env
php artisan key:generate
# Renseigner DB_*, MAIL_*, SMS_* dans .env
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Compte de démonstration créé par le seeder : `aicha.koffi@rapidpharma.ci` (Super-administratrice). En environnement `local`, le code OTP est écrit dans `storage/logs/laravel.log`.

### Essai rapide sans MySQL

Dans `.env`, mettre `DB_CONNECTION=sqlite` et supprimer les autres lignes `DB_*`, puis :

```bash
touch database/database.sqlite
php artisan migrate
php artisan db:seed --class=DemoSeeder
php artisan serve
```

`DemoSeeder` ajoute aux comptes et officines de base des données fictives pour chaque écran (clients, recherches, tickets, KYC, paiements…). Il refuse de s'exécuter en production.

Les autres comptes permettent d'essayer chaque rôle : `yves.brou@` (support), `fanta.sylla@` (référentiels), `serge.aka@` (finances), `olivier.kpan@rapidpharma.ci` (lecture).

## Tests

```bash
composer test                              # toute la suite
php artisan test --filter=AuthTest         # une classe
```

Les tests utilisent une base SQLite en mémoire (extension `pdo_sqlite`) et ne touchent jamais à la base de développement. Les noms de test reprennent les identifiants `RG-xx` de [docs/01-regles-metier.md](docs/01-regles-metier.md).

## Arborescence

| Dossier | Contenu |
|---|---|
| `app/Http/Controllers/Admin` | Contrôleurs par module |
| `app/Models` | Modèles Eloquent |
| `app/Services` | OTP, recrédit, synchronisation officine |
| `app/Http/Middleware` | Contrôle d'accès par rôle |
| `database/migrations` | Schéma complet |
| `database/seeders` | Rôles, administrateurs, données pilote |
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

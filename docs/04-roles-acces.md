# Rôles et accès

Légende : **M** = modification · **L** = lecture · — = aucun accès (module masqué).

| Module | Super-admin | Support patients | Référentiels & KYC | Finances | Pharmacien référent | Prestataire technique |
|---|---|---|---|---|---|---|
| Tableau de bord | M | L | L | L | L | L |
| Inscriptions (KYC) | M | — | M | — | L | — |
| Pharmacies | M | — | M | — | L | — |
| Box de collecte | M | — | M | — | L | — |
| Tour de garde | M | — | M | — | L | — |
| Assurances & bons | M | — | M | — | L | — |
| Clients | M | M | — | — | L | — |
| Recherches | M | M | L | — | L | — |
| Abonnements | M | L | — | L | L | — |
| Santé | M | L | — | — | L | — |
| Trésorerie | M | — | — | M | — | — |
| Paiements | M | — | — | M | — | — |
| Tarification | M | — | — | M | — | — |
| Tickets de support | M | M | — | — | L | — |
| Modération | M | L | — | — | L | — |
| Paramètres de recherche | M | — | — | — | — | M |
| Administrateurs & journal | M | — | — | — | — | L |

La matrice est définie dans `config/roles.php` et appliquée par le middleware `access:{module},{r|w}`.

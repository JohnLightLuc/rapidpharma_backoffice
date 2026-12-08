# Charte graphique RapidPharma

## Logo

| Fichier | Usage |
|---|---|
| `charte/logo-horizontal.png` | En-têtes, écran de connexion (version blanche sur fond vert via filtre) |
| `charte/symbole.png` | Favicon, menu latéral, icône d'application |

Zone de protection : la hauteur du symbole tout autour. Taille minimale : 24 px (symbole), 120 px de large (logo horizontal). Ne pas déformer, recolorer ni ajouter d'ombre.

## Couleurs

| Rôle | Nom | Hex |
|---|---|---|
| Primaire foncée (menu, titres) | Vert profond | `#0A4A40` |
| Primaire (boutons, liens) | Vert RapidPharma | `#0B7A68` |
| Accent | Vert vif | `#1BA38A` |
| Fond accent clair | Vert brume | `#E3F2EE` |
| Fond de sélection | Vert très clair | `#F2F8F6` |
| Texte | Encre | `#14292F` |
| Texte secondaire | Gris ardoise | `#55676C` |
| Bordures | Ligne | `#E4EAE8` |
| Fond d'application | Gris clair | `#F4F7F6` |
| Alerte / attente | Ambre `#9A5300` sur `#FDF0DE` | |
| Erreur / danger | Rouge `#A8322A` sur `#FBE6E4` | |
| Information | Bleu `#2F5C9E` sur `#E5EEFB` | |

Contraste : tout texte respecte 4,5:1 sur son fond.

## Typographie

**Poppins** (Google Fonts), graisses 400, 500, 600.

| Usage | Taille / graisse |
|---|---|
| Titre d'écran | 18–24 px / 600 |
| Titre de carte | 16 px / 600 |
| Corps | 13–14 px / 400 |
| Libellés, méta | 11–12.5 px / 500 |
| Chiffres clés | 22 px / 600 |

## Iconographie et pictogrammes

**Material Symbols Rounded** (Google Fonts), 18–24 px, couleur héritée ou vert `#0B7A68`.

| Concept | Icône |
|---|---|
| Tableau de bord | `space_dashboard` |
| Inscriptions | `verified_user` |
| Pharmacie | `local_pharmacy` |
| Box de collecte | `recycling` |
| Tour de garde | `calendar_month` |
| Assurances | `shield_person` |
| Clients | `group` / `person` |
| Recherches | `manage_search` |
| Abonnements | `card_membership` |
| Santé | `health_and_safety` |
| Trésorerie | `account_balance` |
| Paiements / wallet | `account_balance_wallet` |
| Tarification | `sell` |
| Support | `support_agent` |
| Contenus | `article` |
| Paramètres | `tune` |
| Administrateurs | `admin_panel_settings` |
| Recrédit | `replay` |
| Note interne | `lock` |
| Prendre en charge | `front_hand` |
| Clôturer | `task_alt` |
| QR code | `qr_code_2` / `qr_code_scanner` |
| Menu | `menu` |

## Composants

- **Rayons** : 10 px (boutons, champs), 16 px (KPI), 20 px (cartes).
- **Boutons** : 40 px de haut ; primaire plein vert, secondaire contour gris, danger contour rouge. Désactivé : opacité 45 %.
- **Statuts** : pastilles arrondies 24 px, fond clair + texte foncé de la même teinte.
- **Jauges** : 8 px, vert, ambre ≥ 85 %, rouge à 100 %.
- **Espacements** : multiples de 4 px ; 12–18 px entre cartes, 28 px de marge de page.

Les variables CSS sont dans `public/assets/css/admin.css` (`--rp-*`).

## Ton éditorial

Français, vouvoiement, phrases courtes, verbes d'action sur les boutons (« Valider l'officine », « Recréditer 100 F »). Montants en F CFA avec espace des milliers (`1 250 F`). Dates au format `13 nov. · 09:12`.

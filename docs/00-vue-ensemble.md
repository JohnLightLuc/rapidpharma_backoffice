# RapidPharma · Vue d'ensemble de la solution

RapidPharma met en relation les patients d'Abidjan avec les officines proches pour trouver un médicament, le faire mettre de côté et le retirer. Éditeur : **SKATCHI SARL**.

## Les 4 applications

| Application | Utilisateurs | Support | Repo |
|---|---|---|---|
| **RapidPharma Client** | Patients | Mobile (iOS / Android) | `rapidpharma-client` |
| **RapidPharma Pharmacie** | Titulaire et assistants d'officine | Mobile | `rapidpharma-pharmacie-mobile` |
| **RapidPharma Pharmacie Web** | Titulaire et assistants d'officine | Navigateur (comptoir) | `rapidpharma-pharmacie-web` |
| **Back office d'administration** | Équipe RapidPharma | Navigateur | `rapidpharma-admin` (ce repo) |

Les comptes **mobile et web d'une même pharmacie sont un seul compte** : mêmes identifiants, mêmes données (requêtes, mises de côté, box, prises en charge, équipe), synchronisées en temps réel.

## Flux principaux

```
 PATIENT                     OFFICINE (mobile/web)              BACK OFFICE
 ───────                     ─────────────────────              ───────────
                             Génère un code de recherche
 ◄──── code remis au comptoir ou par notification (n° tél / ID RP-xxxxx)
 Saisit le code + produits
 (ordonnance, photo, liste)
 ───── diffusion aux officines dans le rayon ─────►
                             Répond : dispo, partiel, prix
 ◄──── réponses comparées
 Réserve UNE offre (frais fixe 100 F)
 ───── demande de mise de côté ─────►
                             Confirme, prépare
 Retire au comptoir (code retrait, paie le total)
                                                               Recrédit si 0 réponse
                                                               Tickets, KYC, box…
 Scanne le QR d'une box ───► dépôt de médicaments périmés tracé ─► niveau de remplissage
```

## Glossaire

- **Code de recherche** : code à 6 caractères (ex. `K7P 42Q`) délivré par une officine, valable 24 h, à usage unique. Donne droit à une recherche.
- **Recherche** : demande diffusée aux officines du rayon choisi. Coûte 100 F (gratuite avec abonnement).
- **Réponse** : proposition d'une officine (tout disponible, partiel, indisponible) avec prix.
- **Réservation / mise de côté** : demande à une officine de garder les produits. Frais fixe non remboursable.
- **Box de collecte** : conteneur placé dans une officine pour déposer les médicaments périmés. Identifiée par un code `BX-xxxx` et un QR code.
- **Prise en charge** : assurance, mutuelle, gestionnaire ou bon accepté par une officine.
- **ID client** : identifiant public `RP-xxxxx` affiché dans le compte du patient.
- **Ticket** : demande de support ouverte par un client ou une officine.

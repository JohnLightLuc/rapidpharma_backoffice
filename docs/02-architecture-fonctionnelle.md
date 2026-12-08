# Architecture fonctionnelle · Back office

## 1. Positionnement

```
┌───────────────────┐   ┌────────────────────────┐   ┌────────────────────────┐
│ App Client mobile │   │ App Pharmacie mobile   │   │ Pharmacie Web          │
└─────────┬─────────┘   └───────────┬────────────┘   └───────────┬────────────┘
          │                         └──────── même compte ───────┘
          ▼                                     ▼
   ┌──────────────────────── API RapidPharma (Laravel) ─────────────────────┐
   │ Recherches · Réservations · Box · Prises en charge · Paiements · Push  │
   └──────────────────────────────────┬─────────────────────────────────────┘
                                      │ base de données commune
   ┌──────────────────────────────────┴─────────────────────────────────────┐
   │                  BACK OFFICE D'ADMINISTRATION (ce repo)                │
   └────────────────────────────────────────────────────────────────────────┘
          ▲ Mobile money (Orange, MTN, Moov, Wave) · E-mail / SMS · Cartographie
```

## 2. Domaines fonctionnels

| Domaine | Modules | Entités | Règles |
|---|---|---|---|
| Accès & sécurité | Connexion, Administrateurs, Journal | Admin, AdminOtp, AuditLog | RG-01 à RG-15 |
| Officines | KYC, Pharmacies, Tour de garde | Pharmacy, PharmacyDocument, PharmacyUser, GardePlanning | RG-20 à RG-34, RG-101 |
| Référentiels | Assurances & bons | Organisme | RG-70 à RG-74 |
| Économie circulaire | Box de collecte | CollectionBox, BoxDeposit, BoxDepositItem, BoxCollection | RG-80 à RG-87 |
| Patients | Clients, Recherches, Abonnements, Santé | Client, ClientAddress, Search, SearchCode, SearchResponse, Reservation, Subscription | RG-40 à RG-60, RG-110 |
| Finances | Trésorerie, Paiements, Tarification | Payment, WalletTransaction, Setting | RG-42, RG-51, RG-52, RG-60 à RG-63 |
| Support & qualité | Tickets, Modération | Ticket, TicketMessage, Article | RG-90 à RG-100 |
| Configuration | Paramètres de recherche | Setting | RG-41, RG-43, RG-44, RG-31 |

## 3. Fonctions par module

**Tableau de bord** : KPI du jour (recherches, taux de réponse, réservations, officines actives, clients) ; file « À traiter » (KYC, tickets non assignés, box à vider, recrédits) ; dernières recherches.

**Inscriptions (KYC)** : file par statut ; dossier (identité, documents, vérification) ; décision avec motif.

**Pharmacies** : liste filtrable ; fiche (statut, statistiques de réponse, adresse, équipe web/mobile, box, prises en charge) ; suspension, réactivation, retrait.

**Box de collecte** : carte des box (marqueurs colorés par remplissage) ; KPI ; liste ; création en 3 étapes ; fiche (statut, jauge, QR code, photo, description, dépôts identifiés, historique des collectes) ; activer / désactiver ; collecter.

**Tour de garde** : planning mensuel par semaine ; brouillon ; publication.

**Assurances & bons** : référentiel ; ajout en majuscules ; file des organismes ajoutés par les officines et patients ; validation, fusion, rejet.

**Clients** : recherche par ID, téléphone ou nom ; fiche (porte-monnaie, abonnement, adresses, assurances, mouvements, recherches) ; suspension ; crédit manuel.

**Recherches** : liste filtrable ; détail (code d'origine, canal, réponses, réservation et répartition du frais) ; recrédit.

**Abonnements** : répartition par formule ; liste.

**Santé** : indicateurs agrégés anonymes.

**Trésorerie** : recettes du mois (recherches, abonnements, frais de réservation) ; part RapidPharma 70 % ; reversements dus aux officines 30 % ; recrédits.

**Paiements** : journal des transactions filtrable par moyen, objet, statut.

**Tarification** : prix de la recherche, frais de réservation (montant fixe), délai de retrait, prix des formules.

**Tickets de support** : KPI ; filtres statut / origine / « assignés à moi » ; fil de discussion ; prise en charge, assignation, statut, réponse, note interne, recrédit, clôture avec motif, réouverture.

**Modération des contenus** : relecture, publication, retrait d'articles.

**Paramètres de recherche** : rayon par défaut et maximum, délai de réponse, validité des codes, seuil de suspension.

**Administrateurs & journal** : liste ; invitation ; fiche (compte, accès par module, activité) ; changement de rôle ; désactivation / réactivation ; journal d'audit consultable.

## 4. Traitements automatiques (planificateur)

| Tâche | Fréquence | Effet |
|---|---|---|
| Expiration des réservations | 5 min | Réservations non retirées à échéance → `expired` (RG-54) |
| Recherches sans réponse | 5 min | Aucune réponse après 30 min → `no_answer` (RG-44) |

## 5. Intégrations à brancher

| Intégration | Emplacement | État |
|---|---|---|
| Envoi OTP (e-mail / SMS) | `App\Services\OtpService::send` | Écrit dans le log en local |
| Invitation administrateur | `AdminController::invite` | TODO Mailable |
| Notification push au demandeur d'un ticket | `TicketController::reply` | TODO |
| Agrégateur mobile money | `Payment` | Données consultées, encaissement géré par l'API |
| Fond de carte | `boxes/index.blade.php` | Leaflet + OpenStreetMap (remplaçable par Google Maps avec une clé API) |
| QR code | `boxes/show.blade.php` | Service externe ; remplaçable par `simplesoftwareio/simple-qrcode` |

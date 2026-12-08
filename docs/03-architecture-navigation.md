# Architecture de navigation · Back office

## 1. Arborescence

```
/admin/login ─────────────── Connexion (e-mail)
  └─ /admin/login/code ───── Code de vérification (OTP)
/admin/invitation/{token} ── Activation d'un compte invité → code

/admin ───────────────────── Tableau de bord
│
├─ OFFICINES
│  ├─ /kyc ───────────────── Inscriptions (KYC)
│  │   └─ /kyc/{id} ───────── Dossier → Valider | Complément | Refuser
│  ├─ /pharmacies ────────── Pharmacies
│  │   └─ /pharmacies/{id} ── Fiche officine → Suspendre | Réactiver | Retirer
│  │                           └─ lien vers la box
│  ├─ /box ───────────────── Box de collecte (carte + liste)
│  │   ├─ /box/create ─────── Ajouter (pharmacie → photo → description)
│  │   └─ /box/{id} ───────── Fiche box → Collecter | Activer/Désactiver
│  ├─ /garde ─────────────── Tour de garde → Enregistrer | Publier
│  └─ /organismes ────────── Assurances & bons → Ajouter | Valider | Fusionner | Rejeter
│
├─ PATIENTS
│  ├─ /clients ───────────── Clients
│  │   └─ /clients/{id} ───── Fiche client → Créditer | Suspendre
│  ├─ /recherches ────────── Recherches
│  │   └─ /recherches/{id} ── Détail → Recréditer
│  ├─ /abonnements ───────── Abonnements
│  └─ /sante ─────────────── Santé (agrégats)
│
├─ FINANCES
│  ├─ /tresorerie ────────── Trésorerie
│  ├─ /paiements ─────────── Paiements
│  └─ /tarification ──────── Tarification → Enregistrer
│
├─ SUPPORT & QUALITÉ
│  ├─ /tickets ───────────── Tickets de support
│  │   └─ /tickets/{id} ───── Discussion → Prendre en charge | Assigner | Statut
│  │                           | Répondre | Note interne | Recréditer | Clôturer | Rouvrir
│  └─ /contenus ──────────── Modération → Publier | Retirer
│
└─ CONFIGURATION
   ├─ /parametres ────────── Paramètres de recherche
   ├─ /administrateurs ───── Administrateurs → Inviter
   │   └─ /administrateurs/{id} ── Compte + accès → Changer le rôle | Désactiver
   └─ /journal ───────────── Journal d'audit
```

## 2. Structure d'écran

```
┌──────────┬─────────────────────────────────────────────────────┐
│          │ [☰]  Section › Titre de l'écran      Profil  [⎋]   │
│  MENU    ├─────────────────────────────────────────────────────┤
│ latéral  │  Message de confirmation / erreur                   │
│ (masqua- │  KPI                                                │
│  ble :   │  Filtres                                            │
│  icônes  │  Contenu (tableau, carte, fiche, fil)               │
│  seules) │                                                     │
└──────────┴─────────────────────────────────────────────────────┘
```

- Le bouton ☰ masque le menu : seules les icônes restent visibles (état mémorisé). Sur mobile, le menu s'ouvre en tiroir.
- Le menu n'affiche que les modules accessibles au rôle (RG-11).
- Des pastilles signalent le nombre d'éléments à traiter (KYC, nouveaux tickets).

## 3. Parcours clés

### P1 · Connexion
Connexion → saisie e-mail → « Recevoir le code » → saisie des 6 chiffres (collage accepté, envoi automatique) → Tableau de bord.
Erreurs : code incorrect (essais restants), expiré (renvoyer), bloqué 15 min.

### P2 · Valider une officine
Tableau de bord › « Inscriptions à valider » → KYC → dossier → vérifier les 3 documents → Valider → retour à la file, l'officine apparaît dans Pharmacies.

### P3 · Installer une box
Box de collecte → « Ajouter une box » → choisir la pharmacie (seules celles sans box) → photo (facultatif) → description → Créer → fiche de la box avec code et QR code à imprimer.

### P4 · Vider une box
Box de collecte → marqueur orange sur la carte ou ligne ≥ 85 % → fiche → « Collecter » → niveau à 0 %, collecte historisée.

### P5 · Traiter un ticket de recrédit
Tickets (pastille) → filtre Nouveaux → ticket → « Prendre en charge » → « Recréditer 100 F » → réponse au client → Clôturer, motif « Recrédit effectué ».

### P6 · Escalader un signalement d'officine
Ticket « Signalement officine » → note interne → assigner à l'équipe Référentiels → fiche officine (lien) → Suspendre avec motif → Clôturer.

### P7 · Gérer un administrateur
Administrateurs → Inviter (nom, e-mail, rôle) → l'invité reçoit un lien 48 h → connexion OTP.
Fiche → changer le rôle (les accès se mettent à jour) ou désactiver le compte.

### P8 · Ajuster un tarif
Tarification → modifier le frais de réservation (montant) → Enregistrer → journalisé, appliqué aux nouvelles réservations.

### P9 · Consolider le référentiel des organismes
Assurances & bons → organisme marqué « Nouveau » ou « Doublon probable » → Valider, ou Fusionner vers l'organisme existant.

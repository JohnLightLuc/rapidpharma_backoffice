# Règles métier · Back office

Chaque règle porte un identifiant `RG-xx` pour être référencée dans le code, les tests et les tickets.

## 1. Authentification des administrateurs

| ID | Règle |
|---|---|
| RG-01 | Connexion par e-mail professionnel puis code OTP à 6 chiffres envoyé par e-mail. Pas de mot de passe. |
| RG-02 | Le code est valable **10 minutes**, à usage unique. Un nouveau code invalide le précédent. |
| RG-03 | **3 erreurs** de saisie bloquent la connexion **15 minutes**. |
| RG-04 | Le renvoi du code n'est possible qu'après **42 secondes**. |
| RG-05 | La réponse à la saisie de l'e-mail est identique que le compte existe ou non. |
| RG-06 | Un compte désactivé ou invité non activé ne peut pas se connecter. |
| RG-07 | Un administrateur est créé uniquement par **invitation** d'un super-administrateur, valable 48 h. |
| RG-08 | Toute connexion, déconnexion et action sensible est inscrite au **journal d'audit** (auteur, action, cible, IP, date). |

## 2. Rôles et accès

| ID | Règle |
|---|---|
| RG-10 | Chaque administrateur a **un seul rôle**. Le rôle définit, par module, un accès *Modification*, *Lecture* ou *Aucun* (voir [04-roles-acces.md](04-roles-acces.md)). |
| RG-11 | Un module sans accès n'apparaît pas dans le menu ; son URL renvoie une erreur 403. |
| RG-12 | En lecture, les boutons d'action sont masqués et les champs désactivés. |
| RG-13 | Il doit toujours rester **au moins un super-administrateur actif**. |
| RG-14 | Un administrateur ne peut ni désactiver son propre compte ni modifier son propre rôle. |
| RG-15 | Un changement de rôle s'applique à la requête suivante de l'administrateur concerné. |

## 3. Inscription des officines (KYC)

| ID | Règle |
|---|---|
| RG-20 | Une officine fournit : autorisation d'exploitation, carte de l'Ordre du titulaire, photo de façade. |
| RG-21 | Décisions possibles : **Valider**, **Demander un complément**, **Refuser**. Un motif est obligatoire sauf pour la validation. |
| RG-22 | La validation est impossible tant qu'un document n'est pas vérifié conforme. |
| RG-23 | Une officine validée devient visible des patients et peut délivrer des codes. |

## 4. Officines

| ID | Règle |
|---|---|
| RG-30 | Statuts : Active, Inactive (fermée temporairement par l'officine), Suspendue (par RapidPharma), Retirée. |
| RG-31 | Une officine qui ignore **5 recherches consécutives** est signalée pour suspension (paramétrable). |
| RG-32 | Une suspension ou un retrait exige un motif, journalisé. |
| RG-33 | Les comptes web et mobile d'une officine partagent les mêmes données et droits d'équipe. |
| RG-34 | Droits d'un membre d'équipe : codes, réponses, prises en charge, retraits, messagerie, articles, activité, gestion de l'équipe. |

## 5. Codes et recherches

| ID | Règle |
|---|---|
| RG-40 | Un code de recherche est généré par une officine, au comptoir ou **par notification** (saisie du n° de téléphone ou de l'ID `RP-xxxxx` du client). |
| RG-41 | Un code est valable **24 h** et utilisable **une seule fois**. |
| RG-42 | Une recherche coûte **100 F** débités du porte-monnaie ou par mobile money ; elle est gratuite avec un abonnement actif. |
| RG-43 | Le rayon par défaut est 3 km, maximum 10 km (paramétrables). |
| RG-44 | Une recherche **sans aucune réponse** après le délai de réponse (30 min) passe « Sans réponse » et peut être **recréditée de 100 F**, une seule fois. |
| RG-45 | Aucun recrédit si au moins une officine a répondu. |

## 6. Réservation (mise de côté)

| ID | Règle |
|---|---|
| RG-50 | Le patient ne peut réserver qu'**une seule offre** par recherche. Dès qu'il clique sur « Réserver », les boutons « Réserver » des autres réponses sont grisés (les détails restent consultables). |
| RG-51 | La réservation déclenche un **frais fixe de service de 100 F** (paramétrable, montant et non pourcentage), **non remboursable**. Ce n'est pas un acompte : le total des médicaments reste dû au comptoir. |
| RG-52 | Répartition du frais : **30 % reversés à la pharmacie, 70 % à RapidPharma**. |
| RG-53 | Le patient dispose d'un **délai de retrait** (4 h par défaut) affiché sous forme de compte à rebours. |
| RG-54 | Passé le délai, la réservation expire ; le frais n'est pas remboursé. |
| RG-55 | Le retrait se fait sur présentation du **code de retrait**. |

## 7. Abonnements et paiements

| ID | Règle |
|---|---|
| RG-60 | Formules : Mensuel 500 F, Trimestriel 1 250 F, Annuel 4 000 F (paramétrables). |
| RG-61 | Moyens de paiement : Orange Money, MTN MoMo, Moov Money, Wave et **porte-monnaie RapidPharma (wallet)**. |
| RG-62 | Les tarifs modifiés s'appliquent aux **nouvelles opérations** uniquement. |
| RG-63 | Un crédit manuel du porte-monnaie exige un motif et est journalisé. |

## 8. Prises en charge (assurances, mutuelles, bons)

| ID | Règle |
|---|---|
| RG-70 | Un référentiel commun d'organismes est partagé par les officines, les patients et le back office. |
| RG-71 | Une officine ou un patient peut **ajouter un organisme absent** : il est enregistré immédiatement dans la base et rejoint la liste commune. |
| RG-72 | Les noms sont **toujours enregistrés en MAJUSCULES**, espaces normalisés, quelle que soit la saisie. |
| RG-73 | Un nom identique (insensible à la casse) n'est jamais créé deux fois : l'organisme existant est réutilisé. |
| RG-74 | Le back office peut **valider**, **fusionner** (les liens basculent vers l'organisme cible) ou **rejeter** un organisme ajouté. |

## 9. Box de collecte

| ID | Règle |
|---|---|
| RG-80 | Une box est liée à **une seule pharmacie** ; une pharmacie a au plus une box. |
| RG-81 | L'adresse de la box est **toujours celle de la pharmacie**. |
| RG-82 | Création : 1) pharmacie (obligatoire), 2) photo (facultative), 3) description (obligatoire). Code `BX-xxxx` et QR code générés automatiquement. |
| RG-83 | Le patient **scanne le QR code** de la box avant chaque dépôt : chaque dépôt est rattaché au client et aux médicaments déposés. |
| RG-84 | L'application patient propose la box de la pharmacie **la plus proche de son domicile** pour tout médicament périmé ou bientôt périmé. |
| RG-85 | Niveau de remplissage = dépôts / capacité (40 par défaut). Alerte « à vider » à partir de **85 %**. |
| RG-86 | « Collecter » (officine ou back office) remet le niveau à 0 % et historise la collecte. |
| RG-87 | Une box inactive n'accepte plus de dépôts. |

## 10. Tickets de support

| ID | Règle |
|---|---|
| RG-90 | Un ticket est ouvert par un **client** ou une **pharmacie** ; il porte une catégorie, une priorité et un élément lié éventuel. |
| RG-91 | Statuts : Nouveau → En cours → En attente du demandeur → Résolu → Clôturé. |
| RG-92 | « Prendre en charge » assigne le ticket à soi ; l'assignation peut être changée vers tout administrateur actif. |
| RG-93 | Une réponse publique notifie le demandeur et passe le ticket « En attente du demandeur ». Une **note interne** n'est jamais visible du demandeur. |
| RG-94 | La clôture exige un motif : Résolu, Recrédit effectué, Sans suite, Doublon ; un message final est facultatif. |
| RG-95 | Un ticket clôturé peut être rouvert. Toutes les actions apparaissent dans le fil comme événements système. |

## 11. Contenus et tour de garde

| ID | Règle |
|---|---|
| RG-100 | Les articles (conseils, astuces) publiés par les officines sont relus avant publication ; un article signalé peut être retiré. |
| RG-101 | Le planning de garde est préparé mensuellement en brouillon puis **publié** ; il devient visible dans les applications. |

## 12. Données de santé

| ID | Règle |
|---|---|
| RG-110 | Le back office ne consulte que des indicateurs **agrégés et anonymisés** (rappels, boîte à pharmacie, rendez-vous). Aucune donnée de santé nominative. |

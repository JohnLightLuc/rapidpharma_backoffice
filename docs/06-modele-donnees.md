# Modèle de données

```
admins ─┬─< admin_otps
        ├─< audit_logs
        └─< tickets (assigned_to) ─< ticket_messages

pharmacies ─┬─< pharmacy_documents
            ├─< pharmacy_users            (équipe, comptes web + mobile)
            ├── collection_boxes (1-1) ─┬─< box_deposits ─< box_deposit_items
            │                           └─< box_collections
            ├─<> organismes (organisme_pharmacy)
            ├─< search_codes
            ├─< search_responses
            └─< reservations

clients ─┬─< client_addresses (1 par défaut)
         ├─<> organismes (client_organisme)
         ├─< subscriptions
         ├─< wallet_transactions
         ├─< payments
         ├─< searches ─┬─< search_responses
         │             └── reservations (0-1)
         └─< box_deposits

settings (clé / valeur JSON) · garde_plannings · articles
```

| Table | Clé fonctionnelle | Notes |
|---|---|---|
| clients | `public_id` RP-xxxxx | ID affiché au patient, utilisable par les officines pour l'envoi de code |
| pharmacies | `code` OFF-xxxx | |
| collection_boxes | `code` BX-xxxx, `qr_payload` | Unique par pharmacie |
| search_codes | `code` | 24 h, usage unique, canal comptoir / notification |
| searches | `ref` RQ-xxxxx-xxxx | |
| reservations | `pickup_code` | `fee`, `fee_pharmacy`, `fee_platform`, `total_counter` |
| organismes | `name` (majuscules, unique) | `status` ok / new / dup / merged / rejected |
| tickets | `ref` TK-xxxx-xxx | |

Schéma complet : `database/migrations`.

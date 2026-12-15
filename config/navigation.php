<?php

return [
    ['section' => 'Pilotage', 'items' => [['dash', 'Tableau de bord', 'space_dashboard', 'admin.dashboard']]],
    ['section' => 'Officines', 'items' => [
        ['kyc', 'Inscriptions (KYC)', 'verified_user', 'admin.kyc.index'],
        ['pharmas', 'Pharmacies', 'local_pharmacy', 'admin.pharmacies.index'],
        ['boxes', 'Box de collecte', 'recycling', 'admin.boxes.index'],
        ['garde', 'Tour de garde', 'calendar_month', 'admin.garde.index'],
        ['orgs', 'Assurances & bons', 'shield_person', 'admin.organismes.index'],
    ]],
    ['section' => 'Patients', 'items' => [
        ['clients', 'Clients', 'group', 'admin.clients.index'],
        ['searches', 'Recherches', 'manage_search', 'admin.searches.index'],
        ['subs', 'Abonnements', 'card_membership', 'admin.subscriptions.index'],
        ['sante', 'Santé', 'health_and_safety', 'admin.sante.index'],
    ]],
    ['section' => 'Finances', 'items' => [
        ['treso', 'Trésorerie', 'account_balance', 'admin.treasury.index'],
        ['pays', 'Paiements', 'account_balance_wallet', 'admin.payments.index'],
        ['tarifs', 'Tarification', 'sell', 'admin.pricing.edit'],
    ]],
    ['section' => 'Support & qualité', 'items' => [
        ['tickets', 'Tickets de support', 'support_agent', 'admin.tickets.index'],
        ['tickets', 'Messages du site', 'mail', 'admin.contact-messages.index', 'contact_messages'],
        ['content', 'Modération des contenus', 'article', 'admin.content.index'],
    ]],
    ['section' => 'Configuration', 'items' => [
        ['params', 'Paramètres de recherche', 'tune', 'admin.params.edit'],
        ['params', 'Entreprise & contacts', 'business', 'admin.company.edit'],
        ['admins', 'Administrateurs & journal', 'admin_panel_settings', 'admin.admins.index'],
    ]],
];

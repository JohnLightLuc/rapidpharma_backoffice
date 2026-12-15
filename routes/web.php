<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

// Ces valeurs sont reprises dans les adresses de l'API.
Route::pattern('code', '[A-Za-z0-9-]+');
Route::pattern('client', '[A-Za-z0-9-]+');
Route::pattern('search', '[A-Za-z0-9-]+');
Route::pattern('ticket', '[A-Za-z0-9-]+');
Route::pattern('message', 'CT-[0-9]{4}-[0-9]{5}');
Route::pattern('month', '\d{4}-(0[1-9]|1[0-2])');
Route::pattern('type', '[a-z_]+');
Route::pattern('organisme', '[0-9]+');
Route::pattern('box', 'BX-[A-Za-z0-9]+');
Route::pattern('article', '[0-9]+');
Route::pattern('admin', '[0-9]+');
Route::pattern('payment', '[A-Za-z0-9-]+');

// Lien envoyé par l'API dans l'e-mail d'invitation
Route::middleware('guest:admin')->name('admin.')->group(function () {
    Route::get('invitation/{token}', [Admin\AuthController::class, 'showInvite'])->name('invite.show');
    Route::post('invitation/{token}', [Admin\AuthController::class, 'acceptInvite'])->middleware('throttle:10,1,invite')->name('invite.accept');
});

Route::prefix('admin')->name('admin.')->group(function () {
    // Connexion par e-mail + code OTP
    Route::middleware('guest:admin')->group(function () {
        Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [Admin\AuthController::class, 'sendCode'])->middleware('throttle:5,1,login-send')->name('login.send');
        Route::get('login/code', [Admin\AuthController::class, 'showCode'])->name('login.code');
        Route::post('login/code', [Admin\AuthController::class, 'verifyCode'])->middleware('throttle:10,1,login-verify')->name('login.verify');
        Route::post('login/resend', [Admin\AuthController::class, 'resend'])->middleware('throttle:3,1,login-resend')->name('login.resend');
    });

    Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');

    Route::middleware('auth:admin')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->middleware('access:dash')->name('dashboard');
        Route::get('export', [Admin\DashboardController::class, 'export'])->middleware('access:dash')->name('dashboard.export');
        Route::get('rechercher', Admin\GlobalSearchController::class)->name('search');
        Route::get('profil', [Admin\ProfileController::class, 'show'])->name('profile');
        Route::post('profil', [Admin\ProfileController::class, 'update'])->name('profile.update');
        Route::post('profil/notifications', [Admin\ProfileController::class, 'preferences'])->name('profile.preferences');
        Route::post('profil/sessions/autres', [Admin\ProfileController::class, 'revokeOthers'])->name('profile.sessions.others');
        Route::post('profil/sessions/{session}', [Admin\ProfileController::class, 'revoke'])->whereNumber('session')->name('profile.sessions.revoke');
        Route::get('notifications/{id}', [Admin\NotificationController::class, 'open'])->whereUuid('id')->name('notifications.open');
        Route::post('notifications/lues', [Admin\NotificationController::class, 'readAll'])->name('notifications.read-all');

        // Officines
        Route::middleware('access:kyc')->group(function () {
            Route::get('kyc', [Admin\KycController::class, 'index'])->name('kyc.index');
            Route::get('kyc/liste-officielle/modele', [Admin\KycController::class, 'officialTemplate'])->name('kyc.official.template');
            Route::post('kyc/liste-officielle', [Admin\KycController::class, 'officialImport'])->middleware('access:kyc,w')->name('kyc.official.import');
            Route::get('kyc/{code}', [Admin\KycController::class, 'show'])->name('kyc.show');
            Route::get('kyc/{code}/pieces/{type}', [Admin\KycController::class, 'document'])->name('kyc.document');
            Route::post('kyc/{code}/pieces/{type}', [Admin\KycController::class, 'check'])->middleware('access:kyc,w')->name('kyc.check');
            Route::post('kyc/{code}/decision', [Admin\KycController::class, 'decide'])->middleware('access:kyc,w')->name('kyc.decide');
        });
        Route::middleware('access:pharmas')->group(function () {
            Route::get('pharmacies', [Admin\PharmacyController::class, 'index'])->name('pharmacies.index');
            Route::get('pharmacies/export', [Admin\PharmacyController::class, 'export'])->name('pharmacies.export');
            Route::get('pharmacies/{code}', [Admin\PharmacyController::class, 'show'])->name('pharmacies.show');
            Route::get('pharmacies/{code}/activite', [Admin\PharmacyController::class, 'activity'])->name('pharmacies.activity');
            Route::post('pharmacies/{code}/status', [Admin\PharmacyController::class, 'status'])->middleware('access:pharmas,w')->name('pharmacies.status');
            Route::post('pharmacies/{code}/relance', [Admin\PharmacyController::class, 'remind'])->middleware('access:pharmas,w')->name('pharmacies.remind');
        });
        Route::middleware('access:boxes')->group(function () {
            Route::get('box', [Admin\BoxController::class, 'index'])->name('boxes.index');
            Route::get('box/create', [Admin\BoxController::class, 'create'])->middleware('access:boxes,w')->name('boxes.create');
            Route::post('box', [Admin\BoxController::class, 'store'])->middleware('access:boxes,w')->name('boxes.store');
            Route::get('box/{box}', [Admin\BoxController::class, 'show'])->name('boxes.show');
            Route::get('box/{box}/imprimer', [Admin\BoxController::class, 'print'])->name('boxes.print');
            Route::post('box/{box}', [Admin\BoxController::class, 'update'])->middleware('access:boxes,w')->name('boxes.update');
            Route::post('box/{box}/toggle', [Admin\BoxController::class, 'toggle'])->middleware('access:boxes,w')->name('boxes.toggle');
            Route::post('box/{box}/photo', [Admin\BoxController::class, 'photo'])->middleware('access:boxes,w')->name('boxes.photo');
            Route::post('box/{box}/collect', [Admin\BoxController::class, 'collect'])->middleware('access:boxes,w')->name('boxes.collect');
        });
        Route::middleware('access:garde')->group(function () {
            Route::get('garde', [Admin\GardeController::class, 'index'])->name('garde.index');
            Route::post('garde/{month}', [Admin\GardeController::class, 'save'])->middleware('access:garde,w')->name('garde.save');
            Route::post('garde/{month}/publish', [Admin\GardeController::class, 'publish'])->middleware('access:garde,w')->name('garde.publish');
            Route::post('garde/{month}/remplacer', [Admin\GardeController::class, 'replace'])->middleware('access:garde,w')->name('garde.replace');
            Route::post('garde/{month}/importer', [Admin\GardeController::class, 'import'])->middleware('access:garde,w')->name('garde.import');
        });
        Route::middleware('access:orgs')->group(function () {
            Route::get('organismes', [Admin\OrganismeController::class, 'index'])->name('organismes.index');
            Route::post('organismes', [Admin\OrganismeController::class, 'store'])->middleware('access:orgs,w')->name('organismes.store');
            Route::get('organismes/modele', [Admin\OrganismeController::class, 'template'])->name('organismes.template');
            Route::post('organismes/importer', [Admin\OrganismeController::class, 'import'])->middleware('access:orgs,w')->name('organismes.import');
            Route::post('organismes/{organisme}', [Admin\OrganismeController::class, 'update'])->middleware('access:orgs,w')->name('organismes.update');
            Route::post('organismes/{organisme}/status', [Admin\OrganismeController::class, 'status'])->middleware('access:orgs,w')->name('organismes.status');
            Route::post('organismes/{organisme}/merge', [Admin\OrganismeController::class, 'merge'])->middleware('access:orgs,w')->name('organismes.merge');
            Route::post('organismes/{organisme}/reject', [Admin\OrganismeController::class, 'reject'])->middleware('access:orgs,w')->name('organismes.reject');
        });

        // Patients
        Route::middleware('access:clients')->group(function () {
            Route::get('clients', [Admin\ClientController::class, 'index'])->name('clients.index');
            Route::get('clients/export', [Admin\ClientController::class, 'export'])->name('clients.export');
            Route::get('clients/{client}', [Admin\ClientController::class, 'show'])->name('clients.show');
            Route::get('clients/{client}/porte-monnaie', [Admin\ClientController::class, 'transactions'])->name('clients.transactions');
            Route::post('clients/{client}/status', [Admin\ClientController::class, 'status'])->middleware('access:clients,w')->name('clients.status');
            Route::post('clients/{client}/credit', [Admin\ClientController::class, 'credit'])->middleware('access:clients,w')->name('clients.credit');
            Route::post('clients/{client}/abonnement', [Admin\ClientController::class, 'subscription'])->middleware('access:clients,w')->name('clients.subscription');
        });
        Route::middleware('access:searches')->group(function () {
            Route::get('recherches', [Admin\SearchController::class, 'index'])->name('searches.index');
            Route::get('recherches/export', [Admin\SearchController::class, 'export'])->name('searches.export');
            Route::get('recherches/{search}', [Admin\SearchController::class, 'show'])->name('searches.show');
            Route::post('recherches/{search}/recredit', [Admin\SearchController::class, 'recredit'])->middleware('access:searches,w')->name('searches.recredit');
            Route::post('recherches/{search}/cloturer', [Admin\SearchController::class, 'close'])->middleware('access:searches,w')->name('searches.close');
        });
        Route::get('abonnements', [Admin\SubscriptionController::class, 'index'])->middleware('access:subs')->name('subscriptions.index');
        Route::get('abonnements/export', [Admin\SubscriptionController::class, 'export'])->middleware('access:subs')->name('subscriptions.export');
        Route::post('abonnements/formules/{plan}', [Admin\SubscriptionController::class, 'plan'])->where('plan', '[a-z0-9_]+')->middleware('access:subs,w')->name('subscriptions.plan');
        Route::post('abonnements/formules', [Admin\SubscriptionController::class, 'storePlan'])->middleware('access:subs,w')->name('subscriptions.plans.store');
        Route::get('sante', [Admin\SanteController::class, 'index'])->middleware('access:sante')->name('sante.index');

        // Finances
        Route::get('tresorerie', [Admin\TreasuryController::class, 'index'])->middleware('access:treso')->name('treasury.index');
        Route::get('tresorerie/export', [Admin\TreasuryController::class, 'export'])->middleware('access:treso')->name('treasury.export');
        Route::middleware('access:treso,w')->group(function () {
            Route::post('tresorerie/virements', [Admin\TreasuryController::class, 'requestPayout'])->name('treasury.payouts.store');
            Route::post('tresorerie/virements/{ref}/execute', [Admin\TreasuryController::class, 'payoutPaid'])->where('ref', 'VIR-[0-9]{4}-[0-9]{4}')->name('treasury.payouts.paid');
            Route::post('tresorerie/virements/{ref}/annuler', [Admin\TreasuryController::class, 'payoutCancel'])->where('ref', 'VIR-[0-9]{4}-[0-9]{4}')->name('treasury.payouts.cancel');
        });
        Route::get('paiements', [Admin\PaymentController::class, 'index'])->middleware('access:pays')->name('payments.index');
        Route::get('paiements/export', [Admin\PaymentController::class, 'export'])->middleware('access:pays')->name('payments.export');
        Route::get('paiements/{payment}', [Admin\PaymentController::class, 'show'])->middleware('access:pays')->name('payments.show');
        Route::middleware('access:tarifs')->group(function () {
            Route::get('tarification', [Admin\PricingController::class, 'edit'])->name('pricing.edit');
            Route::put('tarification', [Admin\PricingController::class, 'update'])->middleware('access:tarifs,w')->name('pricing.update');
        });

        // Support & qualité
        Route::middleware('access:tickets')->group(function () {
            Route::get('tickets', [Admin\TicketController::class, 'index'])->name('tickets.index');
            Route::get('tickets/{ticket}', [Admin\TicketController::class, 'show'])->name('tickets.show');
            Route::middleware('access:tickets,w')->group(function () {
                Route::post('tickets/{ticket}/take', [Admin\TicketController::class, 'take'])->name('tickets.take');
                Route::post('tickets/{ticket}/assign', [Admin\TicketController::class, 'assign'])->name('tickets.assign');
                Route::post('tickets/{ticket}/status', [Admin\TicketController::class, 'status'])->name('tickets.status');
                Route::post('tickets/{ticket}/priority', [Admin\TicketController::class, 'priority'])->name('tickets.priority');
                Route::post('tickets/{ticket}/messages', [Admin\TicketController::class, 'reply'])->name('tickets.reply');
                Route::post('tickets/{ticket}/recredit', [Admin\TicketController::class, 'recredit'])->name('tickets.recredit');
                Route::post('tickets/{ticket}/close', [Admin\TicketController::class, 'close'])->name('tickets.close');
                Route::post('tickets/{ticket}/reopen', [Admin\TicketController::class, 'reopen'])->name('tickets.reopen');
            });
        });
        Route::middleware('access:tickets')->group(function () {
            Route::get('messages-du-site', [Admin\ContactMessageController::class, 'index'])->name('contact-messages.index');
            Route::get('messages-du-site/{message}', [Admin\ContactMessageController::class, 'show'])->name('contact-messages.show');
            Route::middleware('access:tickets,w')->group(function () {
                Route::post('messages-du-site/{message}/take', [Admin\ContactMessageController::class, 'take'])->name('contact-messages.take');
                Route::post('messages-du-site/{message}', [Admin\ContactMessageController::class, 'update'])->name('contact-messages.update');
            });
        });
        Route::middleware('access:content')->group(function () {
            Route::get('contenus', [Admin\ContentController::class, 'index'])->name('content.index');
            Route::get('contenus/{article}', [Admin\ContentController::class, 'show'])->name('content.show');
            Route::post('contenus/{article}/decision', [Admin\ContentController::class, 'decide'])->middleware('access:content,w')->name('content.decide');
        });

        // Configuration
        Route::middleware('access:params')->group(function () {
            Route::get('parametres', [Admin\ParamsController::class, 'edit'])->name('params.edit');
            Route::put('parametres', [Admin\ParamsController::class, 'update'])->middleware('access:params,w')->name('params.update');
            Route::get('entreprise', [Admin\CompanyController::class, 'edit'])->name('company.edit');
            Route::put('entreprise', [Admin\CompanyController::class, 'update'])->middleware('access:params,w')->name('company.update');
        });
        Route::middleware('access:admins')->group(function () {
            Route::get('administrateurs', [Admin\AdminController::class, 'index'])->name('admins.index');
            Route::get('administrateurs/{admin}', [Admin\AdminController::class, 'show'])->name('admins.show');
            Route::middleware('access:admins,w')->group(function () {
                Route::post('administrateurs', [Admin\AdminController::class, 'invite'])->name('admins.invite');
                Route::post('administrateurs/{admin}/role', [Admin\AdminController::class, 'role'])->name('admins.role');
                Route::post('administrateurs/{admin}/invitation', [Admin\AdminController::class, 'resend'])->name('admins.resend');
                Route::post('administrateurs/{admin}/status', [Admin\AdminController::class, 'status'])->name('admins.status');
            });
            Route::get('journal', [Admin\AdminController::class, 'journal'])->name('admins.journal');
        });
    });
});

<?php

use App\Http\Controllers\Officine as O;
use Illuminate\Support\Facades\Route;

Route::pattern('dispatch', '[0-9]+');
Route::pattern('reservation', '[0-9]+');
Route::pattern('conversation', '[0-9]+');
Route::pattern('article', '[0-9]+');
Route::pattern('member', '[0-9]+');
Route::pattern('organisme', '[0-9]+');

Route::middleware('guest:officine')->group(function () {
    Route::get('connexion', [O\AuthController::class, 'show'])->name('login');
    Route::post('connexion', [O\AuthController::class, 'send'])->middleware('throttle:5,1')->name('login.send');
    Route::post('connexion/code', [O\AuthController::class, 'verify'])->middleware('throttle:10,1')->name('login.verify');
    Route::post('connexion/changer', [O\AuthController::class, 'change'])->name('login.change');
    Route::get('inscription/{step?}', [O\SignupController::class, 'show'])->whereNumber('step')->name('signup.show');
    Route::post('inscription/{step}', [O\SignupController::class, 'store'])->whereNumber('step')->middleware('throttle:10,1')->name('signup.store');
    Route::post('inscription/code', [O\SignupController::class, 'resend'])->middleware('throttle:3,1')->name('signup.resend');
});

Route::middleware('auth:officine')->group(function () {
    Route::post('deconnexion', [O\AuthController::class, 'logout'])->name('logout');
    Route::get('inscription/suivi', [O\SignupController::class, 'status'])->name('signup.status');
    Route::post('inscription/complement', [O\SignupController::class, 'complete'])->name('signup.complete');
});

// Pharmacie validée. Les droits se vérifient aussi dans l'API, à chaque appel.
Route::middleware(['auth:officine', 'right'])->group(function () {
    Route::get('/', [O\DashboardController::class, 'index'])->name('dashboard');
    Route::post('disponibilite', [O\DashboardController::class, 'availability'])->name('availability');
    Route::post('notifications/{id}', [O\NotificationController::class, 'open'])->whereUuid('id')->name('notifications.open');
    Route::post('notifications', [O\NotificationController::class, 'readAll'])->name('notifications.read');

    Route::middleware('right:reply')->group(function () {
        Route::get('requetes', [O\RequestController::class, 'index'])->name('requests.index');
        Route::get('requetes/{dispatch}', [O\RequestController::class, 'show'])->name('requests.show');
        Route::post('requetes/{dispatch}/reponse', [O\RequestController::class, 'respond'])->name('requests.respond');
        Route::post('requetes/{dispatch}/ignorer', [O\RequestController::class, 'ignore'])->name('requests.ignore');
    });

    Route::middleware('right:codes')->group(function () {
        Route::get('codes', [O\CodeController::class, 'create'])->name('codes.create');
        Route::post('codes', [O\CodeController::class, 'store'])->name('codes.store');
        Route::post('codes/nouveau', [O\CodeController::class, 'fresh'])->name('codes.fresh');
        Route::post('codes/client', [O\CodeController::class, 'lookup'])->name('codes.lookup');
        Route::post('codes/notification', [O\CodeController::class, 'notify'])->name('codes.notify');
    });

    Route::middleware('right:retrait')->group(function () {
        Route::get('mises-de-cote', [O\ReservationController::class, 'index'])->name('reservations.index');
        Route::post('mises-de-cote/verification', [O\ReservationController::class, 'lookup'])->name('reservations.lookup');
        Route::post('mises-de-cote/retrait', [O\ReservationController::class, 'pickup'])->name('reservations.pickup');
        Route::get('mises-de-cote/{reservation}', [O\ReservationController::class, 'show'])->name('reservations.show');
        Route::post('mises-de-cote/{reservation}/confirmer', [O\ReservationController::class, 'confirm'])->name('reservations.confirm');
        Route::post('mises-de-cote/{reservation}/refuser', [O\ReservationController::class, 'refuse'])->name('reservations.refuse');
    });

    Route::middleware('right:chat')->group(function () {
        Route::get('discussions', [O\ConversationController::class, 'index'])->name('conversations.index');
        Route::get('discussions/{conversation}', [O\ConversationController::class, 'show'])->name('conversations.show');
        Route::post('discussions/{conversation}', [O\ConversationController::class, 'send'])->name('conversations.send');
        Route::post('discussions/{conversation}/cloturer', [O\ConversationController::class, 'close'])->name('conversations.close');
        Route::post('discussions/{conversation}/rouvrir', [O\ConversationController::class, 'reopen'])->name('conversations.reopen');
    });

    Route::middleware('right:art')->group(function () {
        Route::resource('conseils', O\ArticleController::class)->except('show')->names('articles')->parameters(['conseils' => 'article']);
        Route::post('conseils/{article}/relecture', [O\ArticleController::class, 'submit'])->name('articles.submit');
        Route::post('conseils/{article}/retrait', [O\ArticleController::class, 'unpublish'])->name('articles.unpublish');
    });

    Route::get('activite', [O\ActivityController::class, 'index'])->middleware('right:activity')->name('activity.index');
    Route::get('activite/export', [O\ActivityController::class, 'export'])->middleware('right:activity')->name('activity.export');

    Route::middleware('right:box')->group(function () {
        Route::get('box', [O\BoxController::class, 'show'])->name('box.show');
        Route::post('box/collecter', [O\BoxController::class, 'collect'])->name('box.collect');
    });

    Route::get('equipe', [O\TeamController::class, 'index'])->middleware('right:team')->name('team.index');
    Route::middleware('right:titulaire')->group(function () {
        Route::post('equipe', [O\TeamController::class, 'store'])->name('team.store');
        Route::put('equipe/{member}', [O\TeamController::class, 'update'])->name('team.update');
        Route::delete('equipe/{member}', [O\TeamController::class, 'destroy'])->name('team.destroy');
    });

    Route::get('profil', [O\ProfileController::class, 'edit'])->name('profile.edit'); // lecture pour tous
    Route::middleware('right:agr')->group(function () {
        Route::put('profil', [O\ProfileController::class, 'update'])->name('profile.update');
        Route::post('profil/prises-en-charge', [O\ProfileController::class, 'addOrganisme'])->name('profile.organismes.add');
        Route::post('profil/prises-en-charge/confirmation', [O\ProfileController::class, 'confirmOrganismes'])->name('profile.organismes.confirm');
        Route::delete('profil/prises-en-charge/{organisme}', [O\ProfileController::class, 'removeOrganisme'])->name('profile.organismes.remove');
    });
});

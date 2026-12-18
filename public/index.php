<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

$afficherPage = static function (PDO $pdo, ?string $message, string $type, array $saisie, string $dateJour): void {
    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
};

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () use ($afficherPage) {
    $afficherPage(Database::connexion(), null, 'succes', [], '2026-03-02');
});

Flight::route('GET /app.js', function () {
    header('Content-Type: application/javascript; charset=UTF-8');
    readfile(__DIR__ . '/../views/app.js');
});

// Les validations et le calcul du montant sont faits dans app.js.
Flight::route('POST /reserver', function () use ($afficherPage) {
    $data = Flight::request()->data->getData();
    $pdo = Database::connexion();

    $insert = $pdo->prepare(
        'INSERT INTO reservations
         (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation, remboursement)
         VALUES (?, ?, ?, ?, ?, ?, "confirmee", ?, 0)'
    );
    $insert->execute([
        $data['client'] ?? '',
        $data['menu'] ?? '',
        $data['couverts'] ?? '',
        $data['date_debut'] ?? '',
        $data['date_fin'] ?? '',
        $data['montant'] ?? '',
        $data['date_jour'] ?? '',
    ]);

    $afficherPage(
        $pdo,
        'Accepté — montant ' . ($data['montant_affiche'] ?? '') . ' Ar',
        'succes',
        [],
        $data['date_jour'] ?? '2026-03-02'
    );
});
Flight::start();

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

Flight::route('GET /', function () use ($afficherPage) {
    $afficherPage(Database::connexion(), null, 'succes', [], '2026-03-02');
});

Flight::route('GET /app.js', function () {
    header('Content-Type: application/javascript; charset=UTF-8');
    readfile(__DIR__ . '/../views/app.js');
});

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
        $data['montant'] ?? 0,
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

Flight::route('POST /annuler/@id', function ($id) use ($afficherPage) {
    $pdo = Database::connexion();
    $data = Flight::request()->data->getData();
    $dateJourTexte = (string) ($data['date_jour'] ?? '');

    $reservation = $pdo->prepare('SELECT * FROM reservations WHERE id = ?');
    $reservation->execute([(int) $id]);
    $row = $reservation->fetch();

    if (!$row || $row['statut'] !== 'confirmee') {
        $afficherPage($pdo, 'Refusé', 'erreur', [], $dateJourTexte ?: '2026-03-02');
        return;
    }

    $debut = $row['date_debut'];
    if ($dateJourTexte > (string) $row['date_debut']) {
        $afficherPage($pdo, 'Refusé', 'erreur', [], $dateJourTexte);
        return;
    }

    $remboursementTexte = (string) ($data['remboursement'] ?? '');
    $remboursementNumerique = $remboursementTexte !== '';
    for ($i = 0; $i < strlen($remboursementTexte); $i++) {
        $caractere = $remboursementTexte[$i];
        if ($caractere < '0' || $caractere > '9') {
            $remboursementNumerique = false;
            break;
        }
    }

    $remboursement = $remboursementNumerique ? (int) $remboursementTexte : -1;

    if (
        !$remboursementNumerique ||
        $remboursement < 0 ||
        $remboursement > (int) $row['montant']
    ) {
        $afficherPage($pdo, 'Refusé', 'erreur', [], $dateJourTexte);
        return;
    }

    $update = $pdo->prepare(
        'UPDATE reservations
         SET statut = "annulee", date_annulation = ?, remboursement = ?
         WHERE id = ?'
    );
    $update->execute([$dateJourTexte, $remboursement, (int) $id]);

    $afficherPage(
        $pdo,
        'Accepté — remboursement ' . number_format($remboursement, 0, ',', ' ') . ' Ar',
        'succes',
        [],
        $dateJourTexte
    );
});

Flight::start();

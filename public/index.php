<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

Flight::route('GET /app.js', function () {
    header('Content-Type: application/javascript; charset=UTF-8');
    readfile(__DIR__ . '/../views/app.js');
});

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).
Flight::route('POST /reserver', function () {
    $data = Flight::request()->data;
    $pdo = Database::connexion();

    $client = trim((string) ($data['client'] ?? ''));
    $couverts = (int) ($data['couverts'] ?? 0);
    $menu = (string) ($data['menu'] ?? '');
<<<<<<< HEAD

    // R1 · Saisies correctes : client, couverts et menu doivent être valides.

    // Teste chaque caractère : les couverts doivent être uniquement des chiffres.
    $couvertsValides = $couvertsTexte !== '';
    for ($i = 0; $i < strlen($couvertsTexte); $i++) {
        $caractere = $couvertsTexte[$i];
        if ($caractere < '0' || $caractere > '9') {
            $couvertsValides = false;
            break;
        }
    }
    $couverts = $couvertsValides ? (int) $couvertsTexte : 0;

    // Vérification dans la base : le code du menu doit exister.
    $menuExiste = $pdo->prepare('SELECT 1 FROM menus WHERE code = ?');
    $menuExiste->execute([$menu]);

    if (
        // strlen compte ici le nombre de caractères simples du nom.
        strlen($client) < 1 || strlen($client) > 40 ||
        !$couvertsValides || $couverts < 1 || $couverts > 50 ||
        !$menuExiste->fetchColumn()
    ) {
        // Réaffichage avec les données saisies et uniquement l'erreur R1.
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'Refusé — R1',
            'type' => 'erreur',
            'saisie' => $data,
            'dateJour' => (string) ($data['date_jour'] ?? '2026-03-02'),
        ]);
        return;
    }

    $debutTexte = (string) ($data['date_debut'] ?? '');
    $finTexte = (string) ($data['date_fin'] ?? '');

    // R2 · transforme une chaîne AAAA-MM-JJ en date réelle.
    // createFromFormat et le formatage final détectent les dates impossibles.
    $dateValide = static function (string $texte): ?DateTimeImmutable {
        // Vérifie la longueur, les tirets aux positions 4 et 7,
        // puis le fait que les 8 autres caractères soient des chiffres.
        if (strlen($texte) !== 10 || $texte[4] !== '-' || $texte[7] !== '-') return null;

        $chiffres = str_replace('-', '', $texte);
        if (strlen($chiffres) !== 8) return null;
        for ($i = 0; $i < strlen($chiffres); $i++) {
            if ($chiffres[$i] < '0' || $chiffres[$i] > '9') return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $texte);
        $erreurs = DateTimeImmutable::getLastErrors();
        if ($date === false || ($erreurs !== false && ($erreurs['warning_count'] || $erreurs['error_count']))) return null;
        return $date->format('Y-m-d') === $texte ? $date : null;
    };

    $debut = $dateValide($debutTexte);
    $fin = $dateValide($finTexte);

    // R2 · fin après début, puis durée maximale de cinq jours inclus.
    if (!$debut || !$fin || $fin < $debut || $debut->diff($fin)->days + 1 > 5) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'Refusé — R2',
            'type' => 'erreur',
            'saisie' => $data,
            'dateJour' => (string) ($data['date_jour'] ?? '2026-03-02'),
        ]);
        return;
    }

    // Les données sont maintenant acceptées par R1 puis R2.
=======
    $debutTexte = (string) ($data['date_debut'] ?? '');
    $finTexte = (string) ($data['date_fin'] ?? '');
>>>>>>> 43a18af (T3: validation R3 et R4)
    $st = $pdo->prepare('INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, date_reservation) VALUES (?, ?, ?, ?, ?, ?)');
    $st->execute([$client, $menu, $couverts, $debutTexte, $finTexte, (string) ($data['date_jour'] ?? '')]);
    Flight::redirect('/');
});
Flight::start();

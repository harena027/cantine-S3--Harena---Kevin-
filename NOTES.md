# NOTES du binôme

## Le binôme

| | Nom et prenom | Numero d'etudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| etudiant A | ANDRIANOMEMBOAVONJY Harena Irintsoa | ETU004886 | harena027 |
| etudiant B | RABENJA Ainan'Itiana Kevin J | ETU005109 | kevinrabenja5363 |

Adresse du depôt public : 

---

## Aide-memoire

### Flight : lire un formulaire et reafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes cles que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête preparee

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numero cree.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// ecart en jours entre deux dates (negatif si la seconde est avant la premiere)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Verifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entiere : pas de virgule
```

Pour l'arrondi a la centaine superieure, les resultats a obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une methode avec `intdiv` ou avec `%` (le reste de la division), puis verifiez-la sur ces trois valeurs.

---

## Nos decisions

(ecrivez ici les choix du binôme : où se trouve chaque regle, pourquoi, les difficultes.)
toute les regle sont dans app.js eviter l'acces a la base avant la verification des informartions, 
---

## Reponses aux questions de reflexion

### Niveau 1

1. Les controles du navigateur ne suffisent pas : ils peuvent etre modifies ou desactives. PHP doit aussi verifier les donnees avant l'enregistrement.

2. R4 dans `app.js` compte seulement les reservations confirmees. Si une reservation annulee etait comptee, les places disponibles seraient faussees.

3. L'ordre fixe evite plusieurs erreurs a la fois. Exemple : nom vide et periode de six jours. R1 s'affiche avant R2.

### Niveau 2

1. Les entiers evitent les erreurs des nombres a virgule. 


2. Garder une reservation annulee conserve son historique : montant, periode, couverts, date d'annulation et remboursement.

3. Donner la date du jour permet des tests fiables sans attendre ou modifier l'horloge du serveur.

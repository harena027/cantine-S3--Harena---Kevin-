document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form.reserver');
    if (!form) return;

    // Récupère la valeur d'un champ nommé du formulaire.
    const lire = (name) => form.elements[name]?.value ?? '';

    // R2 : vérifie le format AAAA-MM-JJ et transforme la chaîne en vraie date.
    // Cette vérification évite notamment que 2026-02-30 soit accepté.
    function dateValide(valeur) {
        // Le format doit être AAAA-MM-JJ : longueur 10,
        // tirets aux positions 4 et 7.
        if (valeur.length !== 10 || valeur[4] !== '-' || valeur[7] !== '-') return null;

        const parties = valeur.split('-');
        if (
            parties.length !== 3 ||
            parties[0].length !== 4 ||
            parties[1].length !== 2 ||
            parties[2].length !== 2
        ) return null;

        // Chaque partie doit contenir uniquement des chiffres.
        const toutEstNumerique = parties.every((partie) =>
            partie.length > 0 && [...partie].every((caractere) =>
                caractere >= '0' && caractere <= '9'
            )
        );
        if (!toutEstNumerique) return null;

        const [annee, mois, jour] = parties.map(Number);
        const date = new Date(0);
        date.setUTCHours(0, 0, 0, 0);
        date.setUTCFullYear(annee, mois - 1, jour);

        if (
            date.getUTCFullYear() !== annee ||
            date.getUTCMonth() !== mois - 1 ||
            date.getUTCDate() !== jour
        ) {
            return null;
        }

        return date;
    }

    // Affiche un seul message d'erreur sous le titre de la page.
    function afficherErreur(message) {
        let zone = document.querySelector('.message.erreur');
        if (!zone) {
            zone = document.createElement('div');
            zone.className = 'message erreur';
            form.before(zone);
        }
        zone.textContent = message;
    }

    // R1 : vérifie le nom, les couverts entiers entre 1 et 50,
    // puis le menu sélectionné dans la liste réelle du formulaire.
    function validerR1() {
        const client = lire('client').trim();
        const couvertsTexte = lire('couverts').trim();
        const menu = lire('menu');

        if (client.length < 1 || client.length > 40) return false;

        // Une chaîne de couverts est valide seulement si elle contient
        // au moins un chiffre et aucun autre caractère.
        if (couvertsTexte.length === 0) return false;
        for (const caractere of couvertsTexte) {
            if (caractere < '0' || caractere > '9') return false;
        }

        const couverts = Number(couvertsTexte);
        if (!Number.isInteger(couverts) || couverts < 1 || couverts > 50) return false;

        const menuExiste = Array.from(form.elements.menu.options)
            .some((option) => option.value === menu);
        return menuExiste;
    }

    // R2 : les deux dates doivent exister, être dans le bon ordre,
    // et former une période d'au maximum cinq jours inclus.
    function validerR2() {
        const debutTexte = lire('date_debut').trim();
        const finTexte = lire('date_fin').trim();
        const debut = dateValide(debutTexte);
        const fin = dateValide(finTexte);

        if (!debut || !fin || fin < debut) return false;

        const duree = (fin.getTime() - debut.getTime()) / 86400000 + 1;
        return duree <= 5;
    }

    // L'ordre est important : R1 est testé avant R2.
    // Dès qu'une règle échoue, preventDefault() bloque l'envoi.
    form.addEventListener('submit', (event) => {
        if (!validerR1()) {
            event.preventDefault();
            afficherErreur('Refusé — R1');
            return;
        }

        if (!validerR2()) {
            event.preventDefault();
            afficherErreur('Refusé — R2');
        }
    });
});

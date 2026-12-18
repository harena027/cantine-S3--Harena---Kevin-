document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form.reserver');
    if (!form) return;

    const lire = (name) => form.elements[name]?.value ?? '';

    function dateValide(valeur) {
        if (valeur.length !== 10 || valeur[4] !== '-' || valeur[7] !== '-') return null;

        const parties = valeur.split('-');
        if (
            parties.length !== 3 ||
            parties[0].length !== 4 ||
            parties[1].length !== 2 ||
            parties[2].length !== 2
        ) return null;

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

    function afficherErreur(message) {
        let zone = document.querySelector('.message.erreur');
        if (!zone) {
            zone = document.createElement('div');
            zone.className = 'message erreur';
            form.before(zone);
        }
        zone.textContent = message;
    }

    function validerR1() {
        const client = lire('client').trim();
        const couvertsTexte = lire('couverts').trim();
        const menu = lire('menu');

        if (client.length < 1 || client.length > 40) return false;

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

    function validerR2() {
        const debutTexte = lire('date_debut').trim();
        const finTexte = lire('date_fin').trim();
        const debut = dateValide(debutTexte);
        const fin = dateValide(finTexte);

        if (!debut || !fin || fin < debut) return false;

        const duree = (fin.getTime() - debut.getTime()) / 86400000 + 1;
        return duree <= 5;
    }

    function validerR3() {
        const dateJour = dateValide(lire('date_jour').trim());
        const debut = dateValide(lire('date_debut').trim());
        if (!dateJour || !debut) return false;

        const debutMinimum = new Date(dateJour);
        debutMinimum.setUTCDate(debutMinimum.getUTCDate() + 2);
        return debut >= debutMinimum;
    }

    function validerR4() {
        const debut = dateValide(lire('date_debut').trim());
        const fin = dateValide(lire('date_fin').trim());
        const couverts = Number(lire('couverts').trim());
        if (!debut || !fin || !Number.isInteger(couverts)) return false;

        const reservations = Array.from(document.querySelectorAll('tbody tr[data-statut="confirmee"]'));
        for (let jour = new Date(debut); jour <= fin; jour.setUTCDate(jour.getUTCDate() + 1)) {
            const jourTexte = jour.toISOString().slice(0, 10);
            const dejaReserves = reservations.reduce((total, ligne) => {
                if (ligne.dataset.dateDebut <= jourTexte && ligne.dataset.dateFin >= jourTexte) {
                    return total + Number(ligne.dataset.couverts);
                }
                return total;
            }, 0);

            if (dejaReserves + couverts > 120) return false;
        }

        return true;
    }

    function calculerMontant() {
        const debut = dateValide(lire('date_debut').trim());
        const fin = dateValide(lire('date_fin').trim());
        const dateJour = dateValide(lire('date_jour').trim());
        const couverts = Number(lire('couverts').trim());
        const prixMenu = Number(form.elements.menu.selectedOptions[0]?.dataset.prix);
        if (!debut || !fin || !dateJour || !Number.isSafeInteger(prixMenu)) return null;

        const jours = (fin.getTime() - debut.getTime()) / 86400000 + 1;
        const repas = couverts * jours;

        let montant = repas * prixMenu;
        const ecart = (debut.getTime() - dateJour.getTime()) / 86400000;
        if (ecart >= 2 && ecart <= 4) {
            montant += montant * 10 / 100;
        }

        if (repas >= 100) {
            montant -= montant * 10 / 100;
        }

        return Math.ceil(montant / 100) * 100;
    }

    form.addEventListener('submit', (event) => {
        if (!validerR1()) {
            event.preventDefault();
            afficherErreur('Refusé — R1');
            return;
        }

        if (!validerR2()) {
            event.preventDefault();
            afficherErreur('Refusé — R2');
            return;
        }

        if (!validerR3()) {
            event.preventDefault();
            afficherErreur('Refusé — R3');
            return;
        }

        if (!validerR4()) {
            event.preventDefault();
            afficherErreur('Refusé — R4');
            return;
        }

        const montant = calculerMontant();
        if (!Number.isSafeInteger(montant) || montant <= 0) {
            event.preventDefault();
            afficherErreur('Refusé — R5, R6, R7');
            return;
        }

        form.elements.montant.value = String(montant);
        form.elements.montant_affiche.value = new Intl.NumberFormat('fr-FR').format(montant);
    });

    document.querySelectorAll('form.annuler').forEach((formAnnulation) => {
        formAnnulation.addEventListener('submit', (event) => {
            const dateJourTexte = formAnnulation.elements.date_jour?.value.trim() ?? '';
            const dateJour = dateValide(dateJourTexte);
            const ligne = formAnnulation.closest('tr');

            if (!dateJour || !ligne || ligne.dataset.statut !== 'confirmee') {
                event.preventDefault();
                afficherErreur('Refusé — R8');
                return;
            }

            const debut = dateValide(ligne.dataset.dateDebut);
            if (!debut) {
                event.preventDefault();
                afficherErreur('Refusé — R8');
                return;
            }

            const ecart = (debut.getTime() - dateJour.getTime()) / 86400000;
            if (ecart < 0) {
                event.preventDefault();
                afficherErreur('Refusé — R8');
                return;
            }

            const montant = Number(ligne.dataset.montant);
            let pourcentage = 0;
            if (ecart >= 7) {
                pourcentage = 100;
            } else if (ecart >= 3) {
                pourcentage = 50;
            }

            const remboursement = Math.floor(montant * pourcentage / 100);

            let champRemboursement = formAnnulation.elements.remboursement;
            if (!champRemboursement) {
                champRemboursement = document.createElement('input');
                champRemboursement.type = 'hidden';
                champRemboursement.name = 'remboursement';
                formAnnulation.appendChild(champRemboursement);
            }
            champRemboursement.value = String(remboursement);
        });
    });
});

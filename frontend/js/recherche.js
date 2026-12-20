function activerRecherche(donnees) {
    // Filtrer les lignes sans recharger la page.
    const recherche = document.querySelector('#recherche');
    if (recherche) {
        const corps = document.querySelector('tbody');
        const lignes = Array.from(corps.rows);
        const resultat = document.querySelector('#resultats');
        const normaliser = texte => texte.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        recherche.addEventListener('input', () => {
            let nombre = 0;
            for (const ligne of lignes) {
                ligne.hidden = !normaliser(ligne.textContent).includes(normaliser(recherche.value.trim()));
                if (!ligne.hidden) nombre++;
            }
            resultat.textContent = nombre + (nombre > 1 ? ' résultats' : ' résultat');
        });

        // Un deuxième clic inverse le sens du tri.
        const ordre = new Intl.Collator('fr', { numeric:true, sensitivity:'base' });
        for (const bouton of document.querySelectorAll('.tri')) {
            bouton.addEventListener('click', () => {
                const colonne = bouton.parentElement;
                const i = colonne.cellIndex;
                const inverse = colonne.getAttribute('aria-sort') === 'ascending';
                document.querySelector('th[aria-sort]')?.removeAttribute('aria-sort');
                colonne.setAttribute('aria-sort', inverse ? 'descending' : 'ascending');
                lignes.sort((a,b) => ordre.compare(a.cells[i].dataset.valeur, b.cells[i].dataset.valeur) * (inverse ? -1 : 1));
                for (const ligne of lignes) corps.append(ligne);
            });
        }
    }
}

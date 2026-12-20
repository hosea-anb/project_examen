function activerMain(donnees) {
    // Actions communes aux pages.
    // Ces aides restent facultatives. PHP contrôle les données à l’enregistrement.
    const suppression = document.querySelector('.danger');
    if (suppression) {
        suppression.addEventListener('click', event => {
            if (!confirm(suppression.textContent + ' ?')) event.preventDefault();
        });
    }

    const imprimer = document.querySelector('#imprimer');
    if (imprimer) imprimer.addEventListener('click', () => window.print());

    for (const filtre of document.querySelectorAll('.filtres details')) {
        filtre.addEventListener('toggle',()=>{
            if (filtre.open) for (const voisin of document.querySelectorAll('.filtres details')) {
                if (voisin!==filtre) voisin.open=false;
            }
        });
    }
}

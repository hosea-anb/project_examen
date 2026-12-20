function activerDashboard(donnees) {
    // Montrer le détail du jour au survol des barres.
    for (const jour of document.querySelectorAll('#semaine a[href*="planning.html"][aria-label]')) {
        jour.title = jour.getAttribute('aria-label');
    }
}

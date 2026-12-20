// Le même profil sert de menu de gestion sur mobile.
function afficher(d) {
    let raccourcis = '';
    if (d.gestion) {
        for (const [cle, titre] of Object.entries(d.menu)) {
            raccourcis += `<a class="carte bar" href="${lien(cle)}">${h(titre)} <b>›</b></a>`;
        }
    }
    const moi = d.moi;
    main.innerHTML = `<div class="pile"><h1 class="bureau">${h(d.titre)}</h1>
        ${raccourcis}
        <section class="carte identite"><div class="bandeau">
        <span class="initiales" aria-hidden="true">${h(initiales(moi))}</span>
        <div><h2>${h(moi.prenom)} ${h(moi.nom)}</h2><p>${h(role(d))}</p></div></div>
        <dl><div><dt>Identifiant</dt><dd>${h(moi.login)}</dd></div>
        <div><dt>Adresse e-mail</dt><dd>${h(moi.email || 'Non renseignée')}</dd></div></dl>
        <form method="post"><button class="pale" name="action" value="sortir">Déconnexion</button></form>
        </section></div>`;
}

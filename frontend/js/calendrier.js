// Les filtres GET restent dans l’adresse pour conserver la semaine choisie.
function filtres(d) {
    let html = '';
    for (const [cle, nom] of Object.entries(d.filtres)) {
        const valeur = parametres.get(cle);
        html += `<details><summary class="${valeur ? 'actif' : ''}">Par ${h(nom)}</summary><div>`;
        if (cle === 'date') {
            html += `<input type="date" name="date" aria-label="Date" value="${h(valeur)}">`;
        } else {
            html += `<select name="${cle}" aria-label="${h(nom)}"><option value="">Tous</option>`;
            for (const [id, texte] of Object.entries(d.options[cle])) {
                html += `<option value="${id}" ${valeur === id ? 'selected' : ''}>${h(texte)}</option>`;
            }
            html += '</select>';
        }
        html += '<button>Filtrer</button></div></details>';
    }
    if (Object.keys(d.selection).length || parametres.get('date')) html += '<a class="lien" href="planning.html">Effacer</a>';
    return html;
}

function carteCalendrier(d, e) {
    let couleur = ['vert','lime','menthe','orange'][(e.id_matiere - 1) % 4];
    if (d.gestion && d.alertes[e.id_examen]) couleur = 'rouge';
    let html = `<details class="epreuve ${couleur}">
        <summary><time>${e.debut}</time> <b>${h(e.libelle)}</b>
        <small>${h(e.numero)} · ${h(e.classes)}</small></summary>
        <p>${e.debut} – ${e.fin} · ${h(e.type_examen)}</p>`;
    if (!d.etudiant) {
        for (const id of Object.keys(e.profs)) html += `<p>${h(d.options.id_enseignant[id])}</p>`;
    }
    if (d.gestion) html += `<a class="badge blanc" href="?id=${e.id_examen}">Modifier</a>`;
    return html + '</details>';
}

function afficher(d) {
    const dates = Object.keys(d.semaine);
    const debut = dateLocale(d.lundi);
    const fin = dateLocale(dates.at(-1));
    const premierMois = debut.getMonth() === fin.getMonth() ? '' : courts[debut.getMonth()];
    main.querySelector('#periode').textContent = `Semaine du ${debut.getDate()} ${premierMois} au ${fin.getDate()} ${mois[fin.getMonth()]} ${fin.getFullYear()}`;
    main.querySelector('.filtres').innerHTML = filtres(d);
    const url = new URLSearchParams(d.selection);
    url.set('semaine', decalage(d.lundi,-7));
    let fleches = `<a aria-label="Semaine précédente" href="?${h(url)}">‹</a>`;
    url.set('semaine', decalage(d.lundi,7));
    main.querySelector('.fleches').innerHTML = fleches + `<a aria-label="Semaine suivante" href="?${h(url)}">›</a>`;

    const grille = main.querySelector('.semaine');
    grille.style.setProperty('--jours',dates.length);
    let nombre = 0;
    for (const date of dates) {
        const jour = dateLocale(date);
        let html = `<section class="pile"><h3>${jours[jour.getDay()]} <span>${jour.getDate()}</span></h3>`;
        if (!d.semaine[date].length) html += '<small>—</small>';
        for (const e of d.semaine[date]) {
            html += carteCalendrier(d,e);
            nombre++;
        }
        grille.insertAdjacentHTML('beforeend',html + '</section>');
    }
    if (!nombre) main.insertAdjacentHTML('beforeend','<p class="carte">Aucune épreuve cette semaine pour cette sélection.</p>');
}

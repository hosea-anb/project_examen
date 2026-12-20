// Suivi des surveillances, alertes et historique des annulations.
function resume(e) {
    return `<small>${e.debut} – ${e.fin} · Salle ${h(e.numero)} · ${h(e.classes)}</small>`;
}

function alerte(d, id) {
    const e = d.avenir.find(item => item.id_examen == id) || d.annules[id];
    const urgent = d.alertes[id];
    const action = urgent ? 'Résoudre' : d.manque[id] ? 'Affecter' : 'Consulter';
    let profs = '';
    for (const [prof, rep] of Object.entries(e.profs)) {
        if (rep === 'INDISPONIBLE') profs += `<b>${h(d.enseignants[prof])}</b>`;
    }
    let bouton = `<a href="planning.html?id=${id}" class="bouton ${urgent ? 'danger' : 'pale'}">${action} →</a>`;
    if (d.annules[id]) bouton = '<span class="badge gris">Annulé</span>';
    return `<article class="carte bar alerte ${urgent ? 'rose' : ''}">${vignette(e)}
        <div class="libelle"><h3>${h(d.priorites[id])}</h3><p>${h(e.libelle)}</p>
        ${resume(e)}${profs}</div>${bouton}</article>`;
}

function surveillance(d, e) {
    let html = `<article class="carte"><div class="bar">${vignette(e)}
        <div class="libelle"><h3>${h(e.libelle)}</h3>${resume(e)}</div>`;
    if (page === 'annulations') return html + '<span class="badge gris">Annulé</span></div></article>';
    const [couleur, label] = etat(d,e.id_examen);
    const url = 'planning.html?id=' + e.id_examen;
    html += `<a class="badge ${couleur}" href="${url}">${label}</a></div>`;
    for (const [prof, rep] of Object.entries(e.profs)) {
        html += `<p>${h(d.enseignants[prof])} · ${reponses[rep]}</p>`;
    }
    return html + `<a class="lien" href="${url}">Modifier les affectations →</a></article>`;
}

function afficher(d) {
    let html = '';
    if (page === 'alertes') {
        for (const id of d.ordre) html += alerte(d,id);
        if (!html) html = '<div class="carte menthe">Aucune alerte en cours.</div>';
    } else {
        const liste = page === 'annulations' ? d.annules : d.avenir;
        for (const e of liste) html += surveillance(d,e);
        if (!html) html = '<div class="carte">Aucune épreuve à afficher.</div>';
    }
    main.querySelector('.pile').innerHTML = html;
}

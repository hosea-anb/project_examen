// Les étudiants et enseignants partagent le même format de carte.
function duree(minutes) {
    if (minutes < 60) return minutes + ' min';
    const reste = minutes % 60;
    return Math.floor(minutes / 60) + ' h' + (reste ? ' ' + reste : '');
}

function repondre(e, rep, premier) {
    let html = `<form method="post"><input type="hidden" name="examen" value="${e.id_examen}">`;
    if (!premier) html += `<details><summary>Ma réponse</summary><p>${h(e.classes)} · ${e.debut} – ${e.fin}</p>`;
    if (rep !== 'CONFIRME') html += '<button class="noir" name="action" value="CONFIRME">Confirmer ma présence</button> ';
    if (rep !== 'INDISPONIBLE') html += '<button class="pale" name="action" value="INDISPONIBLE">Signaler une indisponibilité</button>';
    if (!premier) html += '</details>';
    return html + '</form>';
}

function epreuve(d,e,premier) {
    const rep = e.profs[d.moi.id_enseignant];
    const couleur = {ATTENTE:'orange',CONFIRME:'lime',INDISPONIBLE:'rouge'}[rep] || 'lime';
    const jour = jourCourt(e.date_examen);
    let html = `<article class="carte ${premier ? 'vedette ' + couleur : 'suite'}">`;
    if (premier && d.etudiant) {
        const ecart = (Date.parse(e.date_examen) - Date.parse(d.maintenant.slice(0,10))) / 86400000;
        const quand = ecart === 0 ? 'aujourd’hui' : ecart === 1 ? 'demain' : 'dans ' + ecart + ' jours';
        html += `<div>Prochain examen ${quand}</div>`;
    } else if (premier) html += `<div>${jour} · ${e.debut} – ${e.fin}</div>`;
    html += `<div class="bar">${premier ? '' : vignette(e)}<div class="libelle"><h2>${h(e.libelle)}</h2>`;
    if (premier && d.etudiant) html += `${jour} · ${e.debut} · ${duree(e.duree)}<br>`;
    if (premier) html += 'Salle ' + h(e.numero) + (d.prof ? ' · ' + h(e.classes) : '');
    else html += `<small>${e.debut} – ${e.fin} · Salle ${h(e.numero)}</small>`;
    html += '</div>';
    if (!premier || (d.prof && rep !== 'ATTENTE')) {
        html += `<span class="badge ${premier ? 'blanc' : couleur}">${d.prof ? reponses[rep] : duree(e.duree)}</span>`;
    }
    html += '</div>';
    if (d.etudiant && premier) html += `<a class="ouvrir-jour" href="planning.html?date=${e.date_examen}">Voir le calendrier →</a>`;
    if (d.prof) html += repondre(e,rep,premier);
    return html + '</article>';
}

function afficher(d) {
    let html = '';
    for (const e of d.avenir) html += epreuve(d,e,e === d.avenir[0]);
    if (!html) html = '<div class="carte">Aucune épreuve à venir.</div>';
    if (d.passes.length) {
        html += '<details class="carte"><summary>Épreuves passées</summary>';
        for (const e of d.passes) {
            html += `<p>${h(e.libelle)} · ${jourCourt(e.date_examen)} · ${e.debut} · ${duree(e.duree)} · ${h(e.numero)} · ${h(e.classes)}</p>`;
        }
        html += '</details>';
    }
    main.querySelector('.pile').insertAdjacentHTML('beforeend', html);
}

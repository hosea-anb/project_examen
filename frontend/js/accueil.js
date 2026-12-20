// Prochaine épreuve ou état vide du tableau de bord.
function prochaine(d) {
    const e = d.avenir[0];
    if (!e) return `<div class="focus-examen"><div><h2>Aucune épreuve à venir</h2>
        <p>Utilisez « Nouvel examen » pour planifier une épreuve.</p></div></div>`;
    const date = e.date_examen;
    const enCours = date + ' ' + e.debut <= d.maintenant;
    return `<a class="focus-examen" href="planning.html?id=${e.id_examen}">
        <div class="almanach" aria-hidden="true"><b>${courts[dateLocale(date).getMonth()]}</b>
        <strong>${date.slice(-2)}</strong><i></i></div>
        <div><span class="surtitre">${enCours ? 'En cours' : 'Prochaine épreuve'}</span>
        <h2>${h(e.libelle)}</h2>
        <p>${jourCourt(date)} · ${e.debut} – ${e.fin}</p>
        <p>Salle ${h(e.numero)} · ${h(e.classes)}</p></div></a>`;
}

// La journée la plus chargée donne la hauteur de référence des barres.
function graphique(volume) {
    const dates = Object.keys(volume);
    const lundi = dates[0];
    const dimanche = dates[6];
    const maximum = Math.max(1,...Object.values(volume));
    let barres = '';
    for (const date of dates) {
        const nb = volume[date];
        const label = jourCourt(date) + ', ' + nb + (nb > 1 ? ' épreuves' : ' épreuve');
        barres += `<a href="planning.html?date=${date}" aria-label="${label}">
            <b>${nb}</b><span style="--taille:${Math.round(100 * nb / maximum)}%"></span>
            ${jours[dateLocale(date).getDay()]}</a>`;
    }
    return `<section class="charge" id="semaine">
        <div class="bar"><div><h2>Épreuves par jour</h2>
        <p>${jourCourt(lundi)} – ${jourCourt(dimanche)} ${dimanche.slice(0,4)}</p></div>
        <div class="passer">
        <a aria-label="Semaine précédente" href="?debut=${decalage(lundi,-7)}#semaine">‹</a>
        <a aria-label="Semaine suivante" href="?debut=${decalage(lundi,7)}#semaine">›</a></div></div>
        <div class="barres">${barres}</div></section>`;
}

function prochaines(d) {
    let html = `<section class="carte prochains"><div class="bar"><h2>Prochaines épreuves</h2>
        <a class="lien" href="planning.html">Calendrier →</a></div>`;
    if (!d.avenir.length) html += '<p>Aucune épreuve planifiée.</p>';
    for (const e of d.avenir.slice(0,5)) {
        const [couleur, label] = etat(d,e.id_examen);
        html += `<a class="ligne-examen" href="planning.html?id=${e.id_examen}">
            ${vignette(e)}<div><h3>${h(e.libelle)}</h3>
            <small>${e.debut} – ${e.fin} · ${h(e.numero)} · ${h(e.classes)}</small></div>
            <span class="badge ${couleur}">${label}</span><span aria-hidden="true">›</span></a>`;
    }
    return html + '</section>';
}

function couverture(d) {
    const reste = d.total - d.confirmes - d.enAttente;
    let action = '<div class="info">Aucune alerte de surveillance.</div>';
    if (d.priorite) {
        const e = d.avenir.find(item => item.id_examen == d.priorite);
        action = `<a class="a-faire" href="planning.html?id=${d.priorite}">
            <div><strong>${h(d.priorites[d.priorite])}</strong>
            <small>${h(e.libelle)} · ${jourCourt(e.date_examen)}</small></div>
            <b>${d.manque[d.priorite] ? 'Affecter' : 'Voir'} →</b></a>`;
    }
    return `<section class="carte couverture">
        <div class="bar"><h2>Surveillance</h2><a class="lien" href="suivi.html">Détails →</a></div>
        <div class="distribution">
        <div class="anneau" style="--ok:${d.pourcent}%;--attente:${d.limite}%;--reste:${d.total ? '#ff855a' : '#e1ebe5'}">
        <div><strong>${d.total ? Math.round(d.pourcent) + '%' : '—'}</strong><span>confirmé</span></div></div>
        <div class="legende"><div>Confirmées <b>${d.confirmes}</b></div>
        <div>En attente <b>${d.enAttente}</b></div><div>À couvrir <b>${reste}</b></div></div></div>
        ${action}</section>`;
}

function afficher(d) {
    main.querySelector('#date').textContent = jourCourt(d.maintenant.slice(0,10)) + ' ' + d.maintenant.slice(0,4) + ' · ' + role(d);
    main.querySelector('.panorama').innerHTML = prochaine(d) + graphique(d.volume);
    for (const [cible, label, valeur, icone] of d.stats) {
        main.querySelector('.indicateurs').insertAdjacentHTML('beforeend',
            `<a href="${lien(cible)}"><span class="picto ${icone}" aria-hidden="true"><i></i></span>
            <div><strong>${valeur}</strong><span>${h(label)}</span></div></a>`);
    }
    main.querySelector('.bilan').innerHTML = prochaines(d) + couverture(d);
    activerDashboard();
}

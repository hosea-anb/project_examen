// Réutiliser les mêmes champs pour ajouter et modifier une fiche.
function champ(d, nom, label) {
    const types = {email:'email',date_naissance:'date',date_examen:'date',heure_debut:'time',
                   effectif:'number',capacite:'number',coefficient:'number',duree:'number'};
    const type = types[nom] || 'text';
    const requis = d.obligatoires.includes(nom) ? 'required' : '';
    let valeur = d.fiche[nom] ?? ({coefficient:1,duree:90}[nom] ?? '');
    if (nom === 'heure_debut') valeur = valeur.slice(0,5);

    let html = `<label>${h(label)} ${requis ? '*' : ''}`;
    if (d.options[nom]) {
        html += `<select name="${nom}" ${requis}><option value="">—</option>`;
        for (const [id, texte] of Object.entries(d.options[nom])) {
            html += `<option value="${id}" ${id == valeur ? 'selected' : ''}>${h(texte)}</option>`;
        }
        html += '</select>';
    } else {
        let limite = '';
        if (type === 'number') limite = nom === 'effectif' ? 'min="0"' : 'min="1"';
        if (nom === 'coefficient') limite = 'min="0.01" step="0.01"';
        html += `<input type="${type}" name="${nom}" value="${h(valeur)}" ${requis} ${limite}>`;
    }
    return html + '</label>';
}

function compteEtudiant(compte) {
    const actif = Number(compte?.actif) === 1;
    let html = `<div>Identifiant de connexion
        <p><b>${h(compte?.login ?? 'Prénom-NOM.emsi')}</b></p>
        <small>${compte ? 'Identifiant conservé lors des modifications.' : 'Généré à l’enregistrement. Un numéro distingue les homonymes.'}</small></div>
        <label>Mot de passe personnel
        <input type="password" name="mot_de_passe" autocomplete="new-password" minlength="8" placeholder="8 caractères minimum">
        <small>${actif ? 'Vide pour garder le mot de passe actuel.' : 'Sans mot de passe, l’identifiant est réservé et la connexion reste désactivée.'}</small></label>`;
    if (actif) html += '<label class="case"><input type="checkbox" name="suspendre" value="1"> Retirer l’accès et conserver l’identifiant</label>';
    return html;
}

function matieres(d) {
    let html = '<fieldset><legend>Matières enseignées</legend>';
    for (const [id, nom] of Object.entries(d.options.id_matiere)) {
        const coche = d.cours.includes(Number(id)) ? 'checked' : '';
        html += `<label class="case"><input type="checkbox" name="matieres[]" value="${id}" ${coche}> ${h(nom)}</label>`;
    }
    return html + '</fieldset>';
}

function affectations(d) {
    let html = '<p id="fin" aria-live="polite"></p><fieldset><legend>Groupes concernés *</legend>';
    for (const g of d.effectifs) {
        const id = g.id_groupe;
        const coche = d.groupes.includes(id) ? 'checked' : '';
        html += `<label class="case"><input type="checkbox" name="groupes[]" value="${id}" data-total="${g.effectif}" ${coche}>
            ${h(d.options.id_groupe[id])} (${g.effectif})</label>`;
    }
    html += '<p id="total"></p></fieldset><fieldset><legend>Surveillance</legend>';
    if (d.id) html += '<small>Après modification, les surveillants devront confirmer à nouveau.</small>';
    html += '<div class="grille">';
    for (const [id, nom] of Object.entries(d.options.id_enseignant)) {
        const rep = reponses[d.reponsesActuelles[id]];
        html += `<label>${h(nom)} ${rep ? ' · ' + rep : ''}<select name="surveillants[${id}]">
            <option value="">Non affecté</option>`;
        for (const choix of ['PRINCIPAL','SECONDAIRE']) {
            html += `<option ${d.profs[id] === choix ? 'selected' : ''}>${choix}</option>`;
        }
        html += '</select></label>';
    }
    return html + '</div></fieldset>';
}

function afficherFormulaire(d) {
    if (d.indisponible) {
        main.innerHTML = '<p>Cette fiche est indisponible.</p>';
        return;
    }
    const examen = d.table === 'examen';
    let formulaire = '<form id="fiche" class="carte" method="post"><div class="grille">';
    for (const [nom, label] of Object.entries(d.champs)) formulaire += champ(d, nom, label);
    if (d.table === 'etudiant') formulaire += compteEtudiant(d.compte);
    if (d.table === 'utilisateur') {
        formulaire += `<label>Mot de passe ${d.id ? '(vide pour conserver)' : '*'}
            <input type="password" name="mot_de_passe" minlength="8" ${d.id ? '' : 'required'}></label>`;
    }
    formulaire += '</div>';
    if (examen) formulaire += affectations(d);
    if (d.table === 'enseignant') formulaire += matieres(d);
    formulaire += '<p>* Champ obligatoire</p><div class="bar"><button name="action" value="sauver">Enregistrer</button>';
    if (d.id) formulaire += `<button class="danger" name="action" value="retirer" formnovalidate>${examen ? 'Annuler l’examen' : 'Supprimer'}</button>`;
    formulaire += '</div></form>';

    if (!examen) {
        main.innerHTML = `<a href="${lien(page)}">← ${h(d.titre)}</a>
            <h1>${d.id ? 'Modifier la fiche n°' + d.id : 'Ajouter une fiche'}</h1>${formulaire}`;
        return;
    }
    main.innerHTML = `<div class="bar haut"><div><h1>${d.id ? 'Modifier un examen' : 'Planifier un examen'}</h1>
        <p>Les conflits sont vérifiés pendant la saisie</p></div>
        <button form="fiche" name="action" value="sauver">Enregistrer</button></div>
        <div class="duo planifier">${formulaire}
        <section class="pile indications"><div class="apercu" id="apercu" hidden>
        <span class="surtitre">Aperçu de l’épreuve</span><h2></h2><p></p>
        <div class="bar"><b></b><span></span></div>
        <progress value="0" max="1" aria-label="Places occupées"></progress></div>
        <div class="pile" id="controle" aria-live="polite"></div></section></div>`;
    activerExamen(d);
}

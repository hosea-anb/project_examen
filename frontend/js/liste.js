// Les libellés des colonnes dépendent de la rubrique.
function colonnes(d) {
    if (page === 'journal') return {instant:'Date (UTC)',auteur:'Compte',operation:'Action',objet:'Objet',reference_id:'N°'};
    if (page === 'etudiant') return {login:'Identifiant',acces:'Accès',matricule:'Matricule',prenom:'Prénom',nom:'Nom',id_groupe:'Groupe'};
    return d.champs;
}

function cellule(d, ligne, nom) {
    const valeur = ligne[nom];
    const texte = d.options?.[nom]?.[valeur] ?? valeur;
    let contenu = h(texte ?? '—');
    if (nom === 'acces') {
        const couleur = valeur === 'Autorisé' ? 'lime' : 'gris';
        contenu = `<span class="badge ${couleur}">${h(valeur)}</span>`;
    }
    if (nom === 'login' && valeur) {
        contenu = `<span class="avatar" aria-hidden="true">${h(initiales(ligne))}</span>${h(valeur)}`;
    }
    return `<td data-valeur="${h(texte)}">${contenu}</td>`;
}

function afficher(d) {
    const titres = colonnes(d);
    let entete = '';
    for (const titre of Object.values(titres)) {
        entete += `<th><button type="button" class="tri">${h(titre)}</button></th>`;
    }
    if (page !== 'journal') entete += '<th>Action</th>';
    main.querySelector('thead').innerHTML = '<tr>' + entete + '</tr>';
    let lignes = '';
    for (const ligne of d.liste) {
        let cellules = '';
        for (const nom of Object.keys(titres)) cellules += cellule(d, ligne, nom);
        if (page !== 'journal') {
            cellules += `<td><a href="?id=${ligne['id_' + d.table]}">Modifier</a></td>`;
        }
        lignes += '<tr>' + cellules + '</tr>';
    }
    main.querySelector('tbody').innerHTML = lignes;
    main.querySelector('#resultats').textContent = d.liste.length + ' résultat' + (d.liste.length > 1 ? 's' : '');
    if (!d.liste.length) main.querySelector('.defile').insertAdjacentHTML('beforeend','<p>Aucune donnée enregistrée.</p>');
    activerRecherche();
}

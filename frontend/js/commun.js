// Outils de présentation utilisés sur plusieurs pages.
const main = document.querySelector('main');
const page = document.body.dataset.page;
const api = '../../backend/api/examens.php';
const parametres = new URLSearchParams(location.search);
parametres.set('page', page);

const jours = ['Dim','Lun','Mar','Mer','Jeu','Ven','Sam'];
const mois = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
const courts = ['janv.','févr.','mars','avr.','mai','juin','juil.','août','sept.','oct.','nov.','déc.'];
const reponses = {ATTENTE:'À confirmer', CONFIRME:'Confirmé', INDISPONIBLE:'Indisponible'};

// Afficher les données en texte, même si un nom contient des caractères HTML.
function h(valeur) {
    return String(valeur ?? '').replaceAll('&','&amp;').replaceAll('<','&lt;')
        .replaceAll('>','&gt;').replaceAll('"','&quot;').replaceAll("'",'&#39;');
}

function dateLocale(date) {
    return new Date(date + 'T12:00');
}

function jourCourt(date) {
    const t = dateLocale(date);
    return jours[t.getDay()] + ' ' + t.getDate() + ' ' + courts[t.getMonth()];
}

function decalage(date, nombre) {
    const t = dateLocale(date);
    t.setDate(t.getDate() + nombre);
    return t.toISOString().slice(0,10);
}

function vignette(e) {
    const date = e.date_examen;
    return `<time class="date-carte ton${e.id_matiere % 4}" datetime="${date}">
        <b>${date.slice(-2)}</b>${courts[dateLocale(date).getMonth()]}</time>`;
}

function etat(d, id) {
    if (d.alertes[id]) return ['rouge','Indisponible'];
    if (d.manque[id]) return ['orange','Sans surveillant'];
    if (d.attente[id]) return ['orange','À confirmer'];
    return ['lime','Confirmé'];
}

function lien(cle) {
    if (cle === 'nouveau') return 'planning.html?id=0';
    return cle + '.html';
}

function role(d) {
    if (d.etudiant) return 'Étudiant · ' + d.classe;
    if (d.prof) return 'Enseignant';
    return d.admin ? 'Administration' : 'Gestionnaire';
}

function initiales(personne) {
    return (personne.prenom.slice(0,1) + personne.nom.slice(0,1)).toUpperCase();
}

function liens(menu, actif, compteur) {
    let html = '';
    for (const [cle, titre] of Object.entries(menu)) {
        const nom = cle === 'utilisateur' ? 'Utilisateurs' : titre;
        let badge = '';
        if (cle === 'alertes' && compteur) badge = `<span class="compteur">${compteur}</span>`;
        html += `<a class="${actif === cle ? 'actif' : ''}" href="${lien(cle)}">${h(nom)}${badge}</a>`;
    }
    return html;
}

function navigation(d) {
    const mobile = d.gestion ? {accueil:'Accueil',alertes:'Alertes',planning:'Planning',gestion:'Gestion'} : d.menu;
    const onglet = mobile[page] && !d.edition ? page : 'gestion';
    const espace = d.etudiant ? 'Espace étudiant' : d.prof ? 'Espace enseignant' : role(d);
    const titre = d.edition ? 'Édition' : d.prof && page === 'missions' ? 'Mes surveillances' : d.titre;
    main.insertAdjacentHTML('beforebegin', `
        <aside>
            <a class="marque" href="${lien(Object.keys(d.menu)[0])}" aria-label="Accueil EMSI Exams">
                <img src="../images/logo-emsi.png" alt="EMSI – École Marocaine des Sciences de l’Ingénieur" width="364" height="79">
            </a>
            <div class="espace">${h(espace)}</div>
            <nav>${liens(d.menu, d.actif, d.compteur)}</nav>
            <form method="post"><small>${h(d.moi.login)}</small>
            <button class="sortir" name="action" value="sortir">Déconnexion</button></form>
        </aside>
        <header><div>EMSI Exams · ${h(role(d))}</div><h1>${h(titre)}</h1></header>
        <footer>${liens(mobile, onglet)}</footer>`);
}

// Une réponse de l’API contient des données, une erreur ou la prochaine page.
function rediriger(destination) {
    const [nom, ...filtres] = destination.split('&');
    location.replace(lien(nom) + (filtres.length ? '?' + filtres.join('&') : ''));
}

function erreur(message) {
    main.hidden = false;
    main.querySelector('.erreur')?.remove();
    main.insertAdjacentHTML('afterbegin', `<p class="erreur" role="alert">${h(message)}</p>`);
    main.querySelector('.erreur').scrollIntoView({block:'center'});
}

async function envoyer(event, jeton) {
    if (event.target.method !== 'post') return;
    event.preventDefault();
    const formulaire = event.target;
    if (formulaire.dataset.envoi) return;
    const valeurs = new FormData(formulaire);
    valeurs.set('jeton', jeton);
    if (event.submitter?.name) valeurs.set(event.submitter.name, event.submitter.value);
    formulaire.dataset.envoi = 'oui';
    try {
        const resultat = await fetch(api + '?' + parametres, {method:'POST', body:valeurs});
        const d = await resultat.json();
        if (d.destination) return rediriger(d.destination);
        erreur(d.erreur);
    } catch {
        erreur('Envoi impossible. Vérifie la connexion au serveur.');
    }
    delete formulaire.dataset.envoi;
}

async function demarrer() {
    let d;
    try {
        const resultat = await fetch(api + '?' + parametres, {cache:'no-store'});
        d = await resultat.json();
    } catch {
        erreur('Chargement impossible. Vérifie Apache et MariaDB.');
        return;
    }
    if (d.erreur) return erreur(d.erreur);
    if (d.destination) return rediriger(d.destination);

    document.body.className = !d.moi ? 'entree' : d.gestion ? 'administration' : 'perso';
    document.title = d.titre + ' · EMSI Exams';
    if (d.moi) navigation(d);

    // Chaque page charge son propre fichier contenant afficher().
    if (d.edition) afficherFormulaire(d);
    else afficher(d);
    main.hidden = false;
    if (d.info) main.insertAdjacentHTML('afterbegin', `<p class="info">${h(d.info)}</p>`);
    document.addEventListener('submit', event => envoyer(event, d.jeton));
    activerMain();
    if (location.hash === '#semaine') document.querySelector('#semaine')?.scrollIntoView();
    document.body.dataset.pret = 'oui';
}

window.addEventListener('pageshow', event => {
    if (event.persisted) location.reload();
});
demarrer();

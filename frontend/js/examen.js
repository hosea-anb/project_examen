function activerExamen(donnees) {
    // Calculer la fin et vérifier les disponibilités.
    const fin = document.querySelector('#fin');
    if (fin) {
        function calculer() {
            const heure = document.querySelector('[name=heure_debut]').value;
            const duree = Number(document.querySelector('[name=duree]').value);
            const [h, m] = heure.split(':').map(Number);
            const minutes = h * 60 + m + duree;
            fin.textContent = '';
            if (heure && duree > 0) {
                fin.textContent = minutes > 1440 ? 'Fin après minuit, créneau impossible.' :
                    'Fin prévue à ' + Math.floor(minutes / 60) + ' h ' + String(minutes % 60).padStart(2,'0');
            }
            let total = 0;
            for (const groupe of document.querySelectorAll('[data-total]:checked')) {
                total += Number(groupe.dataset.total);
            }
            document.querySelector('#total').textContent = total + ' places nécessaires';
        }
        document.addEventListener('input', calculer);
        calculer();
    }

    // Vérification immédiate dans le formulaire. PHP revérifie à l’enregistrement.
    const controle = document.querySelector('#controle');
    if (controle) {
        const {examens, salles} = donnees;
        const form = document.querySelector('#fiche');
        function minutes(heure) {
            const [h,m] = heure.split(':').map(Number);
            return h*60+m;
        }
        function heure(t) {
            return String(Math.floor(t/60)).padStart(2,'0')+':'+String(t%60).padStart(2,'0');
        }
        function carte(titre, texte, couleur='', choisir=null) {
            const bloc = document.createElement('div');
            bloc.className = 'carte bar '+couleur;
            const contenu = document.createElement('div');
            const nom = document.createElement('h3');
            nom.textContent = titre;
            const note = document.createElement('small');
            note.textContent = texte;
            contenu.append(nom,note);
            bloc.append(contenu);
            if (choisir) {
                const bouton = document.createElement('button');
                bouton.className='badge lime';
                bouton.textContent='Choisir';
                bouton.onclick=choisir;
                bloc.append(bouton);
            }
            controle.append(bloc);
        }
        function verifier() {
            controle.replaceChildren();
            const saisie=new FormData(form);
            const date=saisie.get('date_examen');
            const debut=minutes(saisie.get('heure_debut'));
            const duree=Number(saisie.get('duree'));
            const salle=salles.find(s=>s.id_salle==saisie.get('id_salle'));
            const groupes=saisie.getAll('groupes[]').map(Number);
            const profs=[...form.querySelectorAll('select[name^=surveillants]')].filter(p=>p.value);
            const total=[...form.querySelectorAll('[data-total]:checked')].reduce((n,g)=>n+Number(g.dataset.total),0);
            const apercu=document.querySelector('#apercu');
            apercu.hidden=false;
            const matiere=form.elements.id_matiere;
            apercu.querySelector('h2').textContent=matiere.value ? matiere.selectedOptions[0].textContent : 'Matière à choisir';
            const jourChoisi=date ? new Date(date+'T12:00').toLocaleDateString('fr-FR',{dateStyle:'medium'}) : 'Date à choisir';
            const plage=Number.isFinite(debut) && duree>0 && debut+duree<=1440 ? heure(debut)+' – '+heure(debut+duree) : 'Horaire à préciser';
            apercu.querySelector('p').textContent=jourChoisi+' · '+plage;
            apercu.querySelector('b').textContent=salle ? 'Salle '+salle.numero : 'Salle à choisir';
            apercu.querySelector('.bar span').textContent=total+(salle?' / '+salle.capacite:'')+' places';
            const jauge=apercu.querySelector('progress');
            jauge.max=salle ? salle.capacite : 1;
            jauge.value=salle ? total : 0;
            apercu.classList.toggle('plein',Boolean(salle && total>salle.capacite));
            if (!date || !Number.isFinite(debut) || !salle || duree<=0) {
                carte('Disponibilités','Choisissez une date, une heure, une durée et une salle.','menthe');
                return;
            }
            const jour=examens.filter(e=>e.date===date);
            function problemes(s,t) {
                const erreurs=[];
                if (t+duree>1440) erreurs.push('Fin après minuit');
                if (total>s.capacite) erreurs.push(total+' étudiants pour '+s.capacite+' places');
                for (const e of jour) {
                    if (minutes(e.fin)<=t || minutes(e.debut)>=t+duree) continue;
                    const detail=' · '+e.nom+' de '+e.debut+' à '+e.fin;
                    if (e.salle===s.id_salle) erreurs.push('Salle '+s.numero+' occupée'+detail);
                    if (e.groupes.some(g=>groupes.includes(g))) erreurs.push('Groupe déjà pris'+detail);
                    if (profs.some(p=>e.profs.includes(Number(p.name.match(/\d+/)[0])))) erreurs.push('Surveillant déjà pris'+detail);
                }
                return erreurs;
            }
            const erreurs=problemes(salle,debut);
            if (erreurs.length) {
                carte(erreurs.length===1?'1 conflit détecté':erreurs.length+' conflits détectés',erreurs.join(' / '),'rouge');
                const titre=document.createElement('h2');
                titre.textContent='Solutions proposées';
                controle.append(titre);
                function proposer(s,t) {
                    carte('Salle '+s.numero+' · '+heure(t),s.capacite+' places','',()=>{
                        form.elements.id_salle.value=s.id_salle;
                        form.elements.heure_debut.value=heure(t);
                        form.dispatchEvent(new Event('input',{bubbles:true}));
                    });
                }
                const autre=salles.find(s=>!problemes(s,debut).length);
                if (autre) proposer(autre,debut);
                let t=debut+15;
                while (t+duree<=1440 && problemes(salle,t).length) t+=15;
                if (t+duree<=1440) proposer(salle,t);
                else if (!autre) carte('Aucune solution directe','Modifiez la date ou les ressources.');
            } else {
                carte('Aucun conflit détecté','Salle '+salle.numero+' disponible de '+heure(debut)+' à '+heure(debut+duree),'menthe');
                carte('Groupes concernés',groupes.length?total+' places nécessaires sur '+salle.capacite:'Sélectionnez au moins un groupe.');
                carte('Surveillance',profs.length?profs.length+' disponible(s)':'Aucun surveillant affecté',profs.length?'':'jaune');
            }
        }
        form.addEventListener('input',verifier);
        verifier();
    }
}

'use strict';
function field(k,t,r,login=false){
 const v=r[k]??'';
 let label=labels[k],control;
 if(t==='liste'){
   const target=links[k];
   return '<fieldset><legend>'+label+(k==='groupes'?' *':'')+'</legend>'+ (db[target].map(o=>{
     const id=o[key(target)];
     return '<label><input name="'+k+'" type="checkbox" value="'+esc(id)+'" '+(v.includes(id)?'checked':'')+'>'+esc(name(target,o))+'</label>';
   }).join('')||'Aucune fiche disponible.')+'</fieldset>';
 }
 const required=!(t<0||t==='option'||t==='date'||(t==='secret'&&r.id_utilisateur));
 const attrs=' name="'+k+'" '+(required?'required':'');
 if(t==='ref'||t==='option'){
    control='<select'+attrs+'>'+options(k.slice(3),v,t==='option'?'Aucun':'Sélectionner…')+'</select>';
 }else{
    let type={jour:'date',date:'date',heure:'time',secret:'password',positif:'number',effectif:'number',decimal:'number'}[t]||(k==='email'?'email':k==='telephone'?'tel':'text');
    let extra=typeof t==='number'?'maxlength="'+Math.abs(t)+'"':'';
    if(type==='number')extra=t==='decimal'?'min=".01" max="99.99" step=".01"':'min="'+(t==='effectif'?0:1)+'" max="9999"';
    if(t==='date')extra='max="'+iso(new Date())+'"';
    if(t==='secret'){
       extra=login?'autocomplete="current-password"':'autocomplete="new-password" minlength="10" maxlength="72"';
       if(!login)label+=required?' (10 caractères min.)':' (vide si inchangé)';
    }
    control='<input'+attrs+' type="'+type+'" value="'+esc(v)+'" '+extra+'>';
 }
 return '<label>'+label+(required?' *':'')+control+'</label>';
}
function openForm(action,id){
 const login=action==='login',remove=action==='remove';
 const r=id?find(page,id):{};
 const fields=login?{login:50,mot_de_passe:'secret'}:db.schema[page];
 const title=login?'Connexion':remove?(calendar()?'Annuler l’examen ?':'Supprimer cette fiche ?'):calendar()?(id?'Modifier l’examen':'Planifier un examen'):(id?'Modifier':'Ajouter')+' · '+titles[page];
 const target=calendar()&&id?name('matiere',find('matiere',r.id_matiere))+' · '+fmt(r.date_examen)+' à '+r.heure_debut:remove?Object.keys(fields).slice(0,2).map(k=>r[k]).join(' '):'';
 form.innerHTML='<div class="bar"><h2 id="titre">'+title+'</h2>'+button('close','Fermer','close','square')+'</div>'+
 (remove?'<p>'+esc(target)+'</p>Cette action est définitive.':'<div class="fields '+(login?'single':'')+'">'+Object.entries(fields).map(([k,t])=>field(k,t,r,login)).join('')+'</div>')+
 '<div id="err" role="alert"></div><footer>'+button('close','Retour')+'<button class="primary '+(remove?'red':'')+'">'+(login?'Se connecter':remove?'Confirmer':'Enregistrer')+'</button></footer>';
 dialog.showModal();
 form.onsubmit=async e=>{
    e.preventDefault();
    const fd=new FormData(form),body={action:login?'connexion':remove?(calendar()?'annuler':'supprimer'):'sauver',table:page};
    if(id)body.id=id;
    const submit=form.querySelector('[type=submit],footer .primary');
    try{
      if(!remove)for(const [k,t] of Object.entries(fields)){
        const v=t==='liste'?fd.getAll(k):fd.get(k);
        if(k==='groupes'&&!v.length)throw Error('Sélectionnez au moins une classe.');
        if(typeof t==='number'&&((t>0&&!v.trim())||new TextEncoder().encode(v.trim()).length>Math.abs(t)))throw Error(labels[k]+' invalide. Limite de '+Math.abs(t)+' octets.');
        if(t==='secret'&&!login&&v&&(v.trim().length<10||new TextEncoder().encode(v).length>72))throw Error('Vérifiez la longueur du mot de passe.');
        body[k]=v;
      }
      if(!remove&&!login&&page==='utilisateur'&&(find('role',body.id_role).libelle==='ENSEIGNANT')!==!!body.id_enseignant)throw Error('Associez un enseignant uniquement pour le rôle Enseignant.');
      if(!remove&&!login&&calendar()){
         const [h,m]=body.heure_debut.split(':').map(Number);
         if(h*60+m+Number(body.duree)>1440)throw Error('Fin après minuit.');
         const total=body.groupes.reduce((n,g)=>n+Number(find('groupe',g).effectif),0);
         const cap=find('salle',body.id_salle).capacite;
         if(total>cap)throw Error('Capacité insuffisante pour '+name('matiere',find('matiere',body.id_matiere))+' ('+total+' étudiants, '+cap+' places).');
      }
      submit.disabled=true;
      await api(body);
      dialog.close();
      if(login||calendar()){filter={};anchor=body.date_examen||''}
      search='';
      await refresh();
      $('#toast').textContent=login?'Connexion réussie':remove?(calendar()?'Examen annulé':'Fiche supprimée'):'Enregistrement réussi';
      clearTimeout(timer);
      timer=setTimeout(()=>$('#toast').textContent='',3200);
    }catch(e){error(e)}finally{submit.disabled=false}
 };
}
document.addEventListener('click',async e=>{
 const btn=e.target.closest('[data-act]');
 if(!btn)return;
 const {act,id}=btn.dataset;
 try{
   switch(act){
    case 'close':dialog.close();return;
    case 'login':case 'add':case 'edit':case 'remove':openForm(act,id);return;
    case 'logout':await api({action:'sortie'});location.reload();return;
    case 'tab':page=id;filter=db.user?{}:{groupe:filter.groupe};anchor=search='';render();return;
    case 'reset':filter={};anchor='';await refresh();return;
    case 'week':week=true;break;
    case 'list':week=false;break;
    case 'prev':case 'next':case 'today':
      anchor=act==='today'?iso(new Date()):shift(anchor,act==='prev'?-7:7);
      filter.date='';render();return;
   }
   results();
 }catch(e){error(e)}
});
app.addEventListener('input',e=>{if(e.target.id==='search'){search=e.target.value;results()}});
app.addEventListener('change',e=>{
 const t=e.target.dataset.filter;
 if(!t)return;
 filter[t]=e.target.value;
 anchor='';
 if(!db.user&&t==='groupe'){
    $('#results').textContent='Chargement…';
    refresh().catch(error);
 }else results();
});
refresh().catch(error);

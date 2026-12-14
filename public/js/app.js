'use strict';
const $=s=>document.querySelector(s);
const app=$('#app'), dialog=$('dialog'), form=$('#form');
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const paths={
 calendar:'M4 5h16v16H4z M8 3v4m8-4v4M4 11h16M8 15h2m4 0h2',
 list:'M8 6h13M8 12h13M8 18h13M3 6h.5M3 12h.5M3 18h.5',
 plus:'M12 5v14M5 12h14',edit:'M4 16L17 3l4 4L8 20l-5 1zM14 6l4 4',
 close:'M6 6l12 12M18 6L6 18',reset:'M4 10a8 8 0 1 1 1 7M4 4v6h6',
 next:'M9 5l7 7-7 7',prev:'M15 5l-7 7 7 7',user:'M4 21v-2a8 6 0 0 1 16 0v2 M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0',
 clock:'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M12 6v6l4 2',
 room:'M3 21h18M6 21V4h12v17M14 13h1',book:'M12 6Q7 3 2 5v14q5-2 10 1 5-3 10-1V5q-5-2-10 1v14',
 group:'M2 20v-2a7 5 0 0 1 14 0v2M13 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M17 4q6 3 0 6m1 4q4 1 4 6',
 trash:'M3 6h18M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7m4-7v7'
};
const icon=k=>'<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24"><path d="'+paths[k]+'"/></svg>';
const titles={examen:'Planning des examens',mine:'Mes surveillances',utilisateur:'Comptes',etudiant:'Étudiants',groupe:'Classes',filiere:'Filières',enseignant:'Enseignants',matiere:'Matières',salle:'Salles'};
const labels={nom:'Nom',prenom:'Prénom',email:'Adresse électronique',telephone:'Téléphone',libelle:'Libellé',nom_groupe:'Nom de la classe',niveau:'Niveau',effectif:'Effectif',id_filiere:'Filière',code:'Code',coefficient:'Coefficient',numero:'Numéro',capacite:'Capacité',batiment:'Bâtiment',type_salle:'Type de salle',matricule:'Matricule',date_naissance:'Date de naissance',id_groupe:'Classe',grade:'Grade',specialite:'Spécialité',matieres:'Matières enseignées',login:'Identifiant',id_role:'Rôle',id_enseignant:'Enseignant associé',mot_de_passe:'Mot de passe',id_matiere:'Matière',type_examen:'Type d’épreuve',date_examen:'Date',heure_debut:'Heure de début',duree:'Durée (min)',id_salle:'Salle',groupes:'Classes',surveillants:'Surveillants'};
const roles={ADMINISTRATEUR:'Administrateur',GESTIONNAIRE:'Gestionnaire',ENSEIGNANT:'Enseignant'};
const statuses={PLANIFIE:'Planifié',MODIFIE:'Modifié',ANNULE:'Annulé'};
const links={matieres:'matiere',groupes:'groupe',surveillants:'enseignant'};
let db={},page='examen',week=false,anchor='',search='',filter={},timer,version=0;
const manage=()=>db.user?.profil==='GESTIONNAIRE';
const admin=()=>db.user?.profil==='ADMINISTRATEUR';
const calendar=()=>['examen','mine'].includes(page);
const key=t=>'id_'+t;
const find=(t,id)=>db[t]?.find(r=>r[key(t)]==id);
function name(t,r){
 if(!r)return '—';
 switch(t){
 case 'role':return roles[r.libelle]||r.libelle;
 case 'groupe':return r.nom_groupe+' · '+name('filiere',find('filiere',r.id_filiere));
 case 'salle':return r.numero+' · '+r.capacite+' places';
 case 'enseignant':return r.prenom+' '+r.nom;
 case 'matiere':return r.code+' · '+r.libelle;
 default:return r.libelle;
 }
}
function options(t,v,empty){
 return (empty?'<option value="">'+empty+'</option>':'')+db[t].map(r=>'<option value="'+esc(r[key(t)])+'" '+(r[key(t)]==v?'selected':'')+'>'+esc(name(t,r))+'</option>').join('');
}
const button=(a,label,i='',c='',id='')=>'<button type="button" class="'+c+'" data-act="'+a+'" data-id="'+esc(id)+'" aria-label="'+esc(label)+'" title="'+esc(label)+'">'+(i?icon(i):'')+(c.includes('square')?'':esc(label))+'</button>';
async function api(body){
 const res=await fetch('api.php'+(!body&&filter.groupe?'?classe='+encodeURIComponent(filter.groupe):''),body?{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':db.csrf},body:JSON.stringify(body)}:{});
 const result=await res.json().catch(()=>{throw Error('Réponse invalide. Vérifiez le serveur PHP.')});
 if(!res.ok)throw Error(result.erreur||'Opération impossible.');
 return result;
}
function error(e){
 const box=dialog.open?$('#err'):$('#message');
 box.textContent=e instanceof TypeError?'Connexion au serveur impossible.':e.message;
}
async function refresh(){
 const n=++version;
 let data=await api();
 if(!data.user&&!filter.groupe&&data.groupe.length){
   if(n!==version)return;
   filter.groupe=data.groupe[0].id_groupe;
   data=await api();
 }
 if(n!==version)return;
 db=data;
 if(!admin()&&!calendar()||page==='mine'&&db.user?.profil!=='ENSEIGNANT')page='examen';
 $('#message').textContent='';
 render();
}
function render(){
 const u=db.user;
 const tabs=['examen',...(admin()?Object.keys(db.schema).filter(t=>t!=='examen'):u?.profil==='ENSEIGNANT'?['mine']:[])];
 $('nav').innerHTML=tabs.map(t=>button('tab',t==='examen'?'Planning':titles[t],'',page===t?'active':'',t)).join('');
 $('#account').innerHTML=u?'<span>'+esc(u.prenom+' '+u.nom)+'<small>'+roles[u.profil]+'</small></span>'+button('logout','Déconnexion'):button('login','Connexion','user','primary');
 const can=calendar()?manage():admin();
 app.innerHTML='<div class="intro"><div><div class="over">'+(u?roles[u.profil]:'Espace étudiant')+'</div><h1>'+titles[page]+'</h1></div>'+(can?button('add',calendar()?'Planifier un examen':'Ajouter','plus','primary'):'')+'</div>'+
 (calendar()?filters():'<input type="search" id="search" placeholder="Rechercher…" aria-label="Rechercher" value="'+esc(search)+'">')+'<div id="results"></div>';
 results();
}
function filters(){
 const items=[['groupe','Classe','Toutes les classes','group'],['matiere','Matière','Toutes les matières','book'],['salle','Salle','Toutes les salles','room']];
 if(manage())items.push(['enseignant','Surveillant','Tous les enseignants','user']);
 return '<div class="filters">'+items.map(([t,l,all,i])=>'<label>'+l+'<span>'+icon(i)+'<select data-filter="'+t+'">'+options(t,filter[t],!db.user&&t==='groupe'?'':all)+'</select></span></label>').join('')+
 '<label>Date<input type="date" data-filter="date" value="'+esc(filter.date)+'"></label>'+button('reset','Réinitialiser','reset','square')+'</div>';
}
const day=s=>new Date(s+'T12:00:00');
const fmt=(s,o={day:'numeric',month:'short',year:'numeric'})=>day(s).toLocaleDateString('fr-FR',o);
const iso=d=>[d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');
function shift(s,n){const d=day(s);d.setDate(d.getDate()+n);return iso(d)}
function end(r){
 const [h,m]=r.heure_debut.split(':').map(Number),n=h*60+m+Number(r.duree);
 return [Math.floor(n/60),n%60].map(x=>String(x).padStart(2,'0')).join(':');
}
function matches(r){
 return (!filter.groupe||r.groupes.includes(filter.groupe))&&(!filter.matiere||r.id_matiere==filter.matiere)&&(!filter.salle||r.id_salle==filter.salle)&&(!filter.date||r.date_examen===filter.date)&&(!filter.enseignant||r.surveillants?.includes(filter.enseignant))&&(page!=='mine'||r.surveillants.includes(db.user.id_enseignant));
}
function actions(r){
 const id=r[key(page)];
 if(calendar()&&(!manage()||r.statut==='ANNULE'))return '';
 return '<div class="actions">'+button('edit',calendar()?'Modifier ou affecter des surveillants':'Modifier','edit','square',id)+button('remove',calendar()?'Annuler l’examen':'Supprimer',calendar()?'close':'trash','square danger',id)+'</div>';
}
function table(head,rows){
 return '<div class="scroll"><table><thead><tr>'+head.map(h=>'<th>'+esc(h)+'</th>').join('')+'</tr></thead><tbody>'+rows.map(cells=>'<tr>'+cells.map(c=>'<td>'+c+'</td>').join('')+'</tr>').join('')+'</tbody></table></div>';
}
function display(k,v){
 if(links[k])return v.map(id=>name(links[k],find(links[k],id))).join(', ')||'—';
 if(k.startsWith('id_'))return name(k.slice(3),find(k.slice(3),v));
 return k==='date_naissance'&&v?fmt(v):v??'—';
}
const empty='<div class="empty">'+icon('calendar')+'Aucun résultat</div>';
function results(){
 const box=$('#results');
 if(!calendar()){
   const keys=Object.keys(db.schema[page]).filter(k=>k!=='mot_de_passe');
   const rows=db[page].map(r=>[r,keys.map(k=>display(k,r[k]))]).filter(([,a])=>a.join(' ').toLowerCase().includes(search.toLowerCase()));
   box.innerHTML=rows.length?table([...keys.map(k=>labels[k]),'Actions'],rows.map(([r,a])=>[...a.map(esc),actions(r)])):empty;
   return;
 }
 let rows=db.examen.filter(matches);
 let controls='',days=[];
 if(week){
   const base=anchor||filter.date||rows.find(r=>r.date_examen>=iso(new Date()))?.date_examen||rows[0]?.date_examen||iso(new Date());
   anchor=shift(base,-((day(base).getDay()+6)%7));
   days=Array.from({length:7},(_,i)=>shift(anchor,i));
   rows=rows.filter(r=>days.includes(r.date_examen));
   controls=button('prev','Semaine précédente','prev','square')+'<strong>'+fmt(anchor)+' – '+fmt(days[6])+'</strong>'+button('next','Semaine suivante','next','square')+button('today','Aujourd’hui');
 }
 box.innerHTML='<div class="toolbar"><div class="controls">'+(controls||'<strong>'+rows.length+' examen'+(rows.length>1?'s':'')+'</strong>')+'</div><div class="toggle">'+button('list','Liste','list',week?'':'on')+button('week','Semaine','calendar',week?'on':'')+'</div></div>'+
 (week?weekly(rows,days):rows.length?list(rows):empty);
}
function parts(r){
 const m=find('matiere',r.id_matiere);
 return {subject:'<b>'+esc(m.libelle)+'</b><small>'+esc(m.code)+' · '+esc(r.type_examen||'Examen')+'</small>',
 time:esc(r.heure_debut)+' – '+end(r),room:esc(find('salle',r.id_salle).numero),
 groups:r.groupes.map(id=>esc(find('groupe',id).nom_groupe)).join(', '),
 status:'<span class="badge '+esc(r.statut)+'">'+statuses[r.statut]+'</span>'};
}
function list(rows){
 return table(['Date','Horaire','Matière','Classe','Salle',...(db.user?['Surveillants']:[]),'Statut',...(manage()?['Actions']:[])],rows.map(r=>{
   const p=parts(r),s=r.date_examen;
   return ['<div class="date"><span>'+s.slice(-2)+'</span><div>'+fmt(s,{weekday:'long'})+'<small>'+fmt(s,{month:'long',year:'numeric'})+'</small></div></div>',
   '<b>'+p.time+'</b><small>'+esc(r.duree)+' min</small>',p.subject,p.groups,'<div class="room">'+icon('room')+p.room+'</div>',...(db.user?[esc(display('surveillants',r.surveillants))]:[]),p.status,...(manage()?[actions(r)]:[])];
 }));
}
function weekly(rows,days){
 return '<div class="week">'+days.map(s=>'<article><h3>'+fmt(s,{weekday:'short',day:'numeric',month:'short'})+'</h3>'+ (rows.filter(r=>r.date_examen===s).map(r=>{
 const p=parts(r);
 return '<div class="event"><strong>'+p.time+'</strong>'+p.subject+'<p>'+p.groups+' · '+p.room+'</p>'+(db.user?'<p>'+esc(display('surveillants',r.surveillants))+'</p>':'')+p.status+actions(r)+'</div>';
 }).join('')||'<center>—</center>')+'</article>').join('')+'</div>';
}

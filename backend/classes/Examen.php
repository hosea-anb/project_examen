<?php
class Examen {
    // Une modification des groupes ou des salles doit aussi respecter la capacité.
    public static function verifierCapacites() {
        $erreur = requete("SELECT e.id_examen FROM examen e
            JOIN salle s USING(id_salle)
            JOIN examen_groupe eg USING(id_examen)
            JOIN groupe g USING(id_groupe)
            WHERE e.statut <> 'ANNULE'
            GROUP BY e.id_examen, s.capacite
            HAVING SUM(g.effectif) > s.capacite LIMIT 1")->fetchColumn();
        verifier(!$erreur, "Capacité insuffisante pour l’examen n°$erreur.");
        $groupe = requete("SELECT nom_groupe FROM groupe g WHERE effectif <
            (SELECT COUNT(*) FROM etudiant WHERE id_groupe=g.id_groupe) LIMIT 1")->fetchColumn();
        verifier($groupe === false, "L’effectif de $groupe est inférieur au nombre d’inscrits.");
    }

    public static function enregistrer($id, $form) {
        // Étape 1. Contrôler la saisie avant toute écriture.
        $date = $form['date_examen'];
        $heure = $form['heure_debut'];
        $duree = entier($form['duree']);
        $salle = entier($form['id_salle']);
        $matiere = entier($form['id_matiere']);
        $groupes = array_unique(array_map('entier', $form['groupes'] ?? []));
        $profs = $form['surveillants'] ?? [];
        verifier(count($groupes)>0, 'Choisis au moins un groupe.');
        $jour = DateTime::createFromFormat('!Y-m-d', $date);
        verifier($jour && $jour->format('Y-m-d') === $date && $jour->format('Y') >= 1000, 'Date incorrecte.');
        verifier(preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/D', $heure), 'Heure incorrecte.');
        $debut = (int)substr($heure,0,2)*60 + (int)substr($heure,3);
        $fin = $debut + $duree;
        verifier($fin <= 1440, 'L’épreuve doit finir au plus tard à minuit.');

        // Deux intervalles se croisent si chacun commence avant la fin de l’autre.
        $autres = lignes("SELECT id_examen,id_salle FROM examen
            WHERE date_examen=? AND statut <> 'ANNULE' AND id_examen<>?
            AND TIME_TO_SEC(heure_debut)/60 < ?
            AND TIME_TO_SEC(heure_debut)/60 + duree > ?", [$date,$id,$fin,$debut]);
        foreach ($autres as $autre) {
            $numero = $autre['id_examen'];
            verifier($salle != $autre['id_salle'], "Salle occupée par l’examen n°$numero.");
            $classes = requete('SELECT id_groupe FROM examen_groupe WHERE id_examen=?',[$numero])->fetchAll(PDO::FETCH_COLUMN);
            verifier(!array_intersect($classes,$groupes), "Groupe déjà pris par l’examen n°$numero.");
            $occupes = requete('SELECT id_enseignant FROM surveillance WHERE id_examen=?',[$numero])->fetchAll(PDO::FETCH_COLUMN);
            foreach ($profs as $prof=>$role) {
                verifier(!$role || !in_array($prof,$occupes), "Surveillant déjà pris par l’examen n°$numero.");
            }
        }

        // Étape 2. Écrire l'examen et ses associations dans la même transaction.
        $champs=['date_examen'=>$date,'heure_debut'=>$heure,'duree'=>$duree,
            'type_examen'=>trim($form['type_examen'] ?? ''),'id_matiere'=>$matiere,'id_salle'=>$salle];
        if ($id) $champs['statut']='MODIFIE';
        $numero=Fiche::ecrire('examen',$id,$champs);
        journaliser($id?'Modification':'Création','examen',$numero);
        if ($id) {
            requete('DELETE FROM examen_groupe WHERE id_examen=?',[$id]);
            requete('DELETE FROM surveillance WHERE id_examen=?',[$id]);
        }
        $id=$numero;
        foreach ($groupes as $groupe) {
            requete('INSERT INTO examen_groupe VALUES(?,?)',[$id,$groupe]);
        }
        Surveillance::affecter($id, $profs);
        return $id;
    }

}

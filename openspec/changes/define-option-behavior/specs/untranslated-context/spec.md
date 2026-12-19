## ADDED Requirements

### Requirement: C1 — Lecture commune explicite
Le plugin SHALL permettre une lecture commune indépendante du repli automatique, sans changer la langue du site.

#### Scenario: Même requête avec cache
- **WHEN** le titre anglais « Hello » a déjà été lu, le repli est désactivé et le thème appelle `bea_aofp_switch_to_untranslated()` puis `bea_aofp_restore_current_lang()` autour d’une lecture du titre
- **THEN** la lecture intermédiaire donne « Commun », la suivante « Hello » sans purge manuelle et Polylang reste en anglais

#### Scenario: Commun absent
- **WHEN** le contexte commun est ouvert alors que seule une traduction anglaise existe et que le champ n’a aucun défaut
- **THEN** la lecture reste vide

### Requirement: C2 — Imbrication
Le plugin SHALL restaurer un seul niveau par appel, y compris pour les sous-champs et relations.

#### Scenario: Deux ouvertures successives
- **WHEN** un répéteur de `theme-general-settings` contient A→12 en commun et B→15 en anglais et le thème ouvre deux contextes communs puis les ferme un par un
- **THEN** les lectures complètes après chaque opération donnent A→12, A→12, A→12 puis B→15, libellé et objet lié compris

#### Scenario: Restauration surnuméraire
- **WHEN** le thème appelle la restauration sans ouverture en anglais
- **THEN** la lecture reste B→15 sans erreur

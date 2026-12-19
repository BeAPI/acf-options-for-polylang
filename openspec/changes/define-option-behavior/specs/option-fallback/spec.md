## ADDED Requirements

### Requirement: F1 — Priorité de lecture
Le plugin SHALL résoudre chaque champ public dans l’ordre traduction applicable, valeur commune, comportement natif ACF, sans enregistrer le résultat hérité.

#### Scenario: Langue principale distincte du commun
- **WHEN** le français principal contient « Bonjour », le commun « Bienvenue » et l’anglais uniquement un sous-titre « News »
- **THEN** la page anglaise affiche « Bienvenue » et « News ». Une modification commune du titre est visible à la prochaine requête anglaise

#### Scenario: Suppression
- **WHEN** on supprime la traduction anglaise « Hello » du titre via `delete_field()`, avec « Bonjour » en français et « Bienvenue » en commun
- **THEN** le site anglais retrouve « Bienvenue » et le français conserve « Bonjour »

#### Scenario: Défaut du champ
- **WHEN** un booléen ACF vaut faux par défaut, vrai en commun et manque en anglais
- **THEN** l’anglais reçoit vrai. Après suppression du commun et nouvelle lecture il reçoit faux

#### Scenario: Référence manquante
- **WHEN** seule la référence commune `field_links` existe pour une relation non traduite vers l’article 42 configurée en objets
- **THEN** la lecture par nom restitue l’objet de l’article 42 selon le format ACF

### Requirement: F2 — Valeurs vides et choix explicites
Le plugin SHALL conserver les règles de repli existantes jusqu’à un choix explicite pour le champ et la langue concernés. Seul un choix « Personnaliser » enregistré selon F5 permet de conserver un vide volontaire.

#### Scenario: Mise à jour sans intervention
- **WHEN** avant mise à jour le titre anglais vide et la galerie vide héritent du commun, tandis que le booléen faux et le texte "0" sont locaux
- **THEN** la mise à jour conserve ces quatre résultats sans réécriture des options ni conversion automatique en choix explicites

#### Scenario: Effacement classique
- **WHEN** sans choix explicite F5, l’éditeur efface un titre anglais ou une intégration appelle `update_field()` avec une chaîne vide, le repli étant actif
- **THEN** le site anglais affiche le titre commun et suit ses modifications ultérieures

#### Scenario: Isolation du choix
- **WHEN** seul le titre anglais passe en mode « Personnaliser » avec un texte vide
- **THEN** le titre français et la description anglaise vides sans choix explicite continuent d’hériter du commun

#### Scenario: Effacement volontaire
- **WHEN** l’éditeur choisit « Personnaliser » pour le titre et la galerie anglais, les vide, enregistre puis le commun passe à « Accueil » et aux images 12 et 15
- **THEN** le titre reste vide et la galerie sans image en anglais, tandis qu’une langue sans saisie hérite des nouvelles valeurs

#### Scenario: Enregistrement sans saisie
- **WHEN** dans le formulaire F5, un éditeur modifie uniquement le téléphone anglais et enregistre le formulaire contenant aussi un titre jamais traduit et un interrupteur jamais renseigné
- **THEN** le titre et l’interrupteur continuent d’hériter du commun, même si le formulaire envoyait une chaîne vide et zéro

#### Scenario: Désactivation volontaire
- **WHEN** l’anglais enregistre faux, le nombre 0 et le texte `"0"` face à vrai, 7 et « Accueil » en commun
- **THEN** le site anglais affiche respectivement faux, 0 et `"0"`

### Requirement: F3 — Édition et filtres
Le plugin SHALL désactiver le repli dans le formulaire ordinaire de traduction et permettre sa désactivation sur le site.

#### Scenario: Champ à traduire
- **WHEN** on ouvre en anglais un titre sans traduction ni défaut ACF, commun « Accueil »
- **THEN** la saisie est vide, même si le site affiche « Accueil »

#### Scenario: Désactivation globale
- **WHEN** `bea.aofp.get_default` renvoie faux partout et deux pages ont uniquement des titres communs sans défaut ACF
- **THEN** aucun des deux titres communs ne s’affiche en anglais et les traductions existantes restent disponibles

#### Scenario: Désactivation ciblée
- **WHEN** `bea.aofp.get_default` renvoie faux uniquement pour `theme-general-settings` sans suffixe, lors d’une nouvelle lecture anglaise
- **THEN** seule cette page perd le repli. La page `options` conserve son titre commun

#### Scenario: Lecture AJAX ACF
- **WHEN** une requête AJAX ACF lit un titre anglais absent dont la valeur commune est « Accueil »
- **THEN** elle reçoit « Accueil » par défaut. Si `bea.aofp.get_default_enable` renvoie faux pour ce champ, une nouvelle requête ne reçoit plus ce titre

### Requirement: F4 — Répéteurs
Pour un répéteur explicitement personnalisé, le plugin SHALL sélectionner un ensemble de lignes cohérent sans fusion implicite par position.

#### Scenario: Aucune ligne locale
- **WHEN** le répéteur anglais n’a jamais été traduit et le commun contient deux liens A et B vers les articles 12 et 15
- **THEN** `have_rows()` et `get_sub_field()` restituent A→12 puis B→15

#### Scenario: Traduction partielle
- **WHEN** l’anglais contient seulement C→18 avec une note vide et la première ligne commune porte la note « Global »
- **THEN** seule C→18 apparaît, sans copie de la note commune

#### Scenario: Suppression volontaire de toutes les lignes
- **WHEN** un éditeur choisit « Personnaliser » pour le répéteur et retire la dernière ligne anglaise et enregistre face à deux lignes communes
- **THEN** le répéteur anglais reste sans ligne après rechargement

### Requirement: F5 — Retour à la valeur commune
Le plugin SHALL offrir sur chaque champ traduisible le choix entre « Utiliser la valeur commune » et « Personnaliser » lorsque le repli est actif. Ouvrir ou enregistrer une page sans toucher à ce choix ne convertit aucun champ historique en personnalisation explicite. Ce choix porte sur le répéteur entier et reste propre à la langue éditée.

#### Scenario: Retour après un vide explicite
- **WHEN** le titre anglais est volontairement vide, le sous-titre anglais vaut « News » et l’éditeur applique « Utiliser la valeur commune » au titre puis enregistre
- **THEN** le site anglais reprend le titre commun et ses évolutions futures, le sous-titre reste « News » et le français ne change pas

#### Scenario: État visible
- **WHEN** l’éditeur rouvre une page où un titre hérite et une description est volontairement vide
- **THEN** il peut distinguer ces deux états sans consulter le site public

#### Scenario: Vide sans traduction préalable
- **WHEN** le titre anglais hérite de « Welcome » et l’éditeur sélectionne « Personnaliser » puis enregistre sans saisir de texte
- **THEN** le titre anglais est volontairement vide, sans modification du titre commun

#### Scenario: Retour annulé
- **WHEN** le titre anglais vaut « Hello » et l’éditeur sélectionne « Utiliser la valeur commune »
- **THEN** un avertissement indique que l’enregistrement supprimera la traduction. Quitter sans enregistrer conserve « Hello »

#### Scenario: Repli désactivé
- **WHEN** le filtre de la page interdit le repli ou que l’éditeur modifie Toutes les langues
- **THEN** aucun choix d’héritage n’est proposé et le champ reste éditable directement

#### Scenario: Aperçu de la valeur commune
- **WHEN** « Utiliser la valeur commune » est sélectionné pour un titre commun « Bienvenue » et un répéteur commun de deux liens
- **THEN** l’éditeur voit « Bienvenue » et les deux liens en lecture seule, séparés de la saisie locale. Enregistrer la page ne copie aucune de ces valeurs dans la traduction

#### Scenario: Aucun contenu commun
- **WHEN** un champ hérite et aucune valeur commune ni aucun défaut ACF ne sont renseignés
- **THEN** l’aperçu indique que la valeur commune est absente et l’éditeur peut toujours choisir « Personnaliser »

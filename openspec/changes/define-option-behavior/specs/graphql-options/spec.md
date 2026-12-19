## ADDED Requirements

### Requirement: G1 — Aucun champ GraphQL automatique
Le plugin SHALL laisser le schéma WPGraphQL inchangé. La publication relève du site. L’exemple facultatif SHALL limiter les lectures anonymes aux champs explicitement listés et exclure les mots de passe et autres secrets.

#### Scenario: Plugin seul avec WPGraphQL
- **WHEN** le site active WPGraphQL et le plugin avec un groupe ACF nommé `themeSettings`, sans intégration fournie par le site
- **THEN** le plugin ne crée ni `themeSettings` ni `publicSiteTitle`, même si le groupe possède un nom GraphQL

#### Scenario: Exemple activé sur le site de tests
- **WHEN** le site charge `tests/mu-plugins/public-options.php` avec sa liste d’origine
- **THEN** l’exemple ajoute uniquement `publicSiteTitle` et `publicSiteDescription` de type String et `publicFeatureEnabled` de type Boolean à RootQuery. Aucun groupe, courriel ou mot de passe n’est publié par l’exemple

#### Scenario: Retrait de l’intégration automatique
- **WHEN** un site utilisait le groupe automatique de la PR #103 et installe la version sans cette intégration, sans autre fournisseur de ce groupe
- **THEN** la requête sur `themeSettings` échoue à la validation du schéma et les traductions restent lisibles via ACF

### Requirement: G2 — Résolution dans l’exemple facultatif
L’exemple du site SHALL exiger un slug Polylang, lire uniquement le champ demandé de `theme-general-settings` selon les règles publiques F1 à F3 et restaurer la langue précédente après chaque lecture.

#### Scenario: Alias indépendants
- **WHEN** une requête lit `publicSiteTitle` avec `language` égal à `FR`, puis `en`, puis `fr`, avec « Bonjour » en français, aucune traduction anglaise et « Welcome » en commun
- **THEN** les réponses sont « Bonjour », « Welcome », « Bonjour » et la langue initiale est rétablie

#### Scenario: Langue absente ou nulle
- **WHEN** la requête omet `language` ou passe null
- **THEN** la validation GraphQL refuse la requête car l’argument est de type String!

#### Scenario: Slug inconnu
- **WHEN** une requête fournit un slug inexistant alors qu’une valeur commune est disponible
- **THEN** le champ renvoie null sans lire la valeur commune ni changer la langue courante

#### Scenario: Échec de lecture
- **WHEN** la lecture ACF lève une exception après le changement de langue
- **THEN** la langue qui précédait la résolution est rétablie, y compris si aucune langue n’était sélectionnée

#### Scenario: Types stricts
- **WHEN** le titre vaut le texte `"0"`, la fonctionnalité vaut faux et ACF renvoie un tableau inattendu pour la description
- **THEN** les champs renvoient respectivement `"0"`, `false` et `null`

#### Scenario: Effacement classique
- **WHEN** la description anglaise est vidée sans choix F5 et le commun vaut « Welcome »
- **THEN** `publicSiteDescription(language: "en")` et le site anglais restituent « Welcome »

#### Scenario: Texte volontairement vide selon la cible F2
- **WHEN** la description anglaise a été vidée après sélection de « Personnaliser » et le commun vaut « Welcome »
- **THEN** `publicSiteDescription(language: "en")` renvoie une chaîne vide comme le site anglais, tandis qu’une langue sans traduction reçoit « Welcome »

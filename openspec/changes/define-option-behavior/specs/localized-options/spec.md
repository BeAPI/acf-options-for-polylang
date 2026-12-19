## ADDED Requirements

### Requirement: L1 — Prérequis
Le plugin SHALL signaler une dépendance manquante en administration et suspendre la localisation.

#### Scenario: Installation incomplète
- **WHEN** ACF est absent, antérieur à 5.6.0 ou Polylang est absent au chargement
- **THEN** le responsable voit la dépendance à corriger et aucune option n’est réécrite

### Requirement: L2 — Édition par langue
Le plugin SHALL indiquer la portée de l’enregistrement et isoler les valeurs par identifiant de page, champ et langue, y compris pour la langue principale.

#### Scenario: Changement par la barre WordPress
- **WHEN** on saisit « Commun » dans Toutes les langues, « Bonjour » en français (langue principale) et « Hello » en anglais pour le même titre, puis on rouvre chaque écran
- **THEN** chaque écran restitue sa propre saisie, nomme la langue ou avertit de l’effet global et indique le sélecteur de langue

#### Scenario: Deux pages distinctes
- **WHEN** le titre français vaut « Boutique » sur `options` et « Contact » sur la page enregistrée `theme-general-settings`
- **THEN** `get_field()` avec `option` et `options` renvoie « Boutique » et `the_field()` avec le second identifiant affiche « Contact », sans modifier les noms de champs

#### Scenario: Écriture commune
- **WHEN** le titre commun devient « Nouveau » après la saisie de « Hello » en anglais
- **THEN** l’anglais conserve « Hello » et une langue sans traduction reçoit « Nouveau » sur le site

### Requirement: L3 — Périmètre
Le plugin SHALL préserver la détection des pages ACF et des identifiants historiques contenant `option`, en donnant priorité aux exclusions.

#### Scenario: Exclusion par identifiant
- **WHEN** `bea.aofp.excluded_post_ids` contient `custom_options_page_post_id` et un éditeur y saisit « Paris » en français
- **THEN** l’anglais lit « Paris », une correction anglaise est visible en français, aucun avertissement de traduction n’apparaît et les autres pages restent localisées

#### Scenario: Objets WordPress
- **WHEN** un article identifié par 123 ou son objet, un terme, un utilisateur ou un commentaire porte le même nom de champ qu’une option
- **THEN** ACF conserve la valeur propre à l’objet dans chaque langue, même si l’option commune est renseignée

#### Scenario: Article sous PHP 7.4
- **WHEN** la langue anglaise est active et une page d’options `theme-general-settings` est enregistrée
- **THEN** l’identifiant de la page devient `theme-general-settings_en_US` avec la locale en_US, tandis que l’article fourni par son entier 123 ou son objet conserve l’entier 123

#### Scenario: Page enregistrée avec un identifiant numérique
- **WHEN** ACF enregistre une page avec le post_id entier 987654 et que la détection reçoit la chaîne `"987654"`
- **THEN** cette chaîne désigne une page d’options enregistrée, tandis qu’un identifiant d’article fourni comme entier reste hors du périmètre

#### Scenario: Identifiant ressemblant à une option
- **WHEN** un stockage ACF non enregistré comme page utilise `adoption_records`
- **THEN** la détection historique reconnaît cet identifiant contenant `option`. Son ajout à `bea.aofp.excluded_post_ids` désactive cette reconnaissance

### Requirement: L4 — Identité de langue
Le plugin SHALL utiliser la locale Polylang par défaut, puis respecter la constante `BEA_ACF_OPTIONS_FOR_POLYLANG_LANG_ATTRIBUTE` et enfin le filtre `bea.aofp.lang_attribute`.

#### Scenario: Compatibilité des clés
- **WHEN** une option française est enregistrée avec les réglages par défaut puis relue avec son identifiant déjà suffixé `_fr_FR`
- **THEN** la valeur et sa référence ACF se retrouvent sous le même identifiant sans double suffixe

#### Scenario: Priorité du filtre
- **WHEN** la constante vaut `locale` et le filtre renvoie `slug` pour une nouvelle installation
- **THEN** le français écrit et relit sous `_fr`, l’anglais sous `_en` et Toutes les langues reste sans suffixe

#### Scenario: Constante seule
- **WHEN** la constante désigne `name` sans filtre et le nom Polylang est `Français`
- **THEN** la page personnalisée utilise `_Français` en lecture et en écriture

### Requirement: L5 — Continuité des données à l’activation
Le plugin SHALL réutiliser la valeur ACF compatible sans suffixe comme valeur commune sans créer de copie locale.

#### Scenario: Première ouverture
- **WHEN** le titre « Avant » existait sur la même clé ACF avant activation et un éditeur ouvre Toutes les langues puis l’anglais sans enregistrer
- **THEN** Toutes les langues affiche « Avant », le site anglais en hérite et aucune traduction anglaise n’est créée

#### Scenario: Désactivation après modification
- **WHEN** le commun passe de « Avant » à « Après » et l’anglais à « Hello », puis le plugin est désactivé
- **THEN** ACF lit « Après » sur la clé initiale et la traduction « Hello » reste conservée séparément

### Requirement: L6 — Langue de lecture REST
Le plugin SHALL lire les options dans le contexte de langue résolu par Polylang pour la requête REST, en respectant les règles de repli et les exclusions. La convention est `lang` avec un slug. Le plugin ne crée aucune route, ne publie aucun champ et ne filtre pas les articles.

#### Scenario: Slug et suffixe de stockage
- **WHEN** une route lit un titre via `get_field()` avec `?lang=en` sur un site français et anglais
- **THEN** la lecture vise la traduction anglaise sous `_en_US` par défaut ou `_en` avec l’attribut slug, pour `options` comme pour une page personnalisée

#### Scenario: Traduction absente
- **WHEN** en anglais une description manque et le commun vaut « Shared »
- **THEN** la lecture renvoie « Shared » avec le repli actif et le résultat natif ACF si le filtre interdit le repli

#### Scenario: Aucune langue résolue
- **WHEN** une nouvelle requête sans `lang` ou avec `lang=` laisse Polylang sans langue courante après une requête anglaise
- **THEN** la lecture vise les valeurs communes sans suffixe, même si le français est la langue principale

#### Scenario: Slug inconnu accepté par la route
- **WHEN** la route laisse Polylang résoudre `lang=zz` vers la langue principale française
- **THEN** la lecture vise la traduction française, même si le commun est différent, sans utiliser `zz` comme suffixe

#### Scenario: Paramètre rejeté par la route
- **WHEN** la route des articles de Polylang Pro refuse `lang=zz` avec HTTP 400 et `rest_invalid_param`
- **THEN** le plugin laisse cette erreur intacte sans substituer une réponse contenant des options

#### Scenario: Langue de la requête et langue des articles
- **WHEN** un champ REST ajouté par le site à la collection des articles lit une option avec `lang=en` et Polylang sélectionne l’anglais
- **THEN** chaque article retourné reçoit la même option anglaise, même quand la collection contient aussi des articles français

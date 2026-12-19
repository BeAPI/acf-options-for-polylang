## Context

Lecture statique de master à `f7bed6f`. La documentation définit les promesses publiques. Le code renseigne les cas qu’elle ne décrit pas. Un test existant ne vaut pas décision produit.

| Lot | Sources du dépôt | Écart ou limite |
| --- | --- | --- |
| L | README « How does it work? », exclusions et suffixes, FAQ de readme.txt, classes/requirements.php, admin.php et helpers.php | La FAQ annonce une indisponibilité générale. Le code lit la clé commune sans migration. Helpers::is_option_page accepte aussi toute chaîne contenant « option ». L3 maintient cette compatibilité. |
| F | README « Default Values », CHANGELOG sur default_value et AJAX, Main::get_default_value et get_default_reference | Le code rejette le texte vide et certaines listes stockées. F2 maintient ce repli sauf personnalisation explicite. Une référence ACF identifie le champ, elle ne prouve pas une saisie locale. |
| C | README « Loading untranslated », functions.php et classes/main.php | L’API documente la lecture. Aucune promesse sur les écritures pendant une bascule. |
| G | README « Translated options with WPGraphQL », readme.txt, démarrage du plugin et tests/mu-plugins/public-options.php | #110 supprime l’intégration automatique. Le site choisit les champs publics et doit écarter les secrets. Le plugin ne contrôle pas les listes écrites par des tiers. |

## Évolution de master

- **#108** corrige la confusion entre identifiants d’articles et pages d’options sous PHP 7.4. Les tests de tests/Test_Main.php:195 et tests/Test_Helpers.php:138 couvrent respectivement la conservation de l’entier et la reconnaissance d’une chaîne numérique enregistrée. Ce dernier contrôle porte sur la détection seule.
- **#109** remplace la pile Compose dédiée par wp-env. Suivre TESTING.md pour les suites PHPUnit et Playwright. Cette migration ne change aucune règle de lecture.
- **#110** réserve l’exemple GraphQL au site wp-env de tests via .wp-env.json. Vérifier G1 également sans ce module sur le site de développement. G2 décrit uniquement l’exemple. La parité avec F2 reste une cible car le résolveur délègue à ACF et le repli sur texte vide subsiste.
- Les règles de repli, le contexte commun et le formulaire du plugin restent inchangés. L’aperçu et le choix d’héritage F5 restent à développer.

## Goals / Non-Goals

Fixer les résultats visibles en lecture et édition. Les requêtes SQL, le nombre de hooks et la stratégie de cache ne définissent pas le métier. Le contrat ne crée aucun endpoint REST et ne promet aucune migration lors d’un changement d’attribut de langue.

## Decisions

Une valeur commune est celle du même champ et du même identifiant de page sans suffixe. La langue principale reste traduisible. Si la traduction manque et que le repli est désactivé, ACF garde son propre comportement, y compris son défaut éventuel.

| État anglais | Commun | Lecture anglaise | Après modification du commun en « B » |
| --- | --- | --- | --- |
| Absent | A | A | B |
| Vide historique ou effacement classique | A | A | B |
| Vide explicitement personnalisé | A | chaîne vide | chaîne vide |
| Traduit | A | Hello | Hello |

## Risks / Trade-offs

ACF peut renvoyer le même résultat pour un champ absent et un champ vidé. Conserver l’intention de l’éditeur au moment de la saisie est nécessaire. Le format de stockage reste à concevoir. Pour les sites passés par la PR #103, inventorier les anciennes requêtes et les valeurs potentiellement publiées, puis renouveler les secrets exposés le cas échéant.

## Relecture des tests à f7bed6f

Les numéros de ligne et les constats ci-dessous décrivent la suite avant correction. Les contrôles actuels sont décrits dans [TESTING.md](../../../TESTING.md).

| Emplacement | Pourquoi le test ne suffit pas | Vérification métier |
| --- | --- | --- |
| tests/Test_Main.php:165–176 | Une chaîne quelconque ou null suffit, même sans retrouver la référence. | F1, préparer une relation commune et vérifier l’objet 42. |
| tests/Test_Main.php:442–461 | Le test passe directement « options » sans suffixe au lieu de lire la traduction française. | F1 et F2, comparer champ absent et saisie vide sur une vraie page localisée. |
| tests/Test_Main.php:548–602 | Un résultat différent du tableau initial, null ou une chaîne, ou un résultat vide peuvent suffire selon le test. | F2 et F4, comparer les identifiants et l’ordre avec un commun non vide. |
| tests/Test_Helpers.php:36–46 | Deux sorties opposées acceptées pour le même appel. | L4, fixer explicitement la langue puis vérifier une seule clé. |
| tests/functional/OptionsTest.php:79 et tests/e2e/options.spec.js:60,110 | Ces tests protègent le repli historique après effacement. Les conserver tels quels. | Ajouter des cas distincts avec personnalisation explicite sur le site et dans GraphQL. |
| tests/e2e/options.spec.js:102–159 | La suite vérifie le rejet de themeSettings, les alias, le slug inconnu et les valeurs fausses. Ces alias explicites ne prouvent pas la restauration de la langue. | Vérifier le schéma sans exemple, l’argument manquant, le type inattendu et la restauration après exception. |

Conserver comme points de départ les tests fonctionnels distinguant faux et absence, la suppression via delete_field et la restauration imbriquée. Cette revue ciblée ne conclut pas sur le taux de réussite de la suite.

## Rétrocompatibilité et vérifications restantes

- Pour les installations existantes, une chaîne vide stockée ne suffit pas à prouver l’intention. Décision validée, conserver le rendu historique jusqu’au premier choix explicite enregistré pour ce champ, cette page et cette langue. Aucune migration automatique. Préserver les valeurs faux et zéro enregistrées.
- Conserver la sélection de langue REST existante. Il reste à la caractériser sur une requête réelle avant toute modification. À f7bed6f, le test tests/Test_Main.php:136 définissait lui-même REST_API et appelle une méthode interne. Il ne démontre pas la langue obtenue par une requête HTTP réelle.

### Convention REST proposée (L6)

La [documentation Polylang Pro](https://polylang.pro/documentation/support/developers/rest-api/) définit `lang` pour les articles et termes. Son application aux options ACF est une proposition du projet. Ne pas déduire qu’une route personnalisée ou Polylang gratuit fournit cette résolution. La configuration wp-env actuelle utilise Polylang gratuit.

Dans classes/main.php, `set_current_site_lang()` utilise la langue Polylang si disponible et si `REST_API` est indéfinie, sinon la locale WordPress. Cette méthode ne lit pas directement `lang`. Vérifier une route témoin qui appelle `get_field()` avec des titres FR, EN et commun distincts, avec et sans paramètre. Vérifier séparément le contexte fourni par Polylang Pro et le comportement historique sans cette extension. Limiter la proposition aux lectures.
- L6 est validée. Les lectures REST ont été [vérifiées sur les deux éditions](rest-verification.md). La langue des options suit le contexte Polylang. Le filtrage de la collection des articles reste du ressort de la route.

### Portée du test REST existant

À f7bed6f, le test tests/Test_Main.php:136 définissait lui-même `REST_API`. Pendant les lectures HTTP observées, WordPress définit `REST_REQUEST` et `REST_API` reste absente. La méthode `Main::set_current_site_lang()` suit donc Polylang. Conserver la distinction entre la branche de compatibilité testée et le parcours HTTP réel. Remplacer mécaniquement la constante risquerait de forcer la locale WordPress au lieu de respecter la langue demandée.

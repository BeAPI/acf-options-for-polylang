## Why

Une suite verte peut accepter une mauvaise valeur ou imposer une règle que le produit ne souhaite plus. **Les quatre lots sont validés comme base de travail métier.** Les 15 exigences et 58 scénarios décrivent la cible. Les détails déduits du code restent soumis à revue. Référence actualisée sur `master` à `f7bed6f` (PR #108, #109 et #110).

## What Changes

| Lot à relire | Résultat attendu | Statut |
| --- | --- | --- |
| [L — Options localisées](specs/localized-options/spec.md) | Chaque langue, y compris la principale, possède sa saisie. Les pages exclues restent partagées. | Validé, dont [L6 vérifiée en HTTP](rest-verification.md) |
| [F — Héritage](specs/option-fallback/spec.md) | Le vide historique hérite toujours si le repli est actif. « Personnaliser » permet de conserver un vide explicite. | Validé, un choix par champ ou répéteur entier |
| [C — Contexte commun](specs/untranslated-context/spec.md) | Le thème lit temporairement les valeurs communes puis retrouve sa langue, même après deux bascules. | Validé |
| [G — WPGraphQL](specs/graphql-options/spec.md) | Le plugin ne publie aucun champ. Le site peut ajouter une liste explicite de champs publics sans secrets. | Visibilité et parité validées |

Dans la cible F5, encore à implémenter, « Utiliser la valeur commune » affiche un aperçu en lecture seule. Le retour à ce mode supprime la traduction uniquement à l’enregistrement. « Personnaliser » permet de conserver une valeur volontairement vide.

**Rétrocompatibilité.** À configuration et données inchangées, la mise à jour conserve le rendu et les clés existantes. F5 est une évolution facultative. Les formulaires et appels ACF existants conservent leurs effets sans choix explicite. Le retrait des champs GraphQL automatiques est déjà effectif sur master. Les utilisateurs de la PR #103 doivent adapter leurs requêtes. La présente proposition ne modifie aucun comportement en production.

## Capabilities

### New Capabilities

- `localized-options` — périmètre, édition et identifiants.
- `option-fallback` — résolution publique et héritage.
- `untranslated-context` — lectures communes imbriquées.
- `graphql-options` — visibilité et langue des données accessibles par WPGraphQL.

### Modified Capabilities

Aucune spécification antérieure dans le dépôt.

## Impact

Voir [les preuves, écarts et tests à revoir](design.md) et [les suites proposées](tasks.md). Les documents de travail sont exclus des archives de distribution. La suite de tests et sa configuration évoluent sans changement du code métier. Voir [le guide des tests](../../../TESTING.md).

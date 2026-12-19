# L6 — Vérification HTTP sur master f7bed6f

Deux installations locales à tables séparées, WordPress 7.2, PHP 8.6.0, MariaDB 11.4, ACF Pro 6.8.2. Polylang gratuit 3.9.3 et Polylang Pro 3.8.10 ont chacun passé 14 contrôles HTTP. Les versions diffèrent, ces résultats ne garantissent pas le comportement de toutes les versions. ACF Pro provient du cache local, la matrice wp-env du dépôt cible 6.8.13.1.

## Protocole reproductible

1. Activer une seule édition de Polylang par installation avec ACF Pro, le plugin et la configuration de tests de `tests/mu-plugins/setup-polylang.php`. Définir le français comme langue principale et ajouter l’anglais.
2. Sur `options` et `theme-general-settings`, préparer le champ `site_title` et ses références ACF avec des témoins distincts pour chaque suffixe. Utiliser Common sans suffixe, FR et EN pour les locales, FRslug et ENslug pour les slugs. Sur la page personnalisée, renseigner uniquement la description commune Shared.
3. Sur les seules installations jetables, enregistrer une route GET `/probe/v1/read` sans validation de `lang` et un champ REST `probe` sur les articles avec le même rappel. Lire `pll_current_language()`, `acf_get_setting('current_language')`, `acf_get_valid_post_id('theme-general-settings')` et les trois champs via `get_field()`. Ne jamais fixer la langue dans le rappel.
4. Appeler chaque URL en HTTP anonyme via `/?rest_route=/probe/v1/read&lang=en` en variant le paramètre. Pour les deux essais de suffixe slug, appliquer `bea.aofp.lang_attribute` avec la valeur slug. Pour le contrôle sans repli, faire retourner faux à `bea.aofp.get_default`. Utiliser une nouvelle requête par essai.
5. Conserver l’article initial sans langue et créer deux articles publiés, un français et un anglais. Interroger `/?rest_route=/wp/v2/posts&_fields=id,title,probe,lang` avec les quatre variantes ci-dessous.

## Route témoin

Résultats identiques sur les deux éditions. Chaque ligne a renvoyé HTTP 200 et le même titre pour les deux identifiants de page.

| Paramètre et réglage | Langue courante | Titre | Description |
| --- | --- | --- | --- |
| Absent | aucune | Common | Shared |
| lang=fr | fr | FR | Shared |
| lang=en | en | EN | Shared |
| lang=zz | fr | FR | Shared |
| lang= | aucune | Common | Shared |
| lang=en, repli désactivé | en | EN | chaîne vide |
| lang=fr, suffixe slug | fr | FRslug | Shared |
| lang=en, suffixe slug | en | ENslug | Shared |
| lang=EN | en | EN | Shared |
| Absent après EN | aucune | Common | Shared |

## Collection des articles

| Paramètre | Gratuit 3.9.3 | Pro 3.8.10 |
| --- | --- | --- |
| Absent | 3 articles, option Common | 3 articles, option Common |
| lang=fr | 3 articles, option FR | 1 article français, option FR |
| lang=en | 3 articles, option EN | 1 article anglais, option EN |
| lang=zz | 3 articles, option FR | HTTP 400, rest_invalid_param |

La [documentation Polylang Pro](https://polylang.pro/documentation/support/developers/rest-api/) décrit le filtrage des articles et termes. La lecture d’options dans le contexte de la requête fonctionne également avec l’édition gratuite testée. Les observations portent sur les lectures GET anonymes. Les écritures, l’authentification et les requêtes internes imbriquées restent hors de cette vérification.

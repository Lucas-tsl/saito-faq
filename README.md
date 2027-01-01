![Saito FAQ](.wordpress-org/assets/banner-1544x500.png)

# Saito FAQ

Plugin WordPress/WooCommerce : questions/réponses sur les articles, pages,
**produits et catégories de produits**, avec schéma `FAQPage` (JSON-LD) et
regroupement optionnel des questions par thème (affichage en onglets).

Développé comme plugin compagnon de [Saito Navi](https://github.com/Lucas-tsl/saito-navi).

📖 **[Documentation complète (captures d'écran + explications)](https://lucas-tsl.github.io/saito-faq/)**
([version Notion](https://rectangular-tiara-ce3.notion.site/Navi-FAQ-Documentation-3c61e90fa69a81df9caad08c42242bf7))

📖 **Documentation, captures et essai en ligne : [lucas-troteseil.fr/saito/saito-faq](https://lucas-troteseil.fr/saito/saito-faq)**  
📝 Article : [SEO technique WooCommerce : structure, balisage et maillage](https://lucas-troteseil.fr/blog/seo-technique-woocommerce)

## Pourquoi ce plugin

Les plugins FAQ existants (ex. FAQ Magic) gèrent les articles, pages et
produits, mais pas les catégories de produits WooCommerce — pas de moyen
natif d'ajouter une FAQ à une page d'archive de catégorie. Saito FAQ comble
ce manque, avec une structure de données propre et un regroupement des
questions par thème (ex. "Livraison", "Le produit") pour les FAQ plus
étoffées.

## Fonctionnalités

- **Couverture** : articles, pages, produits, catégories de produits
  (`product_cat`) — extensible via les filtres `saito_faq_post_types` et
  `saito_faq_taxonomies`.
- **Admin** : un encart FAQ sur les fiches article/page/produit, un champ
  identique sur l'écran d'édition de catégorie — même interface partagée,
  ajout/suppression de questions en JS, sans rechargement de page.
- **Thème par question (optionnel)** : donner le même thème à plusieurs
  questions les regroupe automatiquement sous un même onglet en front. Une
  seule catégorie de thème (ou aucune) : accordéon simple, pas d'onglets
  inutiles.
- **Affichage front** :
  - `[saito_faq]` — FAQ du contexte courant (article/page/produit affiché,
    ou page d'archive d'une taxonomie couverte).
  - `[saito_faq_all]` — toutes les FAQ du site, groupées par titre, pour une
    page "Questions fréquentes" centralisée.
  - Affichage automatique en haut des pages d'archive de catégorie (pas de
    zone de contenu où poser un shortcode à la main sur ce type de page).
- **Schéma `FAQPage` (JSON-LD)** généré côté serveur, uniquement là où le
  contenu est réellement visible (recommandation Google) : toujours sur une
  catégorie couverte, seulement si `[saito_faq]` est posé dans le contenu
  sur un article/une page/un produit.
- **Accessibilité** : navigation clavier flèches gauche/droite/Home/End
  entre les onglets de thème (pattern [ARIA Tabs](https://www.w3.org/WAI/ARIA/apg/patterns/tabs/)).

## Installation

1. Copier le dossier `saito-faq/` dans `wp-content/plugins/`.
2. Activer le plugin depuis le menu **Extensions**.

## Structure des données

Chaque FAQ (post ou terme de taxonomie) est stockée dans une seule
meta (`_saito_faq_items`), tableau de :

```php
array(
    'question' => 'Livrez-vous à l\'international ?',
    'answer'   => '<p>Oui, ...</p>', // HTML limité (wp_kses_post)
    'group'    => 'Commandes & Livraison', // optionnel, '' = pas de thème
)
```

## Statut

Publié sur [WordPress.org](https://wordpress.org/plugins/saito-faq/).

## Publier sur WordPress.org

`.github/workflows/wordpress-org.yml` envoie la version dans le SVN
(`trunk/`, `tags/<version>/` et les visuels de `.wordpress-org/assets/`) :

1. Sur chaque pull request : Plugin Check et simulation, rien n'est envoyé.
2. Une fusion ou un tag seul n'envoie rien.
3. Release GitHub `v<version>` publiée depuis `main` : contrôle, puis attente
   de l'accord dans l'environnement `wordpress-org`, puis envoi.

Réglage à faire une fois, dans **Settings > Environments** : créer
`wordpress-org`, cocher **Required reviewers**, y ajouter le secret
`SVN_PASSWORD` (mot de passe SVN généré dans le profil WordPress.org). Sans
relecteur obligatoire, l'envoi est refusé. Tant que le plugin n'a pas de dépôt
SVN, le workflow n'envoie rien.

Simulation en local, après `build-wporg-release.sh` : `./scripts/deploy-wporg.sh saito-faq`.

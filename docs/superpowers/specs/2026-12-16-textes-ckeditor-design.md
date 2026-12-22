# Longs textes éditables dans CKEditor — conception

## Intention
Permettre à la courtière de mettre en forme elle-même les longs textes du site
(gras, italique, liens, listes) depuis Craft, au lieu de texte brut.

## Portée
Champs PlainText multilignes convertis en champs CKEditor :

| Champ (handle) | Où il s'affiche |
|---|---|
| `introText` | Intro accueil (hero), page Taux, page Demande |
| `blockText` | Blocs image-texte et appel à l'action |
| `quoteText` | Bloc citation |
| `ratesNote` | Note sous la grille des taux |
| `contactText` | Encadré contact (page Taux) |
| `requestSuccess` | Message de confirmation du formulaire |

## Non-objectifs
- Les textes dans des tableaux (réponses FAQ, étapes, définitions, encadrés des taux) restent en texte brut — étape ultérieure éventuelle (conversion en Matrix).
- Titres, surtitres, libellés de bouton, téléphone, courriel, auteur : restent en texte brut.
- `brokerBio` : n'est affiché nulle part sur le site, laissé tel quel.

## Anti-objectifs
- La courtière ne doit pas pouvoir casser la charte : pas de titres, couleurs, tailles, tableaux, images dans l'éditeur.
- Aucun texte existant perdu ni affiché « collé » après la conversion.

## Approches
1. **CKEditor officiel (`craftcms/ckeditor`) + `v-html` côté Vue** — retenue. Extension first‑party gratuite, HTML purifié par Craft à l'enregistrement.
2. Markdown dans un champ texte + rendu côté Vue — rejetée : moins intuitif pour la courtière, ajoute une dépendance JS.
3. Redactor — rejeté : abandonné au profit de CKEditor dans Craft 5.

## Décisions
- Une config CKEditor « Simple » : gras, italique, lien, liste à puces (et numérotée), annuler/rétablir.
- Migration Craft : changement de type des 6 champs + conversion du contenu existant
  (échappement HTML, paragraphes séparés par ligne vide → `<p>`, retours simples → `<br>`).
- Vue : les composants concernés rendent le HTML via `v-html` (balise englobante `div`, plus de `white-space: pre-line`) ; styles pour `p`, `ul/ol`, `a`, `strong` dans ces zones.
- Intro accueil : les liens automatiques vers les services ne s'appliquent qu'au texte hors balises et hors liens déjà présents.
- Prerender Twig : sort le HTML du champ (`|raw`, contenu déjà purifié).
- SEOmatic : la description tirée de `introText` doit rester du texte sans balises (à vérifier).

## Laissé au constructeur
Noms de fichiers/composants, détail des styles, découpage de la migration.

# Longs textes dans CKEditor — plan d'implémentation

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Les 6 longs textes du site deviennent des champs CKEditor (gras, italique, liens, listes) et s'affichent en HTML partout (Vue + version robots).

**Architecture:** Extension officielle `craftcms/ckeditor` ; une migration de contenu crée la config d'éditeur « Simple », change le type des 6 champs et convertit le texte existant en HTML. Twig transmet le HTML (purifié par Craft) à Vue, qui l'affiche via `v-html` dans des conteneurs stylés `.rich`. L'injection automatique des liens de services dans l'intro ne touche plus qu'au texte hors balises.

**Tech Stack:** Craft CMS 5.9 (DDEV, PHP 8.4), craftcms/ckeditor, Twig, Vue 3 + Vite, `node --test` (aucune nouvelle dépendance JS).

**Spec:** `docs/superpowers/specs/2026-12-16-textes-ckeditor-design.md`

## Global Constraints

- Champs convertis, et seulement eux : `introText`, `blockText`, `quoteText`, `ratesNote`, `contactText`, `requestSuccess`.
- Barre d'outils : gras, italique, lien, liste à puces, liste numérotée. Aucun titre, couleur, taille, tableau, image, source HTML.
- HTML purifié à l'enregistrement (`purifyHtml: true`, config `Default.json` existante).
- Tous les changements de schéma passent par une migration de contenu dans `migrations/` (appliquée par `php craft up` au déploiement, cf. `railway.json`) ; `config/project/` mis à jour et commité.
- Textes d'interface et commentaires en français, comme le reste du projet.
- Site local : ouvrir via `http://127.0.0.1:<port>` (voir `ddev describe`), pas `hypotheca.ddev.site`.

## Review Focus

1. Texte existant avec lignes vides → un `<p>` par paragraphe ; retour simple → `<br>`. Rien d'affiché « collé ». (Task 1, step 4)
2. Caractères spéciaux dans le texte existant (`&`, `<`, guillemets, `’`) → échappés, pas avalés ni doublement échappés (`&amp;amp;`). (Task 1, step 4)
3. Nom de service déjà dans un lien ajouté par la courtière, ou présent dans un `href` → pas de lien imbriqué ni d'attribut cassé. (Task 3, tests)
4. Champ vidé dans l'admin → la zone disparaît (CTA sans texte, encadré contact sans texte, message de confirmation par défaut). (Task 2, step 3)
5. Meta description SEOmatic tirée de `introText` → texte sans balises. (Task 4)

---

### Task 1 : Extension CKEditor, config « Simple », conversion des champs et du contenu

**Files:**
- Modify: `composer.json`, `composer.lock` (via composer)
- Create: `migrations/m261216_120000_ckeditor_long_texts.php`
- Modify: `config/project/**` (généré par Craft)

**Interfaces:**
- Produces : les 6 champs ont le type `craft\ckeditor\Field` ; leur valeur en Twig est un objet HTML (castable en chaîne via `~ ''`), `null` si vide.

- [ ] **Step 1 : Démarrer DDEV et installer l'extension**
  Run : `ddev start && ddev composer require craftcms/ckeditor && ddev craft plugin/install ckeditor`
  Expected : plugin listé « Installed / Enabled » dans `ddev craft plugin/list`.
  Noter la version installée et lire sa classe de config (`vendor/craftcms/ckeditor/src/models/CkeConfig.php`) et de champ (`src/Field.php`) pour les noms exacts de propriétés.

- [ ] **Step 2 : Écrire la migration `m261216_120000_ckeditor_long_texts`** (style des migrations existantes : `safeUp()`, `RuntimeException` avec les erreurs en JSON)
  1. Crée (ou réutilise s'il existe déjà par son nom) une config CKEditor nommée `Simple` : toolbar `['bold', 'italic', '|', 'link', '|', 'bulletedList', 'numberedList']`, aucun niveau de titre.
  2. Pour chacun des 6 handles : récupère le champ, le remplace par un `craft\ckeditor\Field` gardant `id`, `uid`, `name`, `handle`, `instructions`, `translationMethod` ; `ckeConfig` = la config Simple ; `purifyHtml` = true ; aucun volume ni transformation d'image ; puis `saveField`.
  3. Convertit le contenu de tous les éléments qui ont ces champs (entrées `home`, `rates`, `request` et entrées imbriquées de `contentBlocks`, `status(null)`, tous les sites) avec `private static function textToHtml(string $text): string` :
     - valeur vide / espaces → `null` ;
     - valeur qui commence déjà par `<` → inchangée (migration ré-exécutable) ;
     - sinon : normalise `\r\n` → `\n`, `trim`, découpe sur `/\n\s*\n/`, chaque morceau `htmlspecialchars(..., ENT_QUOTES | ENT_HTML5, 'UTF-8', false)`, puis `nl2br` sans `\n` restant, enveloppé dans `<p>…</p>`.
     Enregistre chaque élément modifié (`saveElement`, sans revalidation bloquante).
  `safeDown()` : retourne `false` (non réversible), comme les autres migrations.

- [ ] **Step 3 : Appliquer**
  Run : `ddev craft up --interactive=0`
  Expected : migration appliquée sans erreur ; `git status` montre `config/project/` modifié (6 champs + config `ckeditor`).

- [ ] **Step 4 : Vérifier le contenu converti**
  Run : `ddev craft shell` puis, pour l'accueil et un bloc image-texte :
  `echo \craft\elements\Entry::find()->section('home')->one()->introText;`
  Expected : HTML en `<p>…</p>`, apostrophes et `&` corrects (pas de `&amp;amp;`), un `<p>` par paragraphe d'origine, `<br>` aux retours simples.
  Dans l'admin (`/admin`), ouvrir l'accueil, un bloc citation et la page Taux : chaque long texte s'édite dans CKEditor avec seulement les 5 boutons prévus ; les titres et libellés sont restés en texte brut.

- [ ] **Step 5 : Commit**
  ```bash
  git add composer.json composer.lock migrations/m261216_120000_ckeditor_long_texts.php config/project
  git commit -m "Passe les longs textes à CKEditor (gras, italique, liens, listes)"
  ```

---

### Task 2 : Twig — transmettre et afficher le HTML

**Files:**
- Modify: `templates/_layout.twig`, `templates/_blocks.twig`, `templates/rates.twig`, `templates/request.twig`, `templates/_prerender.twig`

**Interfaces:**
- Consumes : valeurs des champs de Task 1.
- Produces : dans l'objet `page` JSON, `home.intro`, `rates.intro`, `rates.note`, `rates.contactText`, `request.intro`, `request.success`, et `text` des blocs `imageText` / `quote` / `cta` sont des **chaînes HTML** (`''` si vide).

- [ ] **Step 1 : Caster en chaîne** chaque valeur des 6 champs à l'endroit où l'objet `page` est construit : `(entry.introText ~ '')|trim` (même forme pour les autres). Ne pas toucher à `rateDefinitions` / `rateAsides`.

- [ ] **Step 2 : Prerender** : remplacer chaque `<p>{{ x }}</p>` de ces textes par `<div>{{ x|raw }}</div>` (`<blockquote>{{ b.text|raw }}</blockquote>` pour la citation). Le HTML est déjà purifié par Craft.

- [ ] **Step 3 : Vérifier**
  Run : `curl -s http://127.0.0.1:<port>/ | grep -o 'data-page="[^"]*' | head -c 600` puis la même chose pour `/taux` (URI réelle de la page Taux) et `/demande-en-ligne`.
  Expected : les textes contiennent `&lt;p&gt;` (HTML encodé dans l'attribut), aucun `{}` ou objet vide à la place d'un texte ; dans le bloc `.prerender`, des `<p>` réels, pas de balises visibles en texte.
  Vider temporairement le texte d'un bloc CTA dans l'admin → `text: ""` dans le JSON ; remettre le texte.

- [ ] **Step 4 : Commit** `git commit -m "Transmet les longs textes en HTML à Vue et à la version robots"` (fichiers Twig seulement).

---

### Task 3 : Vue — affichage HTML et liens de services dans l'intro

**Files:**
- Create: `src/lib/richText.js`, `src/lib/richText.test.js`
- Modify: `package.json` (script `"test": "node --test src/lib/"`)
- Modify: `src/styles/main.css` (classe `.rich`)
- Modify: `src/components/IntroSection.vue`, `src/components/blocks/ImageTextBlock.vue`, `src/components/blocks/QuoteBlock.vue`, `src/components/blocks/CtaBlock.vue`, `src/components/rates/RatesTable.vue`, `src/components/rates/ContactBand.vue`, `src/components/request/RequestForm.vue`, `src/pages/RatesPage.vue`, `src/pages/RequestPage.vue`

**Interfaces:**
- Consumes : chaînes HTML de Task 2.
- Produces : `export function linkTerms(html: string, links: { term: string, href: string }[]): string` dans `src/lib/richText.js`.

- [ ] **Step 1 : Tests qui échouent** dans `src/lib/richText.test.js` (`node:test` + `node:assert/strict`) :
  - `linkTerms('<p>Achat et refinancement</p>', [{ term: 'Refinancement', href: '#refinancement' }])` → `'<p>Achat et <a href="#refinancement">refinancement</a></p>'` (insensible à la casse, garde la casse du texte).
  - Seule la première occurrence est liée : `'<p>achat, achat</p>'` + `achat` → un seul `<a>`.
  - Terme déjà dans un lien : `'<p><a href="/x">achat</a> puis achat</p>'` → le lien existant intact, la 2ᵉ occurrence liée.
  - Terme dans un attribut : `'<p><a href="/achat">ici</a></p>'` + `achat` → inchangé.
  - Frontière de mot : `'<p>rachat</p>'` + `achat` → inchangé (comme l'actuel `\b`).
  - Terme avec caractère spécial : terme `Prêt & marge` sur `'<p>Prêt &amp; marge</p>'` → lié.
  - `linkTerms('', [...])` → `''`.

- [ ] **Step 2 :** Run `npm test` → Expected : FAIL (module introuvable).

- [ ] **Step 3 : Implémenter `linkTerms`** : découper le HTML en balises / texte (`html.split(/(<[^>]+>)/)`), suivre si l'on est dans un `<a>` ; pour chaque terme (échappé HTML puis regex, `\b`, `i`), remplacer la première occurrence dans un morceau de texte hors `<a>`, puis passer au terme suivant.

- [ ] **Step 4 :** Run `npm test` → Expected : tous les tests PASS.

- [ ] **Step 5 : Composants**
  - `IntroSection.vue` : `html` = `linkTerms(props.text, services.map(s => ({ term: s.title, href: '#' + s.slug })))` ; supprimer les `escapeHtml`/`escapeRe` locaux ; `<p class="text">` → `<div class="text rich">`.
  - Les 8 autres affichages : `<p>{{ x }}</p>` → `<div class="… rich" v-html="x"></div>` (citation : `<blockquote class="rich" v-html>`), conserver les `v-if` existants ; retirer `white-space: pre-line` de leurs styles. `RequestForm` garde le message par défaut si `success` est vide.
  - `main.css`, classe `.rich` : espacement entre blocs (`> * + * { margin-top: .75em }`), listes avec puces/numéros et retrait, liens soulignés avec le survol mauve existant (`--c-pink`) hors fonds encre, `strong` en gras. Les règles `:deep(a)` de `IntroSection` restent valables pour la version intégrée au hero.

- [ ] **Step 6 : Vérifier dans le navigateur** (`ddev npm run dev` ou `npm run build`) : accueil (intro du hero, blocs image-texte, citation, CTA), page Taux (intro, note, encadré contact), page Demande (intro, message de confirmation après envoi). Ajouter dans l'admin du gras, un lien et une liste à l'intro de l'accueil : rendu correct, liens de services toujours présents, pas de lien imbriqué. Aucun message d'erreur dans la console.

- [ ] **Step 7 : Commit** `git commit -m "Affiche les longs textes en HTML et préserve les liens de services de l'intro"`.

---

### Task 4 : SEOmatic et vérification finale

**Files:**
- Modify (seulement si nécessaire) : `templates/_seo.twig` ou une migration SEOmatic

- [ ] **Step 1 :** Run `curl -s http://127.0.0.1:<port>/ | grep -E 'name="description"|og:description'`
  Expected : texte sans balises ni entités `&lt;`. Sinon, forcer `|striptags` sur la description là où elle est calculée.
- [ ] **Step 2 :** `npm run build` → Expected : build sans erreur.
- [ ] **Step 3 :** Commit si un fichier a changé : `git commit -m "Garde la meta description sans balises"`.

<?php
/**
 * SEOmatic
 *
 * Les métadonnées (titres, descriptions, image, JSON-LD) sont définies dans
 * templates/_seo.twig à partir du contenu : rien à régler dans l'admin, et
 * tout part en production avec le code.
 *
 * @see vendor/nystudio107/craft-seomatic/src/config.php
 */

use craft\helpers\App;

return [
    // Tant que CRAFT_DISALLOW_ROBOTS=true (local, Railway avant le lancement), SEOmatic
    // reste en « staging » : noindex partout et robots.txt qui bloque tout.
    // Passer CRAFT_DISALLOW_ROBOTS=false au lancement ouvre aussi l'indexation ici.
    'environment' => App::parseBooleanEnv('$CRAFT_DISALLOW_ROBOTS') ? 'staging' : 'live',

    // Une seule langue : pas de balises hreflang à générer.
    'addHrefLang' => false,

    // Toujours une URL canonique, même avec ?demo=1 ou des paramètres de suivi.
    'alwaysIncludeCanonicalUrls' => true,

    // Pas de <meta name="generator">.
    'generatorEnabled' => false,
];

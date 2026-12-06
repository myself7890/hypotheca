<?php

namespace craft\contentmigrations;

use Craft;
use craft\db\Migration;
use nystudio107\seomatic\Seomatic;

/**
 * Mots-clés SEOmatic : liste générale enrichie, et mots-clés propres à chaque section
 * (Content SEO), au lieu de reprendre la liste générale partout.
 * Modifiables ensuite dans SEOmatic → Réglages globaux / Content SEO.
 */
class m261206_140000_seomatic_keywords extends Migration
{
    private const GLOBAL = [
        'courtière hypothécaire', 'courtier hypothécaire', 'Line Dandurand', 'Hypotheca',
        'hypothèque', 'prêt hypothécaire', 'taux hypothécaires', 'meilleur taux hypothécaire',
        'refinancement hypothécaire', 'renouvellement hypothécaire', 'transfert hypothécaire', 'subrogation',
        'marge de crédit hypothécaire', 'préapprobation hypothécaire',
    ];

    private const SECTIONS = [
        'home' => [
            'courtière hypothécaire', 'courtier hypothécaire', 'Line Dandurand', 'Hypotheca',
            'hypothèque', 'prêt hypothécaire', 'refinancement hypothécaire', 'transfert hypothécaire',
            'subrogation hypothécaire', 'renouvellement hypothécaire', 'marge de crédit hypothécaire',
            'préapprobation hypothécaire', 'courtier hypothécaire gratuit',
        ],
        'rates' => [
            'taux hypothécaires', 'meilleurs taux hypothécaires', 'taux hypothécaire 5 ans',
            'taux fixe', 'taux variable', 'taux affiché', 'comparer les taux hypothécaires',
            'calculateur hypothécaire', 'calcul de paiement hypothécaire', 'marge de crédit hypothécaire',
            'courtière hypothécaire',
        ],
        'request' => [
            'demande hypothécaire en ligne', 'demande de prêt hypothécaire', 'préapprobation hypothécaire en ligne',
            'soumission hypothécaire', 'consultation hypothécaire gratuite', 'courtière hypothécaire',
            'Line Dandurand',
        ],
    ];

    public function safeUp(): bool
    {
        $siteId = Craft::$app->getSites()->getPrimarySite()->id;
        $bundles = Seomatic::$plugin->metaBundles;

        Seomatic::$previewingMetaContainers = true;
        $global = $bundles->getGlobalMetaBundle($siteId);
        Seomatic::$previewingMetaContainers = false;
        $global->metaGlobalVars->seoKeywords = implode(', ', self::GLOBAL);
        $bundles->syncBundleWithConfig($global, true);
        $bundles->updateMetaBundle($global, $siteId);

        foreach (self::SECTIONS as $section => $keywords) {
            Seomatic::$previewingMetaContainers = true;
            $bundle = $bundles->getMetaBundleBySourceHandle('section', $section, $siteId);
            Seomatic::$previewingMetaContainers = false;
            if ($bundle === null) {
                throw new \RuntimeException("Content SEO introuvable pour la section $section");
            }
            $bundle->metaBundleSettings->seoKeywordsSource = 'fromCustom';
            $bundle->metaGlobalVars->seoKeywords = implode(', ', $keywords);
            $bundles->syncBundleWithConfig($bundle, true);
            $bundles->updateMetaBundle($bundle, $siteId);
        }

        Seomatic::$plugin->clearAllCaches();

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261206_140000_seomatic_keywords ne peut pas être annulée.\n";
        return false;
    }
}

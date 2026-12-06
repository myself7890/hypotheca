<?php

namespace craft\contentmigrations;

use Craft;
use craft\db\Migration;
use nystudio107\seomatic\helpers\PullField as PullFieldHelper;
use nystudio107\seomatic\helpers\Schema as SchemaHelper;
use nystudio107\seomatic\Seomatic;

/**
 * Content SEO de SEOmatic, section par section (titre, description, image, type de page, sitemap).
 *
 * Même logique que la migration des réglages généraux : posé une fois (local et Railway via `craft up`),
 * ensuite modifiable dans SEOmatic → Content SEO. Les champs « Twig » acceptent {{ entry.xxx }}.
 */
class m261206_130000_seomatic_content extends Migration
{
    public function safeUp(): bool
    {
        $siteId = Craft::$app->getSites()->getPrimarySite()->id;

        // Accueil : « Line Dandurand, courtière hypothécaire | Hypotheca », texte d'intro, photo de la courtière.
        $this->save('home', $siteId, [
            'seoTitle' => '{{ seomatic.site.siteName }} | {{ seomatic.site.siteAlternateName }}',
            'siteNamePosition' => 'none',
        ], [
            'siteSubType' => 'WebPage',
            'seoTitleSource' => 'fromCustom',
            'siteNamePositionSource' => 'fromCustom',
            'seoDescriptionSource' => 'fromField',
            'seoDescriptionField' => 'introText',
            'seoImageSource' => 'fromField',
            'seoImageField' => 'brokerPhoto',
            // Pas de recadrage 1200×630 : il couperait le visage sur une photo en portrait.
            'seoImageTransform' => false,
        ], ['sitemapPriority' => 1.0, 'sitemapChangeFreq' => 'weekly']);

        // Taux : « Taux hypothécaires | Line Dandurand, courtière hypothécaire » ; la grille change souvent.
        $this->save('rates', $siteId, [
            'seoTitle' => '{{ entry.title }}',
            'siteNamePosition' => 'after',
            'seoDescription' => 'Taux hypothécaires négociés par {{ seomatic.site.siteName }} : grille à jour au {{ entry.dateUpdated|date("long") }} et calculateur de paiements.',
        ], [
            'siteSubType' => 'WebPage',
            'seoTitleSource' => 'fromCustom',
            'siteNamePositionSource' => 'fromCustom',
            'seoDescriptionSource' => 'fromCustom',
        ], ['sitemapPriority' => 0.8, 'sitemapChangeFreq' => 'weekly']);

        // Demande en ligne : page de contact. L'intro contient des consignes du formulaire, d'où une description à part.
        $this->save('request', $siteId, [
            'seoTitle' => '{{ entry.title }}',
            'siteNamePosition' => 'after',
            'seoDescription' => 'Demande hypothécaire en ligne avec {{ seomatic.site.siteName }} : je reviens vers vous dans les meilleurs délais, sans frais ni engagement.',
        ], [
            'siteSubType' => 'WebPage',
            'siteSpecificType' => 'ContactPage',
            'seoTitleSource' => 'fromCustom',
            'siteNamePositionSource' => 'fromCustom',
            'seoDescriptionSource' => 'fromCustom',
        ], ['sitemapPriority' => 0.6, 'sitemapChangeFreq' => 'monthly']);

        Seomatic::$plugin->clearAllCaches();

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261206_130000_seomatic_content ne peut pas être annulée.\n";
        return false;
    }

    private function save(string $section, int $siteId, array $globals, array $settings, array $sitemap): void
    {
        $bundles = Seomatic::$plugin->metaBundles;
        Seomatic::$previewingMetaContainers = true;
        $bundle = $bundles->getMetaBundleBySourceHandle('section', $section, $siteId);
        Seomatic::$previewingMetaContainers = false;
        if ($bundle === null) {
            throw new \RuntimeException("Content SEO introuvable pour la section $section");
        }

        // Ce qui n'est pas précisé reprend les Réglages globaux (mots-clés, image, texte alternatif).
        $settings += [
            'siteType' => 'CreativeWork',
            'siteSpecificType' => '',
            'seoKeywordsSource' => 'sameAsGlobal',
            'seoImageSource' => 'sameAsGlobal',
            'seoImageDescriptionSource' => 'sameAsGlobal',
        ];
        $settings = array_merge($bundle->metaBundleSettings->toArray(), $settings);
        $globals = array_merge($bundle->metaGlobalVars->toArray(), $globals);

        // Même traitement que le formulaire Content SEO : les « sources » deviennent des expressions Twig.
        PullFieldHelper::parseTextSources('entry', $globals, $settings);
        PullFieldHelper::parseImageSources('entry', $globals, $settings, $siteId);
        $globals['mainEntityOfPage'] = SchemaHelper::getSpecificEntityType($settings);

        $bundle->metaGlobalVars->setAttributes($globals, false);
        $bundle->metaBundleSettings->setAttributes($settings, false);
        $bundle->metaSitemapVars->setAttributes($sitemap, false);

        $bundles->syncBundleWithConfig($bundle, true);
        $bundles->updateMetaBundle($bundle, $siteId);
    }
}

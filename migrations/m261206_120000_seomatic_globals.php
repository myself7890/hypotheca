<?php

namespace craft\contentmigrations;

use Craft;
use craft\db\Migration;
use craft\elements\Entry;
use craft\elements\GlobalSet;
use nystudio107\seomatic\helpers\Schema as SchemaHelper;
use nystudio107\seomatic\Seomatic;

/**
 * Réglages généraux de SEOmatic (Réglages globaux + Paramètres du site).
 *
 * SEOmatic les garde en base, pas dans la configuration du projet : cette migration
 * les pose une fois, en local comme sur Railway (`craft up`). Ensuite ils se modifient
 * dans le panneau SEOmatic. Les pages, elles, sont réglées par templates/_seo.twig.
 */
class m261206_120000_seomatic_globals extends Migration
{
    private const NAME = 'Line Dandurand';
    private const SITE_NAME = 'Line Dandurand, courtière hypothécaire';
    private const DESCRIPTION = 'Courtière hypothécaire : refinancement, transfert, renouvellement, marge de crédit, préapprobation. Je négocie la meilleure hypothèque, sans frais.';

    public function safeUp(): bool
    {
        $site = Craft::$app->getSites()->getPrimarySite();
        $bundles = Seomatic::$plugin->metaBundles;

        Seomatic::$previewingMetaContainers = true;
        $bundle = $bundles->getGlobalMetaBundle($site->id);
        Seomatic::$previewingMetaContainers = false;
        if ($bundle === null) {
            throw new \RuntimeException('Bundle global SEOmatic introuvable');
        }

        // Photo de la courtière (champ de l'accueil) : les ID d'assets diffèrent d'un environnement à l'autre.
        $home = Entry::find()->section('home')->siteId($site->id)->one();
        $photo = $home?->brokerPhoto->one();
        $photoIds = $photo ? [$photo->id] : [];

        // Coordonnées (global « contact ») ; téléphone au format international pour schema.org.
        $contact = GlobalSet::find()->handle('contact')->siteId($site->id)->one();
        $phone = (string)($contact?->phone ?? '');
        $digits = preg_replace('/\D/', '', $phone);
        if (strlen($digits) === 10) {
            $phone = sprintf('+1 %s-%s-%s', substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6));
        }

        // --- Réglages globaux : valeurs par défaut de toutes les pages ---
        $bundle->metaGlobalVars->setAttributes([
            'seoTitle' => 'Hypotheca',
            'siteNamePosition' => 'after',
            'seoDescription' => self::DESCRIPTION,
            'seoKeywords' => 'courtière hypothécaire, courtier hypothécaire, hypothèque, taux hypothécaires, refinancement hypothécaire, renouvellement hypothécaire, transfert hypothécaire, marge de crédit hypothécaire, préapprobation hypothécaire',
            'seoImageDescription' => self::SITE_NAME,
            'robots' => 'all',
            'ogType' => 'website',
            // Photo en portrait : la carte « summary » l'affiche sans la recadrer en bandeau.
            'twitterCard' => 'summary',
        ], false);
        $bundle->metaBundleSettings->setAttributes([
            'seoImageIds' => $photoIds,
            'seoImageSource' => 'fromAsset',
            // Pas de recadrage 1200×630 : il couperait le visage sur une photo en portrait.
            'seoImageTransform' => false,
        ], false);
        if ($photo) {
            $bundle->metaGlobalVars->seoImage = $photo->getUrl();
            $bundle->metaGlobalVars->seoImageWidth = (string)$photo->getWidth();
            $bundle->metaGlobalVars->seoImageHeight = (string)$photo->getHeight();
        }

        // --- Paramètres du site ---
        $siteVars = $bundle->metaSiteVars;
        $siteVars->siteName = self::SITE_NAME;
        $siteVars->siteAlternateName = 'Hypotheca';

        // Identité : une courtière hypothécaire est un « FinancialService » (LocalBusiness) pour schema.org.
        $identity = [
            'siteType' => 'Organization',
            'siteSubType' => 'LocalBusiness',
            'siteSpecificType' => 'FinancialService',
            'genericName' => self::SITE_NAME,
            'genericAlternateName' => self::NAME . ' – Hypotheca',
            'genericDescription' => self::DESCRIPTION,
            'genericUrl' => '$PRIMARY_SITE_URL',
            'genericImageIds' => $photoIds,
            'genericImage' => $photo?->getUrl() ?? '',
            'genericImageWidth' => $photo ? (string)$photo->getWidth() : '',
            'genericImageHeight' => $photo ? (string)$photo->getHeight() : '',
            'genericTelephone' => $phone,
            'genericEmail' => (string)($contact?->email ?? ''),
            // Indicatif 514 et site en fr-CA : Québec. Adresse et ville à compléter si on veut le référencement local.
            'genericAddressRegion' => 'QC',
            'genericAddressCountry' => 'CA',
            'organizationFounder' => self::NAME,
            // Gratuit pour le client : la courtière est payée par les prêteurs.
            'localBusinessPriceRange' => 'Gratuit',
        ];
        $identity['computedType'] = SchemaHelper::getSpecificEntityType($identity);
        $siteVars->identity->setAttributes($identity, false);

        $bundles->syncBundleWithConfig($bundle, true);
        $bundles->updateMetaBundle($bundle, $site->id);
        Seomatic::$plugin->clearAllCaches();

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261206_120000_seomatic_globals ne peut pas être annulée.\n";
        return false;
    }
}

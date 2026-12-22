<?php

namespace craft\contentmigrations;

use Craft;
use craft\db\Migration;
use craft\fieldlayoutelements\CustomField;
use craft\models\FieldLayoutTab;
use nystudio107\seomatic\fields\SeoSettings;

/**
 * Onglet « SEO » sur les pages (Accueil, Taux, Demande en ligne) : titre, description et image
 * de partage modifiables page par page. Laissés vides, les réglages de SEOmatic → Content SEO
 * s'appliquent comme avant. Robots, sitemap et données structurées restent réglés globalement.
 */
class m261222_120000_seomatic_seo_field extends Migration
{
    private const ENTRY_TYPES = ['home', 'rates', 'request'];

    public function safeUp(): bool
    {
        $fields = Craft::$app->getFields();
        $entries = Craft::$app->getEntries();

        $field = $fields->getFieldByHandle('seo');
        if (!$field) {
            $field = new SeoSettings([
                'name' => 'SEO',
                'handle' => 'seo',
                'instructions' => 'Laissez vide pour garder les réglages par défaut du site.',
                'generalTabEnabled' => true,
                'generalEnabledFields' => ['seoTitle', 'seoDescription', 'seoImage'],
                'twitterTabEnabled' => false,
                'facebookTabEnabled' => false,
                'sitemapTabEnabled' => false,
            ]);
            if (!$fields->saveField($field)) {
                throw new \RuntimeException('Champ seo : ' . json_encode($field->getErrors()));
            }
        }

        foreach (self::ENTRY_TYPES as $handle) {
            $type = $entries->getEntryTypeByHandle($handle);
            $layout = $type->getFieldLayout();
            if ($layout->getFieldByHandle('seo')) {
                continue;
            }
            $tabs = $layout->getTabs();
            $tab = new FieldLayoutTab(['name' => 'SEO', 'layout' => $layout]);
            $tab->setElements([new CustomField($field)]);
            $tabs[] = $tab;
            $layout->setTabs($tabs);
            $type->setFieldLayout($layout);
            if (!$entries->saveEntryType($type)) {
                throw new \RuntimeException("Type $handle : " . json_encode($type->getErrors()));
            }
        }

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261222_120000_seomatic_seo_field ne peut pas être annulée.\n";
        return false;
    }
}

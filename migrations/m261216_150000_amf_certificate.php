<?php

namespace craft\contentmigrations;

use Craft;
use craft\db\Migration;
use craft\fieldlayoutelements\CustomField;
use craft\fields\PlainText;

/**
 * Coordonnées : numéro de certificat AMF, affiché sous le nom dans le pied de page.
 */
class m261216_150000_amf_certificate extends Migration
{
    public function safeUp(): bool
    {
        $fields = Craft::$app->getFields();
        $globals = Craft::$app->getGlobals();

        $field = $fields->getFieldByHandle('amfCertificate') ?? new PlainText([
            'name' => 'Numéro de certificat AMF',
            'handle' => 'amfCertificate',
            'instructions' => 'Le numéro seulement (ex. : 123456). Laissez vide pour ne rien afficher.',
        ]);
        if (!$field->id && !$fields->saveField($field)) {
            throw new \RuntimeException('Champ amfCertificate : ' . json_encode($field->getErrors()));
        }

        $set = $globals->getSetByHandle('contact');
        $layout = $set->getFieldLayout();
        if ($layout->getFieldByHandle('amfCertificate')) {
            return true;
        }

        // Placé juste après le nom de la courtière.
        $tab = $layout->getTabs()[0];
        $elements = [];
        foreach ($tab->getElements() as $element) {
            $elements[] = $element;
            if ($element instanceof CustomField && $element->getField()->handle === 'contactName') {
                $elements[] = new CustomField($field);
            }
        }
        $tab->setElements($elements);
        $set->setFieldLayout($layout);

        if (!$globals->saveSet($set)) {
            throw new \RuntimeException('Global contact : ' . json_encode($set->getErrors()));
        }
        return true;
    }

    public function safeDown(): bool
    {
        echo "m261216_150000_amf_certificate ne peut pas être annulée.\n";
        return false;
    }
}

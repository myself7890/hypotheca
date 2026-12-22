<?php

namespace craft\contentmigrations;

use Craft;
use craft\ckeditor\Field as CkeditorField;
use craft\db\Migration;
use craft\elements\Entry;
use craft\htmlfield\HtmlFieldData;

/**
 * Les longs textes passent de texte brut à CKEditor (gras, italique, liens, listes).
 * Le texte déjà saisi est converti en HTML : un paragraphe par bloc séparé d'une ligne vide,
 * <br> aux retours simples.
 */
class m261216_120000_ckeditor_long_texts extends Migration
{
    private const HANDLES = ['introText', 'blockText', 'quoteText', 'ratesNote', 'contactText', 'requestSuccess'];

    public function safeUp(): bool
    {
        $fields = Craft::$app->getFields();

        // 1. Valeurs actuelles, lues tant que les champs sont encore en texte brut.
        $values = [];
        foreach (Entry::find()->status(null)->site('*')->all() as $entry) {
            foreach (self::HANDLES as $handle) {
                if ($entry->getFieldLayout()?->getFieldByHandle($handle)) {
                    // En déploiement, `craft up` applique la config projet avant cette migration :
                    // le champ peut déjà être un CKEditor qui contient encore le texte brut.
                    $value = $entry->getFieldValue($handle);
                    $text = $value instanceof HtmlFieldData ? $value->getRawContent() : (string)$value;
                    $values[] = [$entry->id, $entry->siteId, $handle, $text];
                }
            }
        }

        // 2. Changement de type : même id/uid, le contenu reste attaché au champ.
        foreach (self::HANDLES as $handle) {
            $old = $fields->getFieldByHandle($handle);
            if ($old instanceof CkeditorField) {
                continue;
            }
            $field = new CkeditorField([
                'id' => $old->id,
                'uid' => $old->uid,
                'name' => $old->name,
                'handle' => $old->handle,
                'instructions' => $old->instructions,
                'searchable' => $old->searchable,
                'translationMethod' => $old->translationMethod,
                'translationKeyFormat' => $old->translationKeyFormat,
                'toolbar' => ['bold', 'italic', '|', 'link', '|', 'bulletedList', 'numberedList'],
                'headingLevels' => false,
                'availableVolumes' => [],
                'availableTransforms' => [],
                'purifyHtml' => true,
            ]);
            if (!$fields->saveField($field)) {
                throw new \RuntimeException("Champ $handle : " . json_encode($field->getErrors()));
            }
        }

        // 3. Conversion du contenu existant.
        $elements = Craft::$app->getElements();
        foreach ($values as [$id, $siteId, $handle, $text]) {
            $entry = Entry::find()->id($id)->siteId($siteId)->status(null)->one();
            if (!$entry) {
                continue;
            }
            $entry->setFieldValue($handle, self::textToHtml($text));
            if (!$elements->saveElement($entry, false)) {
                throw new \RuntimeException("Entrée $id ($handle) : " . json_encode($entry->getErrors()));
            }
        }

        return true;
    }

    private static function textToHtml(string $text): ?string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $text));
        if ($text === '') {
            return null;
        }
        if (str_starts_with($text, '<')) {
            return $text; // déjà du HTML : migration ré-exécutable
        }
        $paragraphs = preg_split('/\n\s*\n/', $text);
        $html = array_map(
            fn(string $p) => '<p>' . str_replace("\n", '<br>', htmlspecialchars(trim($p), ENT_NOQUOTES | ENT_HTML5, 'UTF-8', false)) . '</p>',
            $paragraphs,
        );
        return implode('', $html);
    }

    public function safeDown(): bool
    {
        echo "m261216_120000_ckeditor_long_texts ne peut pas être annulée.\n";
        return false;
    }
}

import { test } from 'node:test';
import assert from 'node:assert/strict';
import { linkTerms } from './richText.js';

const link = (term, href = `#${term}`) => ({ term, href });

test('lie le terme sans tenir compte de la casse et garde la casse du texte', () => {
  assert.equal(
    linkTerms('<p>Achat et refinancement</p>', [link('Refinancement', '#refinancement')]),
    '<p>Achat et <a href="#refinancement">refinancement</a></p>',
  );
});

test('ne lie que la première occurrence', () => {
  assert.equal(linkTerms('<p>achat, achat</p>', [link('achat')]), '<p><a href="#achat">achat</a>, achat</p>');
});

test('ne touche pas au texte d’un lien existant', () => {
  assert.equal(
    linkTerms('<p><a href="/x">achat</a> puis achat</p>', [link('achat')]),
    '<p><a href="/x">achat</a> puis <a href="#achat">achat</a></p>',
  );
});

test('ne touche pas aux attributs', () => {
  assert.equal(linkTerms('<p><a href="/achat">ici</a></p>', [link('achat')]), '<p><a href="/achat">ici</a></p>');
});

test('respecte le début de mot', () => {
  assert.equal(linkTerms('<p>rachat</p>', [link('achat')]), '<p>rachat</p>');
});

test('gère les caractères spéciaux du terme', () => {
  assert.equal(
    linkTerms('<p>Prêt &amp; marge</p>', [link('Prêt & marge', '#pret')]),
    '<p><a href="#pret">Prêt &amp; marge</a></p>',
  );
});

test('texte vide', () => {
  assert.equal(linkTerms('', [link('achat')]), '');
});

test('plusieurs termes, texte en gras conservé', () => {
  assert.equal(
    linkTerms('<p><strong>Achat</strong> ou transfert</p>', [link('achat'), link('transfert')]),
    '<p><strong><a href="#achat">Achat</a></strong> ou <a href="#transfert">transfert</a></p>',
  );
});

test('terme avec apostrophe (texte CKEditor : apostrophe non encodée)', () => {
  assert.equal(
    linkTerms("<p>Le prêt d'achat</p>", [link("Prêt d'achat", '#pret')]),
    "<p>Le <a href=\"#pret\">prêt d'achat</a></p>",
  );
});

test('terme commençant par une lettre accentuée', () => {
  assert.equal(linkTerms('<p>Votre échéance</p>', [link('Échéance')]), '<p>Votre <a href="#Échéance">échéance</a></p>');
});

test('un terme suivant ne se glisse pas dans le lien qui vient d’être inséré', () => {
  assert.equal(
    linkTerms('<p>achat ou transfert</p>', [link('achat', '#transfert'), link('transfert')]),
    '<p><a href="#transfert">achat</a> ou <a href="#transfert">transfert</a></p>',
  );
});

const escapeHtml = (s) =>
  s.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
// Le texte produit par CKEditor n'encode que & < > (pas les guillemets ni les apostrophes).
const escapeText = (s) => s.replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' })[c]);
const escapeRe = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

/**
 * Transforme en lien la première occurrence de chaque terme dans un texte HTML (issu de CKEditor).
 * Seul le texte est touché : jamais les balises ni leurs attributs, ni le texte d'un lien existant.
 * @param {string} html
 * @param {{ term: string, href: string }[]} links
 * @returns {string}
 */
export function linkTerms(html, links) {
  let out = html ?? '';
  for (const { term, href } of links) {
    if (!term) continue;
    // Redécoupé à chaque terme : les liens déjà insérés deviennent des balises.
    const parts = out.split(/(<[^>]+>)/);
    // Début de mot, y compris pour les lettres accentuées (\b ne les reconnaît pas).
    const re = new RegExp(`(?<![\\p{L}\\p{N}])(${escapeRe(escapeText(term))})`, 'iu');
    let inLink = 0;
    for (let i = 0; i < parts.length; i++) {
      const part = parts[i];
      if (i % 2 === 1) {
        if (/^<a[\s>]/i.test(part)) inLink++;
        else if (/^<\/a\s*>/i.test(part)) inLink = Math.max(0, inLink - 1);
        continue;
      }
      if (inLink || !re.test(part)) continue;
      parts[i] = part.replace(re, `<a href="${escapeHtml(href)}">$1</a>`);
      break;
    }
    out = parts.join('');
  }
  return out;
}

import { HIV_LANG_FR } from './hivTranslations.js';

let snapshot = null;
let observer = null;
let observerRoot = null;

function buildSnapshot() {
  const out = [];
  const walker = document.createTreeWalker(
    document.body,
    NodeFilter.SHOW_TEXT,
    {
      acceptNode(node) {
        if (!node.nodeValue || !String(node.nodeValue).trim()) return NodeFilter.FILTER_REJECT;
        const parent = node.parentElement;
        if (!parent) return NodeFilter.FILTER_REJECT;
        if (parent.closest('script, style, textarea, select, option')) return NodeFilter.FILTER_REJECT;
        return NodeFilter.FILTER_ACCEPT;
      }
    }
  );
  let n;
  while ((n = walker.nextNode())) {
    out.push({ node: n, original: n.nodeValue });
  }
  return out;
}

function applyToSnapshot(lang) {
  if (!snapshot) snapshot = buildSnapshot();
  snapshot.forEach(({ node, original }) => {
    if (lang === 'en') {
      node.nodeValue = original;
      return;
    }
    const trimmed = original.trim();
    const fr = HIV_LANG_FR[trimmed];
    node.nodeValue = fr ? original.replace(trimmed, fr) : original;
  });
}

export function applyDomLanguage(lang) {
  const normalized = lang === 'fr' ? 'fr' : 'en';
  applyToSnapshot(normalized);
  document.documentElement.setAttribute('lang', normalized);
  document.documentElement.classList.toggle('lang-fr', normalized === 'fr');
}

export function startDomTranslationObserver(root, lang) {
  stopDomTranslationObserver();
  if (lang !== 'fr' || !root) return;
  observerRoot = root;
  let timer = null;
  observer = new MutationObserver(() => {
    clearTimeout(timer);
    timer = setTimeout(() => {
      snapshot = null;
      applyDomLanguage('fr');
    }, 120);
  });
  observer.observe(root, { childList: true, subtree: true, characterData: true });
}

export function stopDomTranslationObserver() {
  if (observer) {
    observer.disconnect();
    observer = null;
  }
  observerRoot = null;
}

export function resetDomTranslationSnapshot() {
  snapshot = null;
}

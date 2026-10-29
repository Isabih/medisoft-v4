import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import { mergeSystemSettings } from '../data/hivSystemDefaults.js';
import { isAdminUser } from './auth.js';
import {
  LANGUAGE_CHANGE_EVENT,
  PAGE_TITLE_KEYS,
  getStoredUiLanguage,
  persistUiLanguage,
  translateText
} from './hivTranslations.js';
import { applyDomLanguage, resetDomTranslationSnapshot, startDomTranslationObserver, stopDomTranslationObserver } from './applyDomTranslations.js';

const I18nContext = createContext({
  uiLanguage: 'en',
  isAdmin: false,
  t: (text) => text,
  pageTitle: (key) => key,
  setUiLanguage: () => false,
  reloadLanguageFromSettings: async () => {}
});

export function I18nProvider({ children }) {
  const [uiLanguage, setUiLanguageState] = useState(() => getStoredUiLanguage());
  const isAdmin = useMemo(() => isAdminUser(), []);

  const applyLanguage = useCallback((lang) => {
    const normalized = lang === 'fr' ? 'fr' : 'en';
    setUiLanguageState(normalized);
    persistUiLanguage(normalized);
    document.documentElement.lang = normalized;
    document.title = normalized === 'fr' ? 'Medisoft Soins VIH' : 'Medisoft HIV Care';
    resetDomTranslationSnapshot();
    applyDomLanguage(normalized);
    window.dispatchEvent(new CustomEvent(LANGUAGE_CHANGE_EVENT, { detail: { lang: normalized } }));
  }, []);

  const reloadLanguageFromSettings = useCallback(async () => {
    try {
      const data = await axiosClient.get('', apiRoute('system-settings'));
      const settings = mergeSystemSettings(data.settings || {});
      localStorage.setItem('medisoft.hiv.systemSettings', JSON.stringify(settings));
      applyLanguage(settings.languages?.uiLanguage || 'en');
      return settings.languages?.uiLanguage || 'en';
    } catch {
      applyLanguage(getStoredUiLanguage());
      return getStoredUiLanguage();
    }
  }, [applyLanguage]);

  useEffect(() => {
    reloadLanguageFromSettings();
  }, [reloadLanguageFromSettings]);

  useEffect(() => {
    const main = document.querySelector('.app-shell main');
    if (uiLanguage === 'fr' && main) {
      startDomTranslationObserver(main, 'fr');
      requestAnimationFrame(() => applyDomLanguage('fr'));
    } else {
      stopDomTranslationObserver();
      applyDomLanguage(uiLanguage);
    }
    return () => stopDomTranslationObserver();
  }, [uiLanguage]);

  const setUiLanguage = useCallback((lang) => {
    if (!isAdminUser()) return false;
    applyLanguage(lang);
    return true;
  }, [applyLanguage]);

  const t = useCallback((text) => translateText(text, uiLanguage), [uiLanguage]);

  const pageTitle = useCallback((pageKey) => {
    const english = PAGE_TITLE_KEYS[pageKey] || 'Dashboard';
    return translateText(english, uiLanguage);
  }, [uiLanguage]);

  const value = useMemo(() => ({
    uiLanguage,
    isAdmin,
    t,
    pageTitle,
    setUiLanguage,
    reloadLanguageFromSettings
  }), [uiLanguage, isAdmin, t, pageTitle, setUiLanguage, reloadLanguageFromSettings]);

  return <I18nContext.Provider value={value}>{children}</I18nContext.Provider>;
}

export function useI18n() {
  return useContext(I18nContext);
}

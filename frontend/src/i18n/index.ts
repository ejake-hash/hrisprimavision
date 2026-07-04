import i18n from 'i18next'
import { initReactI18next } from 'react-i18next'
import id from './locales/id.json'

// Bahasa Indonesia is the default and fallback language (PRD §7.5).
i18n.use(initReactI18next).init({
  resources: {
    id: { translation: id },
  },
  lng: 'id',
  fallbackLng: 'id',
  interpolation: { escapeValue: false },
})

export default i18n

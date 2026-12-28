import { getLocale, t } from './i18n.js'

// Liste complète des pays européens
export const europeanCountries = [
  'Albanie',
  'Allemagne',
  'Andorre',
  'Autriche',
  'Belgique',
  'Biélorussie',
  'Bosnie-Herzégovine',
  'Bulgarie',
  'Chypre',
  'Croatie',
  'Danemark',
  'Espagne',
  'Estonie',
  'Finlande',
  'France',
  'Grèce',
  'Hongrie',
  'Irlande',
  'Islande',
  'Italie',
  'Kosovo',
  'Lettonie',
  'Liechtenstein',
  'Lituanie',
  'Luxembourg',
  'Macédoine du Nord',
  'Malte',
  'Moldavie',
  'Monaco',
  'Monténégro',
  'Norvège',
  'Pays-Bas',
  'Pologne',
  'Portugal',
  'République Tchèque',
  'Roumanie',
  'Royaume-Uni',
  'Russie',
  'Saint-Marin',
  'Serbie',
  'Slovaquie',
  'Slovénie',
  'Suède',
  'Suisse',
  'Ukraine',
  'Vatican'
]

// Correspondance nom de pays (FR) -> code ISO 3166-1 alpha-2, pour le géocodage structuré
export const countryCodes = {
  'Albanie': 'al',
  'Allemagne': 'de',
  'Andorre': 'ad',
  'Autriche': 'at',
  'Belgique': 'be',
  'Biélorussie': 'by',
  'Bosnie-Herzégovine': 'ba',
  'Bulgarie': 'bg',
  'Chypre': 'cy',
  'Croatie': 'hr',
  'Danemark': 'dk',
  'Espagne': 'es',
  'Estonie': 'ee',
  'Finlande': 'fi',
  'France': 'fr',
  'Grèce': 'gr',
  'Hongrie': 'hu',
  'Irlande': 'ie',
  'Islande': 'is',
  'Italie': 'it',
  'Kosovo': 'xk',
  'Lettonie': 'lv',
  'Liechtenstein': 'li',
  'Lituanie': 'lt',
  'Luxembourg': 'lu',
  'Macédoine du Nord': 'mk',
  'Malte': 'mt',
  'Moldavie': 'md',
  'Monaco': 'mc',
  'Monténégro': 'me',
  'Norvège': 'no',
  'Pays-Bas': 'nl',
  'Pologne': 'pl',
  'Portugal': 'pt',
  'République Tchèque': 'cz',
  'Roumanie': 'ro',
  'Royaume-Uni': 'gb',
  'Russie': 'ru',
  'Saint-Marin': 'sm',
  'Serbie': 'rs',
  'Slovaquie': 'sk',
  'Slovénie': 'si',
  'Suède': 'se',
  'Suisse': 'ch',
  'Ukraine': 'ua',
  'Vatican': 'va'
}

// Fonction pour remplir un select avec les pays
export function populateCountrySelect(selectElement) {
  if (!selectElement) return

  // Garder l'option par défaut
  const defaultOption = selectElement.querySelector('option[value=""]')
  
  // Vider le select sauf l'option par défaut
  selectElement.innerHTML = defaultOption ? defaultOption.outerHTML : `<option value="">${t('createEvent.selectCountry')}</option>`

  // Ajouter tous les pays : la valeur reste le nom français enregistré en base, seul le libellé est traduit
  getSortedCountries().forEach(country => {
    const option = document.createElement('option')
    option.value = country
    option.textContent = translateCountry(country)
    selectElement.appendChild(option)
  })
}

// Nom du pays dans la langue affichée (les pays sont enregistrés en français en base)
export function translateCountry(country) {
  const code = countryCodes[country]
  if (!code) return country || ''

  try {
    const displayNames = new Intl.DisplayNames([getLocale()], { type: 'region' })
    return displayNames.of(code.toUpperCase()) || country
  } catch (error) {
    // Navigateur trop ancien pour Intl.DisplayNames : on garde le nom français
    return country
  }
}

// Pays triés selon leur nom traduit, pour que les listes déroulantes restent alphabétiques
export function getSortedCountries() {
  return [...europeanCountries].sort((a, b) =>
    translateCountry(a).localeCompare(translateCountry(b), getLocale())
  )
}

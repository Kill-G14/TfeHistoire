import { config } from '../config.js'
import { t } from '../utils/i18n.js'

// Validator pour l'authentification - Validation des données utilisateur

/**
 * Valide une adresse email
 * 
 * @param {string} email - L'email à valider
 * @returns {{valid: boolean, error: string|null}}
 */
export function validateEmail(email) {
  const trimmedEmail = email.trim()
  
  if (trimmedEmail === '') {
    return {
      valid: false,
      error: t('validation.emailRequired')
    }
  }
  
  // Regex email simple mais efficace
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
  
  if (!emailRegex.test(trimmedEmail)) {
    return {
      valid: false,
      error: t('validation.emailInvalid')
    }
  }
  
  return {
    valid: true,
    error: null
  }
}

/**
 * Valide un mot de passe
 * 
 * @param {string} password - Le mot de passe à valider
 * @param {Object} options - Options de validation
 * @param {number} options.minLength - Longueur minimale (défaut: 8)
 * @param {boolean} options.required - Si le champ est requis (défaut: true)
 * @returns {{valid: boolean, error: string|null}}
 */
export function validatePassword(password, options = {}) {
  const {
    minLength = config.MIN_PASSWORD_LENGTH,
    required = true
  } = options
  
  if (password === '' && required) {
    return {
      valid: false,
      error: t('validation.passwordRequired')
    }
  }
  
  if (password === '' && !required) {
    return {
      valid: true,
      error: null
    }
  }
  
  if (password.length < minLength) {
    return {
      valid: false,
      error: t('validation.passwordMinLength', { min: minLength })
    }
  }
  
  return {
    valid: true,
    error: null
  }
}

/**
 * Valide un mot de passe déjà enregistré (connexion, mot de passe actuel) : il doit seulement être rempli.
 * Les comptes créés avant la règle des 8 caractères doivent pouvoir continuer à se connecter.
 * 
 * @param {string} password - Le mot de passe à valider
 * @returns {{valid: boolean, error: string|null}}
 */
export function validateExistingPassword(password) {
  return validatePassword(password, { minLength: 1 })
}

/**
 * Valide un nom d'utilisateur
 * 
 * @param {string} name - Le nom à valider
 * @param {Object} options - Options de validation
 * @param {number} options.minLength - Longueur minimale (défaut: 2)
 * @returns {{valid: boolean, error: string|null}}
 */
export function validateName(name, options = {}) {
  const {
    minLength = 2
  } = options
  
  const trimmedName = name.trim()
  
  if (trimmedName === '') {
    return {
      valid: false,
      error: t('validation.nameRequired')
    }
  }
  
  if (trimmedName.length < minLength) {
    return {
      valid: false,
      error: t('validation.nameMinLength', { min: minLength })
    }
  }
  
  return {
    valid: true,
    error: null
  }
}

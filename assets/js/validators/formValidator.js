// Validator utilitaire pour la gestion des formulaires

/**
 * Marque un champ de formulaire comme invalide et affiche le message d'erreur
 * 
 * @param {HTMLElement} input - L'élément input
 * @param {HTMLElement} errorDiv - L'élément d'affichage de l'erreur
 * @param {string} message - Le message d'erreur
 */
export function setFieldError(input, errorDiv, message) {
  if (!input) return
  
  input.classList.add('is-invalid')
  input.classList.remove('is-valid')
  
  if (errorDiv) {
    errorDiv.textContent = message
    errorDiv.style.display = 'block'
  }
}

/**
 * Marque un champ de formulaire comme valide et masque le message d'erreur
 * 
 * @param {HTMLElement} input - L'élément input
 * @param {HTMLElement} errorDiv - L'élément d'affichage de l'erreur
 */
export function setFieldValid(input, errorDiv) {
  if (!input) return
  
  input.classList.remove('is-invalid')
  input.classList.add('is-valid')
  
  if (errorDiv) {
    errorDiv.textContent = ''
    errorDiv.style.display = 'none'
  }
}

/**
 * Réinitialise l'état de validation d'un champ
 * 
 * @param {HTMLElement} input - L'élément input
 * @param {HTMLElement} errorDiv - L'élément d'affichage de l'erreur
 */
export function clearFieldValidation(input, errorDiv) {
  if (!input) return
  
  input.classList.remove('is-invalid', 'is-valid')
  
  if (errorDiv) {
    errorDiv.textContent = ''
    errorDiv.style.display = 'none'
  }
}

/**
 * Valide un champ et applique visuellement le résultat
 * 
 * @param {HTMLElement} input - L'élément input
 * @param {HTMLElement} errorDiv - L'élément d'affichage de l'erreur
 * @param {Function} validationFn - Fonction de validation qui retourne {valid, error}
 * @param {*} value - La valeur à valider
 * @returns {boolean} - true si valide, false sinon
 */
export function validateField(input, errorDiv, validationFn, value) {
  const result = validationFn(value)
  
  if (result.valid) {
    setFieldValid(input, errorDiv)
    return true
  } else {
    setFieldError(input, errorDiv, result.error)
    return false
  }
}

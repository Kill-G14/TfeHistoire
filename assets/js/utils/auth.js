// Gestion de l'authentification

import { storage } from "./storage.js";
import AuthManager from "../managers/AuthManager.js";

const AUTH_KEY = "memoriaeventia_user";
const TOKEN_KEY = "memoriaeventia_token";

export const auth = {
  // Vérifier si l'utilisateur est connecté
  isLoggedIn() {
    return !!storage.get(TOKEN_KEY);
  },

  // Récupérer l'utilisateur connecté
  getUser() {
    return storage.get(AUTH_KEY);
  },

  // Mettre à jour l'utilisateur stocké (ex. après un changement de nom)
  setUser(user) {
    storage.set(AUTH_KEY, user);
  },

  // Connexion avec appel API
  async login(email, password) {
    const result = await AuthManager.login(email, password);

    if (result.success) {
      // Stocker l'utilisateur et le token
      storage.set(AUTH_KEY, result.data.user);
      storage.set(TOKEN_KEY, result.data.token);
    }

    return result;
  },

  // Inscription avec appel API
  async register(email, password, name, acceptTerms) {
    const result = await AuthManager.register(
      email,
      password,
      name,
      acceptTerms,
    );

    if (result.success) {
      // Stocker l'utilisateur et le token
      storage.set(AUTH_KEY, result.data.user);
      storage.set(TOKEN_KEY, result.data.token);
    }

    return result;
  },

  // Déconnexion avec appel API
  async logout() {
    const token = storage.get(TOKEN_KEY);

    if (token) {
      await AuthManager.logout(token);
    }

    // Supprimer les données locales dans tous les cas
    storage.remove(AUTH_KEY);
    storage.remove(TOKEN_KEY);

    return { success: true };
  },

  // Récupérer le token
  getToken() {
    return storage.get(TOKEN_KEY);
  },

  // Vérifier auprès du serveur que le token stocké est encore valide
  async validateSession() {
    const token = this.getToken();
    if (!token) {
      return { valid: false };
    }

    const result = await AuthManager.getCurrentUser(token);

    if (!result.success) {
      // Token expiré/invalide : nettoyer les données locales
      storage.remove(AUTH_KEY);
      storage.remove(TOKEN_KEY);
      return { valid: false };
    }

    // Rafraîchir le cache utilisateur avec les données à jour du serveur
    storage.set(AUTH_KEY, result.data);
    return { valid: true, user: result.data };
  },
};

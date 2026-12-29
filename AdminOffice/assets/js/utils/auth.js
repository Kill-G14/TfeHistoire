// Gestion de l'authentification admin
import AuthManager from "../managers/AuthManager.js";
import { storage, helpers } from "./helpers.js";

export const auth = {
  // Vérifier la session auprès du serveur, à appeler avant de charger une page.
  // Renvoie false si l'utilisateur est redirigé (la page doit alors s'arrêter).
  async requireAuth(adminOnly = false) {
    const token = storage.getToken();
    if (!token) {
      this.redirectToLogin();
      return false;
    }

    const result = await AuthManager.checkToken(token);

    // Serveur injoignable : la session est peut-être valide, on ne déconnecte pas
    if (result.isNetworkError) {
      helpers.showToast(result.message, "error");
      return true;
    }

    const user = result.success ? result.data : null;
    if (!user || (!user.is_admin && !user.is_moderator)) {
      this.redirectToLogin();
      return false;
    }

    if (adminOnly && !user.is_admin) {
      window.location.href = "dashboard.html";
      return false;
    }

    // Les éléments .admin-only restent masqués pour un modérateur (voir custom.css)
    document.body.classList.toggle("is-admin", user.is_admin);
    return true;
  },

  redirectToLogin() {
    storage.removeToken();
    window.location.href = "login.html";
  },

  // Déconnexion
  async logout() {
    await AuthManager.logout(storage.getToken());
    this.redirectToLogin();
  },
};

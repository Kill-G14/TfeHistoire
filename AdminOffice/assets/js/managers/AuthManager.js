// Manager pour la gestion de l'authentification admin
import { postApi } from "../utils/api.js";

const API_FILE = "authApi.php";

class AuthManager {
  // Connexion admin/moderator
  async login(email, password) {
    return await postApi(API_FILE, { action: "login", email, password });
  }

  // Déconnexion
  async logout(token) {
    return await postApi(API_FILE, { action: "logout", token });
  }

  // Vérifier le token : renvoie l'utilisateur si la session est valide
  async checkToken(token) {
    return await postApi(API_FILE, { action: "getCurrentUser", token });
  }
}

export default new AuthManager();

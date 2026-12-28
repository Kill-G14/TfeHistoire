// Vue À propos

import { loadPageTemplate } from "../utils/templateLoader.js";
import { t } from "../utils/i18n.js";

// Métadonnées de la vue
export const meta = {
  title: t("pages.aboutTitle"),
  description: t("pages.aboutDescription"),
};

// Template HTML
let template = "";

// Fonction mount (appelée lors du chargement de la vue)
export async function mount(container, params) {
  // Charger le template
  // Page rédigée dans chaque langue : assets/i18n/pages/<langue>/about.html
  template = await loadPageTemplate("about");

  // Injecter le template
  container.innerHTML = template;
}

// Fonction unmount (appelée avant de quitter la vue)
export async function unmount() {
  // Pas de nettoyage nécessaire pour cette page statique
}

// Export par défaut
export default { mount, unmount, meta };

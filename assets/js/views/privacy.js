// Vue Politique de confidentialité

import { loadPageTemplate } from "../utils/templateLoader.js";
import { t } from "../utils/i18n.js";
import { buildTableOfContents } from "../utils/tableOfContents.js";

// Métadonnées de la vue
export const meta = {
  title: t("pages.privacyTitle"),
  description: t("pages.privacyDescription"),
};

// Template HTML
let template = "";

// Fonction mount (appelée lors du chargement de la vue)
export async function mount(container, params) {
  // Charger le template
  // Page rédigée dans chaque langue : assets/i18n/pages/<langue>/privacy.html
  template = await loadPageTemplate("privacy");

  // Injecter le template
  container.innerHTML = template;

  // Sommaire cliquable pour naviguer dans les sections
  buildTableOfContents(container);
}

// Fonction unmount (appelée avant de quitter la vue)
export async function unmount() {
  // Pas de nettoyage nécessaire pour cette page statique
}

// Export par défaut
export default { mount, unmount, meta };

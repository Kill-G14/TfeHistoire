// Tests des textes et des listes partagées entre le site et le serveur.
// Lancer depuis la racine du projet : node --test

import { test } from "node:test";
import assert from "node:assert/strict";
import { existsSync, globSync, readFileSync } from "node:fs";

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), "utf8");
const LANGUAGES = ["en", "nl", "de", "es", "it"];

// { a: { b: "texte" } } -> { "a.b": "texte" }
function flatten(texts, prefix = "") {
  return Object.entries(texts).reduce((result, [key, value]) => {
    const path = prefix + key;
    return typeof value === "object"
      ? { ...result, ...flatten(value, `${path}.`) }
      : { ...result, [path]: value };
  }, {});
}
const getVariables = (text) => (text.match(/\{\w+\}/g) || []).sort();
const getPhpList = (name) => {
  const source = read("BackEnd/Src/Validators/EventValidator.php");
  const list = source.match(new RegExp(`const ${name} = \\[([\\s\\S]*?)\\];`))[1];
  return [...list.matchAll(/'([^']+)'/g)].map((match) => match[1]).sort();
};

const reference = flatten(JSON.parse(read("assets/i18n/fr.json")));

for (const language of LANGUAGES) {
  test(`traductions ${language} : mêmes clés et variables que le français`, () => {
    const texts = flatten(JSON.parse(read(`assets/i18n/${language}.json`)));
    assert.deepEqual(Object.keys(texts).sort(), Object.keys(reference).sort());
    for (const [key, text] of Object.entries(reference)) {
      assert.deepEqual(getVariables(texts[key]), getVariables(text), key);
    }
  });

  test(`pages de texte ${language} : toutes présentes`, () => {
    for (const page of ["about", "faq", "privacy", "terms"]) {
      assert.ok(existsSync(new URL(`../assets/i18n/pages/${language}/${page}.html`, import.meta.url)), page);
    }
  });
}

test("textes appelés par t(\"...\") dans le site : tous définis", () => {
  const files = globSync("assets/js/**/*.js", { cwd: new URL("..", import.meta.url) });
  assert.ok(files.length > 10);
  for (const file of files) {
    const source = read(file.replaceAll("\\", "/")).replace(/\/\*[\s\S]*?\*\/|^\s*\/\/.*$/gm, "");
    for (const [, key] of source.matchAll(/\bt\(\s*["']([\w.]+)["']/g)) {
      // Les textes au pluriel ont une clé par forme (.one, .other)
      assert.ok(key in reference || `${key}.other` in reference, `${file} : ${key}`);
    }
  }
});

test("catégories identiques dans le formulaire et sur le serveur", () => {
  const select = read("assets/templates/views/createEvent.html").match(/id="category"[\s\S]*?<\/select>/)[0];
  const categories = [...select.matchAll(/<option value="([^"]+)"/g)].map((match) => match[1]).sort();
  assert.deepEqual(categories, getPhpList("CATEGORIES"));
});

test("pays identiques sur le site et sur le serveur", () => {
  const source = read("assets/js/utils/countries.js");
  for (const country of getPhpList("COUNTRIES")) {
    assert.ok(source.includes(`'${country}'`), country);
  }
});

test("longueur du mot de passe identique sur le site et sur le serveur", () => {
  const site = read("assets/js/config.js").match(/MIN_PASSWORD_LENGTH: (\d+)/)[1];
  const server = read("BackEnd/Src/Validators/UserValidator.php").match(/MIN_PASSWORD_LENGTH = (\d+)/)[1];
  assert.equal(site, server);
});

test("composants : aucun identifiant HTML en double", () => {
  // Les composants cohabitent dans la page : un doublon masque l'élément attendu
  const files = globSync("assets/components/*.html", { cwd: new URL("..", import.meta.url) });
  const ids = files.flatMap((file) =>
    [...read(file.replaceAll("\\", "/")).matchAll(/\sid="([^"]+)"/g)].map((match) => match[1]),
  );
  assert.ok(ids.length > 10);
  assert.deepEqual(ids.filter((id, index) => ids.indexOf(id) !== index), []);
});

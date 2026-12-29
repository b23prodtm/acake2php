'use strict';
/**
 * Vérification reproductible de la configuration CookieConsent :
 *   node --test app/tests/js/cookieconsent-config.test.js
 *
 * Couvre le premier affichage (autoShow, opt-in), le refus et la
 * personnalisation (catégories), la réouverture (lien permanent dans
 * les gabarits, testé côté PHP) et l'absence de script non essentiel
 * avant accord (aucune catégorie d'analyse, publicité désactivée et
 * bloquée côté serveur, rechargement au retrait).
 */
const test = require('node:test');
const assert = require('node:assert');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

function loadConfig() {
    const file = path.join(__dirname, '..', '..', 'webroot', 'js', 'cookieconsent-config.js');
    const code = fs.readFileSync(file, 'utf8');
    let runConfig = null;
    let reloads = 0;
    const sandbox = {
        console,
        window: null
    };
    sandbox.window = {
        CookieConsent: { run: (config) => { runConfig = config; } },
        location: { reload: () => { reloads += 1; } }
    };
    vm.createContext(sandbox);
    vm.runInContext(code, sandbox);
    return { config: runConfig, reloads: () => reloads };
}

test('premier affichage : opt-in, autoShow, choix 6 mois', () => {
    const { config } = loadConfig();
    assert.ok(config, 'CookieConsent.run doit être appelé');
    assert.strictEqual(config.mode, 'opt-in');
    assert.strictEqual(config.autoShow, true);
    assert.strictEqual(config.cookie.name, 'cc_cookie');
    assert.strictEqual(config.cookie.expiresAfterDays, 182);
});

test('boutons français au même niveau', () => {
    const { config } = loadConfig();
    assert.strictEqual(config.guiOptions.consentModal.equalWeightButtons, true);
    assert.strictEqual(config.guiOptions.preferencesModal.equalWeightButtons, true);
    const fr = config.language.translations.fr;
    assert.strictEqual(config.language.default, 'fr');
    assert.strictEqual(fr.consentModal.acceptNecessaryBtn, 'Tout refuser');
    assert.strictEqual(fr.consentModal.showPreferencesBtn, 'Personnaliser');
    assert.strictEqual(fr.consentModal.acceptAllBtn, 'Tout accepter');
});

test('catégories : nécessaires verrouillés, publicité opt-in, pas d\'analyse', () => {
    const { config } = loadConfig();
    assert.strictEqual(Object.keys(config.categories).sort().join(','), 'necessary,publicite');
    assert.strictEqual(config.categories.necessary.enabled, true);
    assert.strictEqual(config.categories.necessary.readOnly, true);
    assert.strictEqual(config.categories.publicite.enabled, false);
    const sections = config.language.translations.fr.preferencesModal.sections;
    assert.strictEqual(
        sections.filter((s) => s.linkedCategory).map((s) => s.linkedCategory).join(','),
        'necessary,publicite'
    );
});

test('retrait effectif : rechargement quand la publicité change', () => {
    const { config, reloads } = loadConfig();
    config.onChange({ changedCategories: [] });
    assert.strictEqual(reloads(), 0);
    config.onChange({ changedCategories: ['publicite'] });
    assert.strictEqual(reloads(), 1);
});

test('premier accord publicitaire : rechargement pour rendu serveur', () => {
    const { config, reloads } = loadConfig();
    config.onFirstConsent({ cookie: { categories: ['necessary'] } });
    assert.strictEqual(reloads(), 0);
    config.onFirstConsent({ cookie: { categories: ['necessary', 'publicite'] } });
    assert.strictEqual(reloads(), 1);
});

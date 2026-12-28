/**
 * CookieConsent v3.3.1 (vanilla-cookieconsent, MIT) — configuration du site.
 *
 * Audit du code (branche fix/compose, 2026-12-28) :
 * - Aucun script d'analyse d'audience, aucun pixel, aucun iframe tiers,
 *   aucun localStorage/sessionStorage dans le code du dépôt.
 * - Cookies strictement nécessaires : session CakePHP, jeton CSRF
 *   (CsrfProtectionMiddleware, httpOnly), session PHP du CMS e13
 *   (langue, captcha, connexion admin/boutique), cookie de connexion
 *   boutique « eShopClient » posé uniquement après authentification,
 *   et le cookie de consentement « cc_cookie » lui-même.
 * - Seul contenu non essentiel référencé : les éléments publicitaires
 *   Google AdSense (Page::getAdElement() : bannière, recherche,
 *   résultats de recherche). Ils sont bloqués côté serveur tant que la
 *   catégorie « publicite » n'est pas acceptée ; leurs gabarits sont
 *   d'ailleurs absents du dépôt, donc aucun script Google n'est livré
 *   aujourd'hui, même après acceptation.
 *
 * Le choix est conservé 182 jours (6 mois). Le lien permanent
 * « Gérer mes cookies » (data-cc="show-preferencesModal") rouvre les
 * préférences ; tout changement de la catégorie « publicite » recharge
 * la page pour que le blocage serveur s'applique immédiatement
 * (acceptation comme retrait).
 */
(function (global) {
    'use strict';

    function reloadIfAdsChanged(changedCategories) {
        if (changedCategories && changedCategories.indexOf('publicite') !== -1 &&
                global.location && typeof global.location.reload === 'function') {
            global.location.reload();
        }
    }

    var config = {
        mode: 'opt-in',
        autoShow: true,
        cookie: {
            name: 'cc_cookie',
            path: '/',
            sameSite: 'Lax',
            expiresAfterDays: 182
        },
        guiOptions: {
            consentModal: {
                layout: 'cloud inline',
                position: 'bottom center',
                equalWeightButtons: true,
                flipButtons: false
            },
            preferencesModal: {
                layout: 'box',
                equalWeightButtons: true,
                flipButtons: false
            }
        },
        categories: {
            necessary: {
                enabled: true,
                readOnly: true
            },
            publicite: {
                enabled: false,
                readOnly: false,
                autoClear: {
                    cookies: [
                        { name: /^(_gcl_|_gac_|__gads|__gpi)/ }
                    ]
                }
            }
        },
        onFirstConsent: function (param) {
            // Les encarts publicitaires sont rendus côté serveur : si la
            // publicité vient d'être acceptée, recharger pour les afficher.
            if (param && param.cookie && param.cookie.categories &&
                    param.cookie.categories.indexOf('publicite') !== -1 &&
                    global.location && typeof global.location.reload === 'function') {
                global.location.reload();
            }
        },
        onChange: function (param) {
            reloadIfAdsChanged(param && param.changedCategories);
        },
        language: {
            default: 'fr',
            translations: {
                fr: {
                    consentModal: {
                        title: 'Nous utilisons des cookies',
                        description: 'Nous utilisons des cookies strictement nécessaires au fonctionnement du site. ' +
                            'Avec votre accord, nous affichons aussi des encarts publicitaires Google AdSense. ' +
                            'Aucun cookie publicitaire n\'est déposé et aucun script publicitaire n\'est chargé avant votre choix. ' +
                            'Votre choix est conservé 6 mois et modifiable à tout moment via le lien « Gérer mes cookies ».',
                        acceptAllBtn: 'Tout accepter',
                        acceptNecessaryBtn: 'Tout refuser',
                        showPreferencesBtn: 'Personnaliser'
                    },
                    preferencesModal: {
                        title: 'Gérer mes cookies',
                        acceptAllBtn: 'Tout accepter',
                        acceptNecessaryBtn: 'Tout refuser',
                        savePreferencesBtn: 'Enregistrer mes choix',
                        closeIconLabel: 'Fermer',
                        sections: [
                            {
                                title: 'Vos choix',
                                description: 'Vous pouvez accepter, refuser ou personnaliser les cookies non essentiels. ' +
                                    'Le retrait de votre accord est possible à tout moment via le lien permanent « Gérer mes cookies » en bas de page, ' +
                                    'et prend effet immédiatement.'
                            },
                            {
                                title: 'Cookies strictement nécessaires',
                                description: 'Indispensables au fonctionnement du site, ils ne peuvent pas être désactivés : ' +
                                    'session CakePHP, jeton de sécurité CSRF, session du CMS e13 (langue choisie, captcha, connexion administrateur et boutique), ' +
                                    'cookie de connexion boutique posé uniquement après authentification, et cookie mémorisant votre choix de consentement (6 mois). ' +
                                    'Aucun cookie d\'analyse d\'audience n\'est utilisé sur ce site.',
                                linkedCategory: 'necessary'
                            },
                            {
                                title: 'Publicité (Google AdSense)',
                                description: 'Encarts publicitaires Google AdSense (bannière et recherche). ' +
                                    'Ils sont bloqués côté serveur tant que vous n\'avez pas accepté cette catégorie : ' +
                                    'aucun script Google n\'est chargé et aucun cookie publicitaire n\'est déposé avant votre accord. ' +
                                    'Si vous retirez votre accord, les encarts cessent d\'être affichés et les cookies publicitaires connus sont effacés.',
                                linkedCategory: 'publicite'
                            }
                        ]
                    }
                }
            }
        }
    };

    global.AcakeCookieConsent = {
        config: config,
        reloadIfAdsChanged: reloadIfAdsChanged
    };

    if (global.CookieConsent && typeof global.CookieConsent.run === 'function') {
        global.CookieConsent.run(config);
    }
})(typeof window !== 'undefined' ? window : globalThis);

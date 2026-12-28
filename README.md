<!-- toc -->

- [A Cake2PHP website](#a-cake2php-3.x-application)
    + [Quickstart](#quickstart)
    + [Softwares](#softwares)
    + [Configuration](#configuration)
    + [Generate new administrator password](#generate-new-administrator-password)
    + [Plugins](#plugins)
    + [NodeJs packages](#nodejs-packages)
    + [Composer Plugins](#composer-plugins)
    + [Built-in Server](#built-in-server)
    + [PHPUnit Test](#phpunit-test)
    + [Common Issues](FAQ.md#common-issues)
    + [Build Platform](#build-platform)
    + [Docker Hub](#docker-hub)
    + [Cookies](#cookies)
    + [License](#license)

<!-- tocstop -->

A Cake2PHP website
==================
[![Build Status](https://github.com/b23prodtm/acake2php/actions/workflows/build.yml/badge.svg)](https://github.com/b23prodtm/acake2php/actions/workflows/build.yml)
[![CircleCI Status](https://circleci.com/gh/b23prodtm/acake2php.svg?style=svg)](https://app.circleci.com/pipelines/github/b23prodtm/acake2php)

> [The PHP-CMS eShop project was at the origin of this application](https://sourceforge.net/projects/pohse/)

Quickstart
----------
Using the basic container orchestrator or engine to deploy and test, is straitforward.
Currently the deployment script 
```. deploy.sh```
Based on [Balena engine](http://www.balena.io). See more about [NodeJs dependencies](#nodejs-dependencies)

[![balena deploy button](https://www.balena.io/deploy.svg)](https://dashboard.balena-cloud.com/deploy?repoUrl=https://github.com/b23prodtm/acake2php)

### Balena deployment (one-click button)

The deploy button reads the root `docker-compose.yml` as-is: no
`dockerfile:` field (balenaCloud resolves `Dockerfile.armv7hf` /
`Dockerfile.aarch64` / `Dockerfile.amd64` in each service), no build
secrets and no literal secret anywhere in the repository. The public
device URL tunnels to port 80 (`httpd`); MariaDB (3306) and PHP-FPM
(9001) are bound to 127.0.0.1 only.

Deploy to an **existing fleet whose name and architecture you have
confirmed first** (never create a fleet for this without deciding it).
**Before the device first boots**, set these secret **fleet environment
variables** in balenaCloud (the compose file only carries empty
defaults, and `php-fpm` refuses to start while a required one is empty):

| Variable | Purpose |
| --- | --- |
| `MYSQL_ROOT_PASSWORD` | MariaDB root password (also used by balena-storage backups) |
| `MYSQL_PASSWORD` | Application database user password |
| `CAKEPHP_SECURITY_SALT` | CakePHP security salt (long random string) |
| `CAKEPHP_SECURITY_CIPHER_SEED` | CakePHP cipher seed (digits) |
| `SECURITY_SALT` | CakePHP 3 salt; if unset, `CAKEPHP_SECURITY_SALT` is reused |
| `MASTER_PASSWORD_HASH` | php-cms administrator password hash (preferred, see below) |
| `MASTER_PASSWORD` | Alternative: plain admin password, hashed at container start |

Non-secret defaults (`MYSQL_DATABASE`/`MYSQL_USER` = `Acake2php`,
`MYSQL_HOST=db`, debug off) are in `balena.yml` / `docker-compose.yml`
and can be overridden as fleet variables too.

On first boot the MariaDB entrypoint creates the database/user from the
fleet variables, then the `php-fpm` entrypoint
(`Scripts/docker-entrypoint.sh`) waits for the database and runs the
schema migration at runtime. Nothing secret is baked into any image.

For local/CI runs use `docker-compose.<arch>` (generated from
`docker-compose.template` by the balena-cloud-apps CLI route), which
keeps the `dockerfile:`/`env_file` fields and reads the same variables
from your shell environment instead of fleet variables.

Softwares
---------
To deploy a server or onto a container manager like docker, you need at least a developer environment with the following software:
+ PHP 7.4 FPM (Alpine Linux)
+ Apache 2.4 HTTPD (Alpine Linux)
+ MariaDB 10.1 MySQL database
+ Balena Cloud Apps (NodeJS Package)

Configuration
-------------
Once you have got the server up and running (usually in a docker container), the website may not be reacheable until the database is configured.
You need to have network access to the host running the webservice as a container, just connect to it, with BalenaOS it's very easy:

    ./balena-connect-it.sh 22222 <user@host-ip> acake2php

Otherwise use:

    ssh -ttp <port> <user@host-ip> docker exec -it <container-name> "/bin/sh"

Once you're logged in, run as a normal user in `/usr/local/apache2/htdocs #` :

    ./configure.sh -d -i -u

It will configure PHP plugins and migrate the table in databases.
You can also test the configuration, lauch Cake Tests from `/usr/local/apache2/htdocs #` :

    ./test-cake.sh

#### **db** configuration

Container engines provides a sanbox virtual system with some persistent storage. To check that the last database migration was successful, open a pod shell :

    mysql -uroot --password=${MYSQL_ROOT_PASSWORD}

Issue some SQL statements, for instance :

    use aria_db; show tables;

#### **php-fpm** configuration

By editing the files `Config/app_local.template` and `Config/Schema/AppSchema.template` if you wish to modify the database connection and email transport.
You can then re-configure and migrate databases (configuration and migration)

     ./configure.sh -d -i -u
    cake schema update --connection=default

This migrates the databases.

    cake schema update --connection=test

This should mogrates the *test* databases.

More about configuration:

     ./configure.sh --help && ./migrate-database.sh --help

More [common issues](#common-issues)

#### Generate new administrator password

To sign in with staff rights, at http://localhost/admin/index.php, somebody needs a unique password stored in `MASTER_PASSWORD_HASH`. One way to generate this hashed password with "hashed“ encryption and setup:

    ./configure.sh -p <password> -s <hash>

Generate the hash locally with php (do not use the web form on a deployed site: it would send the password over the network):

    php app/webroot/php-cms/e13/etc/getHashPassword.php -p password -s SomeSalt -f output.txt

Then copy it to environment variable `MASTER_PASSWORD_HASH` in runtime context:
 
    MASTER_PASSWORD_HASH=<EncryptedPassword>


One of them must be stored in the local server environment as a system readable variable.

#### PHPUnit Test
JUNIT tests are available with the following call to CAKE server:
Open a Terminal window:

    ./test-cake.sh

There are options (--runner, --travis) dedicated to continuous integration build environments. Use --help to see more about options.

See [below](#common-issues) to allow access on the built-in local service.

Plugins
-------
You do not need to change anything in your existing PHP project's repository.
There are various dependencies.
Plugins are registered in both _packages.json_ and  _app/composer.json_

#### Node modules 

* **package.json**

  List of dependencies to be installed with `npmjs` [here](https://www.npmjs.com).

      npm ci --ignore-scripts

  Re-Install the helper package [balena-cloud-apps](https://www.npmjs.com/package/balena-cloud-apps).
    
      ysrn add balena-cloud-apps

  whenever the system complains about `balena_deploy` not found.

#### Composer Plugins 

* Packagist **composer.json**

  Update all required plugins

      Scripts/composer.sh update

  [Packagist](https://packagist.org).

   Plugins home folder: 
       
       app/Vendor/<package-name>
       app/Plugin/<plugin-name>/

* **Templates files**

  Setup environment variables, build files, ready for deployment with any of the available targets:

      Scripts/update-templates.sh
  
* mod_rewrite.so
  The Apache rewrite module for URL becomes [obsolete on Apache with FPM Proxy FCGI]
  [FilesMatch in etc/apache2/site.conf]
  

Built-in Test Server
---------------
* CakePHP application also supports Docker
* MariaDB 10.1 and later

Start a *local* tedt server machine for testing on port 9000.
Open a Terminal window:

    ./configure.sh -d -i -u
    ./start-cake.sh --docker -c server -p 9000

> Ctrl-click the URL that appear on the terminal. It will open them in the browser. To get more help about the command line interface :

    ./start-cake.sh --help

Build Platform
--------------
   Make changes to **.template** files and update the various arch files. 
    
    update_templates
    ./deploy.sh

   Choose the target architecture 1, 2 or 3 , and then push to balena:
    
    2:balena

   Once connected to your Github account you'll have to push the source files.
   Deploy from a machine that has acces to the internet.
   
   Try local build options if you want to make a Build Test but balena is reliable and secure way.

   You are ready able to deploy to a balena fleet, using their original deployment process.

Docker Hub
----------

  You should configure a DOCKER_USER and DOCKER_PASS as environment variables. You may use an [access_token](https://docs.docker.com/security/for-developers/access-tokens/#use-an-access-token) for DOCKER_PASS for better security.

Cookies
-------
Le consentement cookies est géré par [CookieConsent](https://github.com/orestbida/cookieconsent)
**v3.3.1** (`vanilla-cookieconsent`, licence MIT conservée dans
`app/webroot/vendor/cookieconsent/3.3.1/LICENSE`), **auto-hébergé** :
les fichiers JS/CSS épinglés sont servis localement depuis
`app/webroot/vendor/cookieconsent/3.3.1/`, sans aucun CDN.
Configuration française dans `app/webroot/js/cookieconsent-config.js`.

Audit du code (2026-12-28) et catégories retenues :

| Catégorie | Contenu | Avant choix |
| --- | --- | --- |
| Strictement nécessaires (verrouillés) | Session CakePHP, jeton CSRF (`CsrfProtectionMiddleware`), session PHP du CMS e13 (langue, captcha, connexion admin/boutique), cookie de connexion boutique `eShopClient` posé uniquement après authentification, cookie `cc_cookie` mémorisant le choix | Toujours actifs, expliqués dans les préférences |
| Publicité — Google AdSense (opt-in) | Éléments `Adsense/banner`, `Adsense/search`, `Adsense/search_result` référencés par `Page::getAdElement()` | **Bloqués côté serveur** : aucun script Google chargé, aucun cookie publicitaire déposé |

Aucun script d'analyse d'audience, pixel, iframe tiers ni
`localStorage`/`sessionStorage` n'a été trouvé dans le code ; aucune
catégorie fictive n'est donc proposée. Les gabarits `Adsense/*` sont
absents du dépôt : même après acceptation, aucun encart n'est livré
tant qu'ils ne sont pas restaurés (le blocage serveur s'appliquera
alors automatiquement).

Premier affichage : boutons au même niveau « Tout refuser »,
« Personnaliser », « Tout accepter ». Le choix est conservé **6 mois**
(182 jours). Le lien permanent **« Gérer mes cookies »** en bas de page
(layout CakePHP, page d'accueil et pages e13) rouvre les préférences ;
tout changement de la catégorie publicité recharge la page pour que le
blocage serveur prenne effet immédiatement, retrait compris. La page
d'accueil ne redirige automatiquement vers le site e13 qu'après un
choix déjà exprimé.

Vérification reproductible :

    node --test app/tests/js/cookieconsent-config.test.js
    ./bin/cake test app --filter CookieConsent   # dans le conteneur php-fpm

License
-------
	Copyright 2016-2025 www.b23prodtm.info

   Licensed under the Apache License, Version 2.0 (the "License");
   you may not use this file except in compliance with the License.
   You may obtain a copy of the License at

   * [Apache License, Version 2.0](http://www.apache.org/licenses/LICENSE-2.0)

   Unless required by applicable law or agreed to in writing, software
   distributed under the License is distributed on an "AS IS" BASIS,
   WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
   See the License for the specific language governing permissions and
   limitations under the License.

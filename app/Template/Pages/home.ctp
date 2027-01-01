<?php $this->assign('title', 'acake2php — démo'); ?>
<section class="hero">
    <p class="eyebrow">Bienvenue sur acake2php</p>
    <h1>Un petit coin du web à partager</h1>
    <p>Découvrez les dernières nouvelles, laissez un mot dans le livre d’or et retrouvez le site e13.</p>
    <div class="actions">
        <a class="button" href="/posts">Lire le blog</a>
        <a class="button button-outline" href="/guestbook">Livre d’or</a>
    </div>
</section>

<section aria-labelledby="latest-posts">
    <div class="section-heading">
        <h2 id="latest-posts">Derniers articles</h2>
        <a href="/posts">Tous les articles</a>
    </div>
    <div class="card-grid">
        <?php foreach ($posts as $post): ?>
            <article class="card">
                <h3><a href="<?= $this->Url->build('/posts/' . rawurlencode($post->slug)) ?>"><?= h($post->title) ?></a></h3>
                <p class="excerpt"><?= h(mb_substr($post->body, 0, 180)) ?><?= mb_strlen($post->body) > 180 ? '…' : '' ?></p>
            </article>
        <?php endforeach; ?>
        <?php if ($posts->isEmpty()): ?>
            <p>Aucun post publié pour le moment.</p>
        <?php endif; ?>
    </div>
</section>

<section aria-labelledby="latest-entries">
    <div class="section-heading">
        <h2 id="latest-entries">Derniers mots du livre d’or</h2>
        <a href="/guestbook">Voir le livre d’or</a>
    </div>
    <div class="card-grid">
        <?php foreach ($entries as $entry): ?>
            <article class="card">
                <p class="entry-message"><?= h($entry->message) ?></p>
                <p class="entry-author"><?= h($entry->author) ?></p>
            </article>
        <?php endforeach; ?>
        <?php if ($entries->isEmpty()): ?>
            <p>Le livre d’or est encore vide. Soyez la première personne à laisser un mot !</p>
        <?php endif; ?>
    </div>
</section>

<section class="card shop-note" aria-labelledby="shop-heading">
    <h2 id="shop-heading">Boutique en préparation</h2>
    <p>La boutique est en cours de construction : aucun achat n’est encore possible.</p>
    <a href="/shop">Découvrir le projet boutique</a>
</section>

<section class="documentation" aria-labelledby="documentation-heading">
    <h2 id="documentation-heading">Documentation acake2php</h2>
    <p>Site CakePHP 3.10 intégrant le PHP-CMS e13, son sitemap et sa base DVD. La boutique reste un projet en cours.</p>
    <h3>Plan du site</h3>
    <ul>
        <li><a href="/">Accueil acake2php</a></li>
        <li><a href="/posts">Articles</a> et <a href="/guestbook">livre d’or</a></li>
        <li><a href="/shop">Boutique en préparation</a></li>
        <li><a href="/e13/index.php">Site e13</a> — entrée historique du CMS</li>
        <li><a href="/pages/display/home">Page CakePHP home</a></li>
        <li><a href="/admin/index.php">Administration</a></li>
        <li><a href="/health.php">Santé base de données</a> et <a href="/info.php">informations serveur</a></li>
    </ul>
    <h3>Routes réelles</h3>
    <ul>
        <li><code>GET /</code> — accueil Pages::display(home).</li>
        <li><code>GET /pages/display/*</code> et <code>GET /pages/*</code> — templates Pages.</li>
        <li><code>GET /posts</code>, <code>GET /posts/:slug</code> et <code>GET/POST /guestbook</code> — blog et livre d’or.</li>
        <li><code>GET /shop</code> — présentation de la boutique en construction.</li>
        <li><code>GET /health.php</code>, <code>GET /info.php</code> — contrôles techniques.</li>
        <li><code>GET/POST /admin/index.php</code>, <code>GET /admin/captcha</code>, <code>POST /admin/logout</code> — connexion et déconnexion.</li>
        <li><code>GET /admin/posts</code>, <code>GET/POST /admin/posts/add</code>, <code>GET/POST /admin/posts/:id/edit</code>, <code>POST /admin/posts/:id/delete</code> — gestion des articles.</li>
        <li><code>GET /admin/guestbook</code>, <code>POST /admin/guestbook/:id/hide</code> et <code>POST /admin/guestbook/:id/delete</code> — modération du livre d’or.</li>
        <li>Routes CakePHP fallback <code>/:controller/:action/*</code> avec protection CSRF sur le scope <code>/</code>.</li>
    </ul>
    <h3>Changelog récent</h3>
    <ul>
        <li>#242 — accueil de démonstration, blog, livre d’or et présentation de la boutique.</li>
        <li>#235 — manifests multi-plateformes créés avec imagetools.</li>
        <li>#233 — dépôt aligné sur la branche par défaut main.</li>
        <li>#232 — connecteur cloudflared optionnel vers httpd:80.</li>
        <li>#230 — README, scopes balena et compose littéral.</li>
        <li>#228 — CookieConsent 3.3.1 auto-hébergé, refus et personnalisation.</li>
        <li>#216 — structure projet et déploiement balena finalisés sur main.</li>
    </ul>
</section>

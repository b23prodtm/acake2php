<section>
    <h1>Articles</h1>
    <?php $empty = true; ?>
    <?php foreach ($posts as $post): ?>
        <?php $empty = false; ?>
        <article class="card">
            <h2><?= h($post->title) ?></h2>
            <?= $this->Html->link('Lire l’article', '/posts/' . rawurlencode($post->slug)) ?>
        </article>
    <?php endforeach; ?>
    <?php if ($empty): ?>
        <p>Aucun post publié.</p>
    <?php endif; ?>
</section>

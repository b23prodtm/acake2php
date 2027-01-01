<article class="card">
    <h1><?= h($post->title) ?></h1>
    <div><?= nl2br(h($post->body)) ?></div>
    <?= $this->Html->link('Tous les articles', '/posts') ?>
</article>

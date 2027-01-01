<section>
    <h1>Administration des articles</h1>
    <?= $this->Html->link('Ajouter un article', '/admin/posts/add') ?>
    <?php foreach ($posts as $post): ?>
        <article class="card">
            <h2><?= h($post->title) ?></h2>
            <p>Statut : <?= h($post->status) ?></p>
            <?= $this->Html->link('Modifier', '/admin/posts/' . (int)$post->id . '/edit') ?>
            <?= $this->Form->postLink('Supprimer', '/admin/posts/' . (int)$post->id . '/delete', [
                'confirm' => 'Supprimer cet article ?',
            ]) ?>
        </article>
    <?php endforeach; ?>
</section>

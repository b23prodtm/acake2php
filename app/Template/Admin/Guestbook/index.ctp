<?php $this->assign('title', 'Modération du livre d’or'); ?>
<section>
    <h1>Modération du livre d’or</h1>
    <p><a href="/guestbook">Voir le livre d’or</a></p>
    <?php foreach ($entries as $item): ?>
        <article class="card">
            <h2><?= h($item->author) ?></h2>
            <p><?= nl2br(h($item->message)) ?></p>
            <p>Statut : <?= h($item->status) ?></p>
            <?php if ($item->status === 'visible'): ?>
                <?= $this->Form->create(null, ['url' => '/admin/guestbook/' . rawurlencode((string)$item->id) . '/hide']) ?>
                <?= $this->Form->button('Masquer') ?>
                <?= $this->Form->end() ?>
            <?php endif; ?>
            <?= $this->Form->create(null, ['url' => '/admin/guestbook/' . rawurlencode((string)$item->id) . '/delete']) ?>
            <?= $this->Form->button('Supprimer') ?>
            <?= $this->Form->end() ?>
        </article>
    <?php endforeach; ?>
</section>

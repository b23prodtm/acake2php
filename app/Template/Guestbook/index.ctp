<?php $this->assign('title', 'Livre d’or'); ?>
<section class="card">
    <h1>Livre d’or</h1>
    <?php if ($error): ?>
        <p role="alert"><?= h($error) ?></p>
    <?php endif; ?>
    <?= $this->Form->create($entry, ['url' => '/guestbook']) ?>
    <?= $this->Form->control('author', ['label' => 'Nom', 'required' => true, 'minlength' => 2, 'maxlength' => 80]) ?>
    <?= $this->Form->control('message', ['type' => 'textarea', 'label' => 'Message', 'required' => true, 'minlength' => 2, 'maxlength' => 500]) ?>
    <div style="position:absolute;left:-10000px" aria-hidden="true">
        <?= $this->Form->control('website', ['label' => 'Site web', 'tabindex' => '-1', 'autocomplete' => 'off']) ?>
    </div>
    <?= $this->Form->button('Envoyer') ?>
    <?= $this->Form->end() ?>
</section>
<section>
    <h2>Messages</h2>
    <?php foreach ($entries as $item): ?>
        <article class="card">
            <h3><?= h($item->author) ?></h3>
            <p><?= nl2br(h($item->message)) ?></p>
        </article>
    <?php endforeach; ?>
</section>

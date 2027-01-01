<section>
    <h1>Modifier un article</h1>
    <?= $this->Form->create($post, ['url' => '/admin/posts/' . (int)$post->id . '/edit']) ?>
    <?= $this->Form->control('title', ['label' => 'Titre', 'maxlength' => 200]) ?>
    <?= $this->Form->control('body', ['label' => 'Contenu', 'type' => 'textarea']) ?>
    <?= $this->Form->control('status', [
        'label' => 'Statut',
        'options' => ['draft' => 'Brouillon', 'published' => 'Publié'],
    ]) ?>
    <?= $this->Form->button('Enregistrer') ?>
    <?= $this->Form->end() ?>
    <?= $this->Html->link('Retour aux articles', '/admin/posts') ?>
</section>

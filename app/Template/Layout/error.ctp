<!DOCTYPE html>
<html lang="fr">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->fetch('title') ?: 'Erreur' ?></title>
    <?= $this->Html->css('base.css') ?>
</head>
<body>
    <header>
        <nav>
            <a href="/">Accueil</a>
            <a href="/e13/index.php">Site e13</a>
        </nav>
    </header>
    <main>
        <?= $this->fetch('content') ?>
    </main>
</body>
</html>

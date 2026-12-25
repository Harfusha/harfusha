<?php
declare(strict_types=1);

use App\Support\Html;

/** @var App\Support\Language $lang */
/** @var array{0:string,1:int,2:int,3:string,4:string} $snapshot Local path stem, width, height, alt, caption. */
[$stem, $width, $height, $alt, $caption] = $snapshot;
?>
<figure>
    <a class="snapshot-link" href="<?= Html::escape($stem . '.png') ?>">
        <picture>
            <source type="image/webp" srcset="<?= Html::escape($stem . '.webp') ?>">
            <img src="<?= Html::escape($stem . '.png') ?>" width="<?= $width ?>" height="<?= $height ?>" loading="lazy" alt="<?= Html::escape($alt) ?>">
        </picture>
        <span class="snapshot-action"><?= $lang->value('Zvětšit snímek', 'Open full-size image') ?> <small>(<?= $width ?> × <?= $height ?>)</small></span>
    </a>
    <figcaption><?= Html::escape($caption) ?></figcaption>
</figure>

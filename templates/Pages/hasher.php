<?php

/**
 * @var \App\View\AppView $this
 */
?>

<div class="row">
    <div class="col-12 col-md-6">
        <h4><?= __('Encrypt') ?></h4>
        <?= $this->Form->create(null, ['method' => 'POST']); ?>
        <?= $this->Form->control('encrypt', ['label' => __('String to encrypt')]); ?>
        <?= $this->Form->submit(__('Encrypt')); ?>
        <?= $this->Form->end(); ?>
    </div>
    <div class="col-12 col-md-6">
        <h4><?= __('Decrypt') ?></h4>
        <?= $this->Form->create(null, ['method' => 'POST']); ?>
        <?= $this->Form->control('decrypt', ['label' => __('String to decrypt')]); ?>
        <?= $this->Form->submit(__('Decrypt')); ?>
        <?= $this->Form->end(); ?>
    </div>
</div>
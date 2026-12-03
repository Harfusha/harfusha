<?php
declare(strict_types=1);

use App\Support\Language;

/** @var \Cake\View\View $this */
/** @var bool $serverError */
/** @var int $code */
$path = $this->getRequest()->getUri()->getPath();
$lang = new Language(preg_match('~^/en(?:/|$)~', $path) === 1 ? 'en' : 'cs');
$notFound = $code === 404;
$title = $serverError
    ? $lang->value('Služba je dočasně nedostupná', 'Service temporarily unavailable')
    : ($notFound
        ? $lang->value('Tahle stránka se nenašla', 'Page not found')
        : $lang->value('Požadavek nelze zpracovat', 'Request could not be processed'));
$this->setLayout('error');
$this->assign('language', $lang->code);
$this->assign('title', $title . ' | Adam Halfar');
?>
<section class="shell page-hero recovery-page" aria-labelledby="error-title">
    <h1 id="error-title"><?= $title ?></h1>
    <p><?= $serverError
        ? $lang->value('Požadavek se nepodařilo dokončit. Zkuste stránku načíst později.', 'The request could not be completed. Try loading the page again later.')
        : ($notFound
            ? $lang->value('Požadovaná adresa neexistuje nebo byla přesunuta. Pokračujte do katalogu veřejných projektů nebo na úvod.', 'The requested address does not exist or has been moved. Continue to the public project catalog or home.')
            : $lang->value('Zkontrolujte zadané údaje a zkuste to znovu.', 'Check the submitted details and try again.')) ?></p>
    <div class="hero-buttons">
        <a class="btn btn-primary" href="<?= $lang->path($serverError ? '/about' : '/projects') ?>"><?= $serverError ? $lang->value('O mně', 'About me') : $lang->value('Katalog projektů', 'Project catalog') ?></a>
        <a class="btn btn-ghost" href="<?= $lang->path($serverError ? '/journal' : '') ?>"><?= $serverError ? $lang->value('Deník', 'Journal') : $lang->value('Úvodní stránka', 'Home') ?></a>
    </div>
</section>

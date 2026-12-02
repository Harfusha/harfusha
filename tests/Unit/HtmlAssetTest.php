<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Support\Html;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class HtmlAssetTest extends TestCase
{
    public function testAssetUrlsTrackTheExactCurrentFileContents(): void
    {
        foreach (
            [
                'assets/css/app.css', 'assets/css/portfolio.css', 'assets/css/journal.css',
                'assets/css/project-evidence.css',
                'assets/css/labs.css', 'assets/js/app.js',
                'assets/js/lab-core.js', 'assets/js/theme-init.js', 'assets/js/homelab.js',
                'assets/js/labs.js', 'assets/js/admin.js',
            ] as $asset
        ) {
            $root = defined('WWW_ROOT') ? WWW_ROOT : dirname(__DIR__, 2) . '/webroot/';
            $hash = hash_file('sha256', $root . $asset);
            self::assertIsString($hash);
            $path = pathinfo($asset, PATHINFO_DIRNAME) . '/'
                . pathinfo($asset, PATHINFO_FILENAME) . '.' . substr($hash, 0, 12)
                . '.' . pathinfo($asset, PATHINFO_EXTENSION);
            self::assertSame($this->publicPrefix() . $path, Html::versionedAsset($asset));
        }
    }

    public function testAssetPrefixFollowsDocumentRootAndIsNotSharedAcrossRoots(): void
    {
        $original = $_SERVER['DOCUMENT_ROOT'] ?? null;
        $webroot = realpath(defined('WWW_ROOT') ? WWW_ROOT : dirname(__DIR__, 2) . '/webroot/');
        $repository = realpath(dirname(__DIR__, 2));
        try {
            $_SERVER['DOCUMENT_ROOT'] = $webroot;
            self::assertStringStartsWith('/assets/css/app.', Html::versionedAsset('assets/css/app.css'));
            $_SERVER['DOCUMENT_ROOT'] = $repository;
            self::assertStringStartsWith('/webroot/assets/css/app.', Html::versionedAsset('assets/css/app.css'));
        } finally {
            if ($original === null) {
                unset($_SERVER['DOCUMENT_ROOT']);
            } else {
                $_SERVER['DOCUMENT_ROOT'] = $original;
            }
        }
    }

    public function testAssetPathsCannotEscapeThePublicAllowlist(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Html::versionedAsset('../../.env');
    }

    private function publicPrefix(): string
    {
        $documentRootValue = $_SERVER['DOCUMENT_ROOT'] ?? '';
        $documentRoot = is_string($documentRootValue) ? realpath($documentRootValue) : false;
        $webroot = realpath(defined('WWW_ROOT') ? WWW_ROOT : dirname(__DIR__, 2) . '/webroot/');

        return $documentRoot === false || $documentRoot === $webroot ? '/' : '/webroot/';
    }
}

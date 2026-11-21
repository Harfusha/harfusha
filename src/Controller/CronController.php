<?php

declare(strict_types=1);

namespace App\Controller;

use Cake\Cache\Cache;

/**
 * Cron Controller
 *
 */
class CronController extends AppController {

    public function garbageCollector(): void {
        $status = [];

        foreach (Cache::configured() as $config) {
            $status[$config] = $this->clear($config);
        }

        debug($status);
        die;
    }


    private function clear(string $config): bool {
        $config = Cache::getConfig($config);

        $now = time();
        $threshold = $now - (strtotime($config['duration'] ?? '') - time());

        $this->_clearDirectory(($config['path'] ?? CACHE), $now, $threshold, $config);

        $directory = new \RecursiveDirectoryIterator(
            ($config['path'] ?? CACHE),
            \FilesystemIterator::SKIP_DOTS
        );

        $contents = new \RecursiveIteratorIterator(
            $directory,
            \RecursiveIteratorIterator::SELF_FIRST
        );

        $cleared = [];
        /** @var \SplFileInfo $fileInfo */
        foreach ($contents as $fileInfo) {
            if ($fileInfo->isFile()) {
                unset($fileInfo);
                continue;
            }

            $realPath = $fileInfo->getRealPath();
            if (!$realPath) {
                unset($fileInfo);
                continue;
            }

            $path = $realPath . DIRECTORY_SEPARATOR;
            if (!in_array($path, $cleared, true)) {
                $this->_clearDirectory($path, $now, $threshold, $config);
                $cleared[] = $path;
            }

            // possible inner iterators need to be unset too in order for locks on parents to be released
            unset($fileInfo);
        }

        // unsetting iterators helps releasing possible locks in certain environments,
        // which could otherwise make `rmdir()` fail
        unset($directory, $contents);

        return true;
    }

    private function _clearDirectory(string $path, int $now, int $threshold, array $config): void {
        if (!is_dir($path)) {
            return;
        }
        $prefixLength = strlen($config['prefix'] ?? '');

        $dir = dir($path);
        while (($entry = $dir->read()) !== false) {
            if (substr($entry, 0, $prefixLength) !== ($config['prefix'] ?? '')) {
                continue;
            }

            try {
                $file = new \SplFileObject($path . $entry, 'r');
            } catch (\Exception) {
                continue;
            }

            if ($threshold) {
                $mtime = $file->getMTime();
                if ($mtime > $threshold) {
                    continue;
                }

                $expires = (int)$file->current();
                if ($expires > $now) {
                    continue;
                }
            }
            if ($file->isFile()) {
                $filePath = $file->getRealPath();
                $file = null;

                //@codingStandardsIgnoreStart
                @unlink($filePath);
                //@codingStandardsIgnoreEnd
            }
        }

        $dir->close();
    }
}

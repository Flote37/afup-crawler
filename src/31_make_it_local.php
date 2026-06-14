<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';


use AFUP\PhpCrawler\Utils\GlobalsConfig;
use DiDom\Document;

const WORKING_DIR = GlobalsConfig::OUTPUT_DIR . '/spatie_fetch_all';
const NEWS_DIR = WORKING_DIR . '/news';

const TARGET_TAG = 'script';
const TARGET_ATTR = 'src';
const TARGET_VALUE = '/js/tarteaucitron.js';

/**
 * Retire les balises <script src="/js/tarteaucitron.js"> d'un fichier HTML.
 * Retourne true si le fichier a été modifié, false sinon.
 */
function removeTarteAuCitron(string $filePath): bool
{
    $document = new Document($filePath, isFile: true);

    $nodes = $document->find('script[src="/js/tarteaucitron.js"]');
    if (empty($nodes)) {
        return false;
    }

    foreach ($nodes as $node) {
        $node->remove();
    }

    file_put_contents($filePath, $document->html());

    return true;
}

function correctCSSRelativePath(string $filePath): bool
{
    $document = new Document($filePath, isFile: true);

    $nodes = $document->find('link[rel="stylesheet"][href^="/"]');
    if (empty($nodes)) {
        return false;
    }

    foreach ($nodes as $node) {
        $oldHref = $node->getAttribute('href');
        $node->setAttribute('href', '..' . $oldHref);
    }

    file_put_contents($filePath, $document->html());

    return true;
}

function correctLinkRelativePath(string $filePath): bool
{
    $document = new Document($filePath, isFile: true);

    $nodes = $document->find('a[href^="/"]');
    if (empty($nodes)) {
        return false;
    }

    foreach ($nodes as $node) {
        $oldHref = $node->getAttribute('href');
        $node->setAttribute('href', '..' . $oldHref);
    }

    file_put_contents($filePath, $document->html());

    return true;
}

function correctPagination(string $filePath): bool
{
    $document = new Document($filePath, isFile: true);

    $nodes = $document->find('a.ais-pagination--link');
    if (empty($nodes)) {
        return false;
    }

    foreach ($nodes as $node) {
        $oldHref = $node->getAttribute('href');
        if(!str_ends_with($oldHref, '.html')) {
            $oldHref .= '.html';
        }
        $node->setAttribute('href', str_replace('?', '_', $oldHref));
    }

    file_put_contents($filePath, $document->html());

    return true;
}

function correctLinkToArticle(string $filePath): bool
{
    $document = new Document($filePath, isFile: true);

    $nodes = $document->find('a.article article-teaser');
    if (empty($nodes)) {
        return false;
    }

    foreach ($nodes as $node) {
        $oldHref = $node->getAttribute('href');
        if(!str_ends_with($oldHref, '.html')) {
            $oldHref .= '.html';
        }
        $node->setAttribute('href', $oldHref);
    }

    file_put_contents($filePath, $document->html());

    return true;
}


/**
 * Retourne un itérateur sur les fichiers .html du dossier cible.
 *
 * @return iterable<SplFileInfo>
 */
function getHtmlFiles(string $directory): iterable
{
    if (!is_dir($directory)) {
        throw new RuntimeException("Le dossier '$directory' n'existe pas.");
    }

    $iterator = new RegexIterator(
        new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $directory,
                FilesystemIterator::SKIP_DOTS
            )
        ),
        '/\.html$/i'
    );

    yield from $iterator;
}

// --- Main ---

try {
    $bytesModified = 0;
    $errors   = 0;
    $modified = 0;
    $skipped = 0;

    echo "Nettoyage des fichiers HTML dans : " . NEWS_DIR . PHP_EOL;
    echo str_repeat('-', 50) . PHP_EOL;

    // TIMER
    $start = hrtime(true);

    foreach (getHtmlFiles(NEWS_DIR) as $file) {
        $path = $file->getRealPath();

        $originalSize = filesize($path);

        try {
            $hasBeenModified = removeTarteAuCitron($path);
            $hasBeenModified |= correctCSSRelativePath($path);
            $hasBeenModified |= correctLinkRelativePath($path);
            $hasBeenModified |= correctPagination($path);
            $hasBeenModified |= correctLinkToArticle($path);
        } catch (Throwable $e) {
            echo "❌ Erreur   : $path — {$e->getMessage()}" . PHP_EOL;
            $errors++;
        }

        $modifiedSize = $originalSize - filesize($path);
        if($modifiedSize > 0) {
            $bytesModified += abs($modifiedSize);
        } else {
            $skipped++;
        }

        if($hasBeenModified) {
            $modified++;
        }
    }

    // FIN TIMER
    $elapsed = hrtime(true) - $start;
    echo sprintf("Temps d'exécution : %.4f ms\n", $elapsed / 1_000_000);

    echo str_repeat('-', 50) . PHP_EOL;
    echo "Terminé — Bytes Modifiés : $bytesModified | Modifiés : $modified | Ignorés : $skipped | Erreurs : $errors" . PHP_EOL;

} catch (RuntimeException $e) {
    echo "Erreur fatale : {$e->getMessage()}" . PHP_EOL;
    exit(1);
}
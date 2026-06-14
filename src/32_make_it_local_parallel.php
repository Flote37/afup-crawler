<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';


use AFUP\PhpCrawler\Utils\GlobalsConfig;
use AFUP\PhpCrawler\Utils\HTMLCleaner;


use parallel\Runtime;
use parallel\Future;

const WORKING_DIR = GlobalsConfig::OUTPUT_DIR . '/spatie_fetch_all';
const NEWS_DIR = WORKING_DIR . '/news';

const MAX_THREADS = 12; // adapte via getOptimalConcurrency()

/**
 * Retourne un itérateur sur les fichiers .html du dossier cible.
 *
 * @return iterable<SplFileInfo>
 */
function getHtmlFilePaths(string $directory): array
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

    return array_map(
        fn(SplFileInfo $f) => $f->getRealPath(),
        iterator_to_array($iterator)
    );
}

/**
 * Tâche exécutée dans chaque thread.
 * ⚠️ Doit être autonome : pas d'objets en use(), uniquement des scalaires/tableaux.
 */
$task = function (array $filePaths): array {
    // L'autoload doit être rechargé dans chaque thread
    require_once dirname(__DIR__) . '/vendor/autoload.php';

    $results = [];

    foreach ($filePaths as $path) {
        $hasBeenModified = false;
        $originalSize = filesize($path);

        try {
            $hasBeenModified =  \AFUP\PhpCrawler\Utils\HTMLCleaner::removeTarteAuCitron($path);
            $hasBeenModified |= \AFUP\PhpCrawler\Utils\HTMLCleaner::correctCSSRelativePath($path);
            $hasBeenModified |= \AFUP\PhpCrawler\Utils\HTMLCleaner::correctLinkRelativePath($path);
            $hasBeenModified |= \AFUP\PhpCrawler\Utils\HTMLCleaner::correctPagination($path);
            $hasBeenModified |= \AFUP\PhpCrawler\Utils\HTMLCleaner::correctLinkToArticle($path);
        } catch (\Throwable $e) {
            $results[] = ['status' => 'error', 'path' => $path, 'message' => $e->getMessage()];
        }

        $modifiedSize = $originalSize - filesize($path);
        $bytesModified = abs($modifiedSize);

        $status = $hasBeenModified ? 'modified' : 'skipped';
        $results[] = ['status' =>  $status , 'path' => $path, 'bytesModified' =>  $bytesModified];
    }

    return $results;
};


// --- Main ---

try {
    echo "Nettoyage des fichiers HTML dans : " . NEWS_DIR . PHP_EOL;
    echo str_repeat('-', 50) . PHP_EOL;

    $allFiles = getHtmlFilePaths(NEWS_DIR);
    $total    = count($allFiles);

    echo "Fichiers trouvés : $total" . PHP_EOL;

    // Découpe les fichiers en chunks par thread
    $chunks     = array_chunk($allFiles, (int) ceil($total / MAX_THREADS));
    $threadCount = count($chunks);

    echo "Threads lancés  : $threadCount" . PHP_EOL;
    echo str_repeat('-', 50) . PHP_EOL;

    // TIMER
    $start = hrtime(true);

    // Lance un Runtime par chunk et récupère les Futures
    /** @var Future[] $futures */
    $futures = [];
    foreach ($chunks as $i => $chunk) {
        $runtime     = new Runtime(dirname(__DIR__) . '/vendor/autoload.php');
        $futures[$i] = $runtime->run($task, [$chunk]);
        echo "Thread $i démarré (" . count($chunk) . " fichiers)" . PHP_EOL;
    }

    // Collecte les résultats une fois tous les threads terminés
    $modified = 0;
    $skipped  = 0;
    $errors   = 0;
    $totalBytesModified = 0; 

    foreach ($futures as $i => $future) {
        // value() est bloquant : attend la fin du thread
        $results = $future->value();

        foreach ($results as $result) {
            match ($result['status']) {
                'modified' => (function () use ($result, &$modified, &$totalBytesModified) {
                    echo "✅ Modifié  : {$result['path']}" . PHP_EOL;
                    $modified++;
                    $totalBytesModified += $result['bytesModified'];
                })(),
                'skipped'  => (function () use ($result, &$skipped) {
                    echo "⏭️  Ignoré   : {$result['path']}" . PHP_EOL;
                    $skipped++;
                })(),
                'error'    => (function () use ($result, &$errors) {
                    echo "❌ Erreur   : {$result['path']} — {$result['message']}" . PHP_EOL;
                    $errors++;
                })()
            };
        }
    }

    // FIN TIMER
    $elapsed = hrtime(true) - $start;
    echo sprintf("Temps d'exécution : %.4f ms\n", $elapsed / 1_000_000);


    echo str_repeat('-', 50) . PHP_EOL;
    echo "Terminé — Bytes Modifiés : $totalBytesModified | Modifiés : $modified | Ignorés : $skipped | Erreurs : $errors" . PHP_EOL;

} catch (RuntimeException $e) {
    echo "Erreur fatale : {$e->getMessage()}" . PHP_EOL;
    exit(1);
}
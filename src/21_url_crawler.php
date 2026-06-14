<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Spatie\Crawler\CrawledUrl;
use Spatie\Crawler\Crawler;

use AFUP\PhpCrawler\Utils\GlobalsConfig;

const OUTPUT_DIR = GlobalsConfig::OUTPUT_DIR . '/spatie_raw';
const OUTPUT_FILENAME = 'crawl_result.txt';


$urls = Crawler::create(GlobalsConfig::SITE_URL)
    ->withoutVerifying()
    ->internalOnly()
    ->depth(2)
    ->limit(200)
    ->foundUrls();

const OUTPUT_PATH = OUTPUT_DIR . '/' . OUTPUT_FILENAME;

if (!$fp = fopen(OUTPUT_PATH, 'a')) {
    echo "Impossible d'ouvrir le fichier " . OUTPUT_PATH . PHP_EOL;
    exit;
}

// Écrivons quelque chose dans notre fichier.
$urlsArray = array_map(fn(CrawledUrl $item) => $item->url, $urls);


if (fwrite($fp, implode(PHP_EOL, $urlsArray)) === FALSE) {
    echo "Impossible d'écrire dans le fichier " . OUTPUT_PATH . PHP_EOL;
    exit;
}

fclose($fp);
//var_dump($urls);
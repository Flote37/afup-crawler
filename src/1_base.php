<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use GuzzleHttp\Client;
use AFUP\PhpCrawler\Utils\ResponseUtils;
use AFUP\PhpCrawler\Utils\GlobalsConfig;

const OUTPUT_DIR = GlobalsConfig::OUTPUT_DIR . '/guzzle_raw';
const NUMBER_OF_NEWS_PAGE_TO_GET = 100;

$client = new Client(['base_uri' => GlobalsConfig::SITE_URL]);

$start = hrtime(true);
for($pageNumber = 1; $pageNumber <= NUMBER_OF_NEWS_PAGE_TO_GET; $pageNumber++) {
    echo "Getting News Page : $pageNumber" . PHP_EOL;
    $response = $client->request('GET', '/news', [ 'query' => ['page' => $pageNumber]]);
    ResponseUtils::saveNewsContentToFile($pageNumber, $response->getBody()->getContents());
}

$elapsed = hrtime(true) - $start;
echo sprintf("Temps d'exécution : %.4f ms\n", $elapsed / 1_000_000);

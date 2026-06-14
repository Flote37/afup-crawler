<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use AFUP\PhpCrawler\Utils\GlobalsConfig;
use AFUP\PhpCrawler\Utils\ResponseUtils;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Pool;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;

const OUTPUT_DIR = GlobalsConfig::OUTPUT_DIR . '/guzzle_parallel';
const NUMBER_OF_NEWS_PAGE_TO_GET = 100;

$client = new Client(['base_uri' => GlobalsConfig::SITE_URL]);

// Fonction qui va générer les requêtes
$requests = function ($numberOfPageToGet) {
    for($pageNumber = 1; $pageNumber <= $numberOfPageToGet; $pageNumber++) {
       echo "Getting News Page : $pageNumber" . PHP_EOL;

       // Ici Request attend directement une URI
       $uri = "/news/?page=$pageNumber";
       yield new Request('GET', $uri);
    }
};


$pool = new Pool($client, $requests(NUMBER_OF_NEWS_PAGE_TO_GET), [
    'concurrency' => GlobalsConfig::NUMBER_OF_CORE,
    'fulfilled' => function (Response $response, $index) {
        // Attention ! $index est le numéro de la requête générée et non forcément le numéro de page 
        ResponseUtils::saveNewsContentToFile($index + 1, $response->getBody()->getContents());
    },
    'rejected' => function (RequestException $reason, $index) {
        // this is delivered each failed request
        echo "Echec pour la requête $index Raison : {$reason->getMessage()}" . PHP_EOL;
    },
]);

$start = hrtime(true);
// Initiate the transfers and create a promise
$promise = $pool->promise();

// Force the pool of requests to complete.
$promise->wait();
$elapsed = hrtime(true) - $start;
echo sprintf("Temps d'exécution : %.4f ms\n", $elapsed / 1_000_000);


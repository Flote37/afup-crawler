<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Pool;
use GuzzleHttp\Psr7\Response;
use AFUP\PhpCrawler\Utils\GlobalsConfig;
use AFUP\PhpCrawler\Utils\ResponseUtils;

const OUTPUT_DIR = GlobalsConfig::OUTPUT_DIR . '/guzzle_parallel_with_promise';
const NUMBER_OF_NEWS_PAGE = 100;


$client = new Client(['base_uri' => GlobalsConfig::SITE_URL]);

// Fonction qui va générer les requêtes
$requests = function ($numberOfPageToGet) use ($client) {
    for($pageNumber = 1; $pageNumber <= $numberOfPageToGet; $pageNumber++) {
       echo "Getting News Page : $pageNumber" . PHP_EOL;

       // Ici Request attend directement une URI
       $uri = "/news/?page=$pageNumber";
       yield fn() => $client->getAsync($uri)->then(
            // Cas OK
            function (Response $response) use ($uri, $pageNumber): void {
                echo "Succès pour : $uri" . PHP_EOL;
                ResponseUtils::saveNewsContentToFile($pageNumber, $response->getBody()->getContents());
            },
            // Cas Erreur
            function (RequestException $reason) use ($uri): void {
                echo "Échec pour $uri : {$reason->getMessage()}" . PHP_EOL;
            }
        );
    }
};


$pool = new Pool($client, $requests(NUMBER_OF_NEWS_PAGE), [
    'concurrency' => GlobalsConfig::NUMBER_OF_CORE,
]);

$start = hrtime(true);
// Initiate the transfers and create a promise
$promise = $pool->promise();

// Force the pool of requests to complete.
$promise->wait();
$elapsed = hrtime(true) - $start;
echo sprintf("Temps d'exécution : %.4f ms\n", $elapsed / 1_000_000);

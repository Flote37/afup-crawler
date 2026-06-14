<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';


use Spatie\Crawler\Crawler;
use Spatie\Crawler\CrawlResponse;

use AFUP\PhpCrawler\Utils\GlobalsConfig;
use AFUP\PhpCrawler\Utils\ResponseUtils;
use Spatie\Crawler\Enums\ResourceType;

const OUTPUT_DIR = GlobalsConfig::OUTPUT_DIR . '/spatie_fetch_all';

$urls = Crawler::create(GlobalsConfig::NEWS_PAGE_URL)
    ->withoutVerifying()
    ->internalOnly()
    ->depth(100)
    ->limit(2000)
    ->alsoExtract(ResourceType::Stylesheet)
    ->shouldCrawl(function (string $url) {
        return str_starts_with($url, GlobalsConfig::NEWS_PAGE_URL);
    })
    ->alwaysCrawl([GlobalsConfig::SITE_URL . '*.css*'])
    ->neverCrawl(['*news_filters*'])
    ->onCrawled(function (string $url, CrawlResponse $response) {
        echo "{$response->resourceType()->value}: {$url}\n";
        $urlWithoutDomain = str_replace(GlobalsConfig::SITE_URL, '', $url);
        if(empty($urlWithoutDomain)) {
            return;
        }

        $urlToSave = ltrim(str_replace('?', '_', $urlWithoutDomain), '/');
        
        $extension =  $response->resourceType() === ResourceType::Link ? '.html' : '';
        ResponseUtils::savePageContentToFile(OUTPUT_DIR, $urlToSave, $extension, $response->body());
    })
    ->start();

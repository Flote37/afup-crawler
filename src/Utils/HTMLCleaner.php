<?php

namespace AFUP\PhpCrawler\Utils;

use DiDom\Document;

final class HTMLCleaner{

public static function removeTarteAuCitron(string $filePath): bool
{
    $document = new \DiDom\Document($filePath, isFile: true);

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

public static function correctCSSRelativePath(string $filePath): bool
{
    $document = new \DiDom\Document($filePath, isFile: true);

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

public static function correctLinkRelativePath(string $filePath): bool
{
    $document = new \DiDom\Document($filePath, isFile: true);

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

public static function correctPagination(string $filePath): bool
{
    $document = new \DiDom\Document($filePath, isFile: true);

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

public static function correctLinkToArticle(string $filePath): bool
{
    $document = new \DiDom\Document($filePath, isFile: true);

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

}
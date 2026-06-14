<?php

namespace AFUP\PhpCrawler\Utils;

final class ResponseUtils
{
    public static function saveNewsContentToFile(string $outputDir, int $pageNumber, string $content)
    {
        $outputFile = $outputDir . '/' . $pageNumber . '.html';
        file_put_contents($outputFile, $content);
    }

    public static function savePageContentToFile(string $outputDir, string $pageUrl, string $type, string $content)
    {
        $outputFile = $outputDir . '/' . $pageUrl . $type;

        echo "Saving : {$outputFile}" . PHP_EOL;

        // Création du dossier en amont s'il n'existe pas
        if (!is_dir(dirname($outputFile))) {
            mkdir(dirname($outputFile), 0755, true);
        }

        file_put_contents($outputFile, $content);
    }
}

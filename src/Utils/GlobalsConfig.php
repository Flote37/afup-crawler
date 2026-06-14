<?php

namespace AFUP\PhpCrawler\Utils;

final class GlobalsConfig {
    public const string SITE_URL = "https://afup.org";
    public const string NEWS_PAGE_URL = self::SITE_URL . '/news';
    public const string OUTPUT_DIR = '';
    
    public const int NUMBER_OF_CORE = 24;
    public const int MAX_NUMBER_OF_NEWS_PAGE = 146;
}
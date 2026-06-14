# This is a demo project intended for an eductional usage and not suitable for production
This repository serves as a support for an AFUP Conference about crawling and archiving sites with PHP.
It uses :
- GuzzleHttp : as a "simple" method
- Spatie Crawler : as a more advanced tool
- DiDom : to show how to modify the retrieved files and a more advanced version with parallel

## Install
```bash
composer install
```

## Configuration
Set the "OUTPUT_DIR" constant in the src/Utils/GlobalsConfig.php file to define where the downloaded files will be saved. Ex: C:/Users/AFUPCrawler/output
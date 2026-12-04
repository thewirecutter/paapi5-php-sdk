# Amazon Creators API PHP SDK

[![Version](https://img.shields.io/packagist/v/thewirecutter/paapi5-php-sdk)](https://packagist.org/packages/thewirecutter/paapi5-php-sdk)
[![Total Downloads](https://img.shields.io/packagist/dt/thewirecutter/paapi5-php-sdk.svg?style=flat)](https://packagist.org/packages/thewirecutter/paapi5-php-sdk)
[![CircleCI](https://circleci.com/gh/thewirecutter/paapi5-php-sdk.svg?style=svg)](https://circleci.com/gh/thewirecutter/paapi5-php-sdk)

This repository contains the open source PHP SDK that allows you to access the [Amazon Creators API](https://affiliate-program.amazon.com/creatorsapi) from your PHP app.

> **Note:** This package was previously the PAAPI5 PHP SDK. As of v2.0.0 it has been migrated to wrap Amazon's Creators API PHP SDK. Existing consumers should update their namespace references from `Amazon\ProductAdvertisingAPI\v1\` to `Amazon\CreatorsAPI\v1\` and switch from AWS Signature V4 credentials to OAuth 2.0 credentials (Client ID, Client Secret, Version).

## Copy of Amazon's Provided Code

This is a near-identical public copy of [Amazon's provided Creators API PHP SDK](https://affiliate-program.amazon.com/creatorsapi), as their version is not available through Packagist. The Composer package name remains `thewirecutter/paapi5-php-sdk` for backwards compatibility with existing consumers.

This copy mirrors Amazon's Creators API PHP SDK 1.3.0. Two 1.3.0 changes can affect existing callers:

* `searchItems()` and its variants now require a `SearchItemsRequestContent` argument, and `SearchItemsRequestContent` now reports a missing `partnerTag` as invalid.
* The `Authorization` header now always carries the `Version` suffix (`Bearer {token}, Version {version}`), including for 3.x credentials, which previously sent `Bearer {token}` alone. Anyone overriding `buildAuthenticatedHeaders()` should match.

We have not changed the API behavior in any way. A listing of our additions and changes are provided below, which primarily enforce a code-sniff standard and support running an continuous integration pipeline.

### Changes from Amazon

* Added `squizlabs/php_codesniffer` dev dependency and PSR-2 CI linting.
* Updated CircleCI configuration for automated builds.
* Upgraded `friendsofphp/php-cs-fixer` to `^3.5` with updated `.php_cs` config.
* Added integration tests that run the example scripts and verify they execute without any errors.
* Added typehints to method signatures where possible (without breaking backwards compatibility).
* Exposed the `DefaultApi`'s `buildAuthenticatedHeaders()` method as protected so it can be overridden for caching tokens (see below for example).
* Replaced Guzzle's deprecated `Utils::jsonEncode()` with native `json_encode(..., JSON_THROW_ON_ERROR)` to support Guzzle 8. A request body that cannot be encoded now throws `\JsonException` instead of Guzzle's `InvalidArgumentException`.

## Installation

The Creators API PHP SDK can be installed with [Composer](https://getcomposer.org/). The SDK is available via [Packagist](http://packagist.org/) under the [`thewirecutter/paapi5-php-sdk`](https://packagist.org/packages/thewirecutter/paapi5-php-sdk) package.

```sh
composer require thewirecutter/paapi5-php-sdk
```

## Requirements

- PHP 8.1 or greater
- Guzzle 7.3+ or 8.x
- Amazon Creators API credentials: Client ID, Client Secret, and Version

## Authentication

This SDK uses **OAuth 2.0** (not AWS Signature V4). You will need:

- **Credential ID** (Client ID) — from the Amazon Associates program
- **Credential Secret** (Client Secret)
- **Version** — the credential version string
- **Marketplace** — e.g. `www.amazon.com`
- **Partner Tag** — your Amazon Associates tracking ID

The SDK handles token caching automatically via `OAuth2TokenManager`. This caching only persists as long as the same instance of `DefaultApi` is used.

## Usage

Simple example for [GetItems](https://affiliate-program.amazon.com/creatorsapi/docs/en-us/api-reference/operations/get-items) to retrieve product details for specific ASINs:

```php
<?php

require_once(__DIR__ . '/vendor/autoload.php');

use Amazon\CreatorsAPI\v1\Configuration;
use Amazon\CreatorsAPI\v1\com\amazon\creators\api\DefaultApi;
use Amazon\CreatorsAPI\v1\com\amazon\creators\model\GetItemsRequestContent;
use Amazon\CreatorsAPI\v1\com\amazon\creators\model\GetItemsResource;
use Amazon\CreatorsAPI\v1\ApiException;

$config = new Configuration();
$config->setCredentialId('<YOUR CREDENTIAL ID>');
$config->setCredentialSecret('<YOUR CREDENTIAL SECRET>');
$config->setVersion('<YOUR CREDENTIAL VERSION>');

$api = new DefaultApi(null, $config);

$marketplace = 'www.amazon.com';

$resources = [
    GetItemsResource::IMAGES_PRIMARY_MEDIUM,
    GetItemsResource::ITEM_INFO_TITLE,
    GetItemsResource::OFFERS_V2_LISTINGS_PRICE,
];

$request = new GetItemsRequestContent();
$request->setPartnerTag('<YOUR PARTNER TAG>');
$request->setItemIds(['B0DLFMFBJW', 'B0BFC7WQ6R']);
$request->setResources($resources);

try {
    $response = $api->getItems($marketplace, $request);
    echo 'API called successfully' . PHP_EOL;
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (ApiException $e) {
    echo 'Error calling Creators API!' . PHP_EOL;
    echo $e . PHP_EOL;
} catch (Exception $e) {
    echo 'Unexpected error: ' . $e . PHP_EOL;
}
```

See the `examples/` directory for additional sample scripts covering all supported operations:

- `SampleGetItems.php`
- `SampleSearchItems.php`
- `SampleGetVariations.php`
- `SampleGetBrowseNodes.php`
- `SampleGetFeed.php`
- `SampleGetReport.php`
- `SampleListFeeds.php`
- `SampleListReports.php`

Complete API documentation is available at [https://affiliate-program.amazon.com/creatorsapi](https://affiliate-program.amazon.com/creatorsapi).

## Caching Tokens

The `DefaultApi` class caches OAuth2 tokens in memory for the duration of the instance. To implement a more persistent caching mechanism (e.g. file-based, Redis, etc.), you can extend `DefaultApi` and override the `buildAuthenticatedHeaders()` method to first check your cache before making a request to Amazon's token endpoint.

Example code snippet for improved caching:

```php
class CachedApi extends DefaultApi
{
    public function __construct(
        private readonly CachingTokenManager $cachingTokenManager, // Inject a caching token manager that extends OAuth2TokenManager.
        ?ClientInterface                     $client = null,
        ?Configuration                       $config = null,
        ?HeaderSelector                      $selector = null,
        int                                  $hostIndex = 0
    ) {
        parent::__construct($client, $config, $selector, $hostIndex);
    }

    protected function buildAuthenticatedHeaders(string $resourcePath): array
    {
        $token   = $this->cachingTokenManager->getToken(); // This will use the cached token if available, or fetch a new one if not.
        $version = $this->config->getVersion();

        return ['Authorization' => "Bearer {$token}, Version {$version}"];
    }

    public function clearToken(): void
    {
        $this->cachingTokenManager->clearToken();
    }
}

class CachingTokenManager extends OAuth2TokenManager
{
    // $cache is any PSR-16 CacheInterface implementation (files, Redis, Memcached, etc.)

    private const string CACHE_KEY = 'amazon_unique_token_cache_key'; // Use a unique cache key to avoid collisions with other cached data.
    private const int CACHE_TTL_SECONDS = 3300; // 55 minutes — 5 minutes less than Amazon's 60 minute token expiry

    public function __construct(
        private readonly \Psr\SimpleCache\CacheInterface $cache,
        OAuth2Config $config
    ) {
        parent::__construct($config);
    }

    public function getToken(): string
    {
        $cached = $this->cache->get(self::CACHE_KEY);

        if ($cached !== null) {
            return $cached;
        }

        $token = parent::getToken();
        $this->cache->set(self::CACHE_KEY, $token, self::CACHE_TTL_SECONDS);

        return $token;
    }

    public function clearToken(): void
    {
        $this->cache->delete(self::CACHE_KEY);
    }
}
```

## License

This SDK is distributed under the [Apache License, Version 2.0](http://www.apache.org/licenses/LICENSE-2.0), see LICENSE.txt and NOTICE.txt for more information.

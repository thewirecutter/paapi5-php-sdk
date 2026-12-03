<?php

/**
 * Copyright 2025 Amazon.com, Inc. or its affiliates. All Rights Reserved.
 *
 * Licensed under the Apache License, Version 2.0 (the "License").
 * You may not use this file except in compliance with the License.
 * A copy of the License is located at
 *
 *     http://www.apache.org/licenses/LICENSE-2.0
 *
 * or in the "license" file accompanying this file. This file is distributed
 * on an "AS IS" BASIS, WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either
 * express or implied. See the License for the specific language governing
 * permissions and limitations under the License.
 */

namespace Amazon\CreatorsAPI\v1\Test\Api;

use Amazon\CreatorsAPI\v1\Configuration;
use Amazon\CreatorsAPI\v1\HeaderSelector;
use Amazon\CreatorsAPI\v1\com\amazon\creators\api\DefaultApi;
use Amazon\CreatorsAPI\v1\com\amazon\creators\model\GetBrowseNodesRequestContent;
use Amazon\CreatorsAPI\v1\com\amazon\creators\model\GetFeedRequestContent;
use Amazon\CreatorsAPI\v1\com\amazon\creators\model\GetItemsRequestContent;
use Amazon\CreatorsAPI\v1\com\amazon\creators\model\GetReportRequestContent;
use Amazon\CreatorsAPI\v1\com\amazon\creators\model\FeedType;
use Amazon\CreatorsAPI\v1\com\amazon\creators\model\GetVariationsRequestContent;
use Amazon\CreatorsAPI\v1\com\amazon\creators\model\ReportType;
use Amazon\CreatorsAPI\v1\com\amazon\creators\model\SearchItemsRequestContent;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\TestCase;

class DefaultApiRequestBodyTest extends TestCase
{
    const ANY_MARKETPLACE = 'www.amazon.com';
    const ANY_PARTNER_TAG = 'example-20';
    const JSON_CONTENT_TYPE = 'application/json';

    /**
     * Build a DefaultApi whose OAuth header lookup returns a fixed header, so no token request is made.
     */
    private function buildApiWithFixedAuthHeaders(): DefaultApi
    {
        return new class (new Client(), new Configuration(), new HeaderSelector(), 0) extends DefaultApi {
            protected function buildAuthenticatedHeaders(string $resourcePath): array
            {
                return ['Authorization' => 'Bearer test-token'];
            }
        };
    }

    /**
     * Provide the operation name, a closure building the request, and the expected JSON body for each builder.
     *
     * @return array<string, array{0: string, 1: callable(DefaultApi): Request, 2: string}>
     */
    public static function requestBodyProvider(): array
    {
        return [
            'getBrowseNodes' => [
                'getBrowseNodes',
                static function (DefaultApi $api): Request {
                    return $api->getBrowseNodesRequest(
                        self::ANY_MARKETPLACE,
                        new GetBrowseNodesRequestContent([
                            'partnerTag' => self::ANY_PARTNER_TAG,
                            'browseNodeIds' => ['283155', '1000'],
                        ]),
                        self::JSON_CONTENT_TYPE
                    );
                },
                '{"partnerTag":"example-20","browseNodeIds":["283155","1000"]}',
            ],
            'getFeed' => [
                'getFeed',
                static function (DefaultApi $api): Request {
                    return $api->getFeedRequest(
                        self::ANY_MARKETPLACE,
                        new GetFeedRequestContent(['feedName' => 'example-feed.tsv']),
                        self::JSON_CONTENT_TYPE
                    );
                },
                '{"feedName":"example-feed.tsv"}',
            ],
            'getFeed with feedType' => [
                'getFeed',
                static function (DefaultApi $api): Request {
                    return $api->getFeedRequest(
                        self::ANY_MARKETPLACE,
                        new GetFeedRequestContent([
                            'feedName' => 'example-feed.tsv',
                            'feedType' => FeedType::DEALS_FEEDS,
                        ]),
                        self::JSON_CONTENT_TYPE
                    );
                },
                '{"feedName":"example-feed.tsv","feedType":"DEALS_FEEDS"}',
            ],
            'getItems' => [
                'getItems',
                static function (DefaultApi $api): Request {
                    return $api->getItemsRequest(
                        self::ANY_MARKETPLACE,
                        new GetItemsRequestContent([
                            'partnerTag' => self::ANY_PARTNER_TAG,
                            'itemIds' => ['B000000001', 'B000000002'],
                        ]),
                        self::JSON_CONTENT_TYPE
                    );
                },
                '{"partnerTag":"example-20","itemIds":["B000000001","B000000002"]}',
            ],
            'getReport' => [
                'getReport',
                static function (DefaultApi $api): Request {
                    return $api->getReportRequest(
                        self::ANY_MARKETPLACE,
                        new GetReportRequestContent(['filename' => 'example-report.csv']),
                        self::JSON_CONTENT_TYPE
                    );
                },
                '{"filename":"example-report.csv"}',
            ],
            'getReport with reportType' => [
                'getReport',
                static function (DefaultApi $api): Request {
                    return $api->getReportRequest(
                        self::ANY_MARKETPLACE,
                        new GetReportRequestContent([
                            'filename' => 'example-report.csv',
                            'reportType' => ReportType::CONNECTIONS,
                        ]),
                        self::JSON_CONTENT_TYPE
                    );
                },
                '{"filename":"example-report.csv","reportType":"CREATOR_CONNECTIONS"}',
            ],
            'getVariations' => [
                'getVariations',
                static function (DefaultApi $api): Request {
                    return $api->getVariationsRequest(
                        self::ANY_MARKETPLACE,
                        new GetVariationsRequestContent([
                            'partnerTag' => self::ANY_PARTNER_TAG,
                            'asin' => 'B000000001',
                        ]),
                        self::JSON_CONTENT_TYPE
                    );
                },
                '{"partnerTag":"example-20","asin":"B000000001"}',
            ],
            'searchItems' => [
                'searchItems',
                static function (DefaultApi $api): Request {
                    return $api->searchItemsRequest(
                        self::ANY_MARKETPLACE,
                        new SearchItemsRequestContent([
                            'partnerTag' => self::ANY_PARTNER_TAG,
                            'keywords' => 'garden hose',
                        ]),
                        self::JSON_CONTENT_TYPE
                    );
                },
                '{"partnerTag":"example-20","keywords":"garden hose"}',
            ],
        ];
    }

    /**
     * Test that ::{operation}Request encodes the request body as JSON, when the content type is application/json.
     *
     * @dataProvider requestBodyProvider
     */
    public function testRequestBuilderEncodesRequestBodyAsJson(string $operation, callable $buildRequest, string $expectedJson): void
    {
        $request = $buildRequest($this->buildApiWithFixedAuthHeaders());

        $this->assertJsonStringEqualsJsonString(
            $expectedJson,
            (string) $request->getBody(),
            $operation . ' request body should be the JSON encoding of the request model.'
        );
    }

    /**
     * Test that ::getItemsRequest throws a JsonException, when the partner tag is not valid UTF-8.
     */
    public function testGetItemsRequestThrowsJsonExceptionWhenPartnerTagIsInvalidUtf8(): void
    {
        $apiInstance = $this->buildApiWithFixedAuthHeaders();
        $requestContent = new GetItemsRequestContent([
            'partnerTag' => "\xB1\x31",
            'itemIds' => ['B000000001'],
        ]);

        $this->expectException(\JsonException::class);
        $this->expectExceptionCode(JSON_ERROR_UTF8);

        $apiInstance->getItemsRequest(self::ANY_MARKETPLACE, $requestContent, self::JSON_CONTENT_TYPE);
    }
}

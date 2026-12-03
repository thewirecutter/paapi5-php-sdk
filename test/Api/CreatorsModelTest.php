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

use Amazon\CreatorsAPI\v1\ObjectSerializer;
use Amazon\CreatorsAPI\v1\com\amazon\creators\model\FeedType;
use Amazon\CreatorsAPI\v1\com\amazon\creators\model\ListFeedsResponseContent;
use Amazon\CreatorsAPI\v1\com\amazon\creators\model\ListReportsResponseContent;
use Amazon\CreatorsAPI\v1\com\amazon\creators\model\ReportType;
use Amazon\CreatorsAPI\v1\com\amazon\creators\model\SearchItemsRequestContent;
use PHPUnit\Framework\TestCase;

class CreatorsModelTest extends TestCase
{
    const PARTNER_TAG_NULL_MESSAGE = "'partnerTag' can't be null";

    /**
     * Test that ::deserialize maps feedType onto each Feed, when the payload is a ListFeedsResponseContent.
     */
    public function testDeserializeListFeedsResponseContentReadsFeedType(): void
    {
        $payload = json_decode(
            '{"feeds":['
            . '{"feedName":"products.tsv","size":1024,"md5":"abc123","lastUpdated":"2025-01-01T00:00:00Z","feedType":"PRODUCT_FEEDS"},'
            . '{"feedName":"deals.tsv","size":2048,"md5":"def456","lastUpdated":"2025-01-02T00:00:00Z","feedType":"DEALS_FEEDS"}'
            . ']}'
        );

        $response = ObjectSerializer::deserialize($payload, ListFeedsResponseContent::class, null);

        $this->assertInstanceOf(ListFeedsResponseContent::class, $response, 'Payload should deserialize to ListFeedsResponseContent.');
        $feeds = $response->getFeeds();
        $this->assertCount(2, $feeds, 'Both feeds in the payload should be deserialized.');
        $this->assertSame(FeedType::PRODUCT_FEEDS, $feeds[0]->getFeedType(), 'First feed should carry the PRODUCT_FEEDS feedType.');
        $this->assertSame(FeedType::DEALS_FEEDS, $feeds[1]->getFeedType(), 'Second feed should carry the DEALS_FEEDS feedType.');
        $this->assertSame('deals.tsv', $feeds[1]->getFeedName(), 'Other Feed fields should still deserialize alongside feedType.');
    }

    /**
     * Test that ::deserialize maps reportType onto each ReportMetadata, when the payload is a ListReportsResponseContent.
     */
    public function testDeserializeListReportsResponseContentReadsReportType(): void
    {
        $payload = json_decode(
            '{"reports":['
            . '{"filename":"central.csv","md5":"abc123","size":1024,"lastModified":"2025-01-01T00:00:00Z","reportType":"CREATOR_CENTRAL"},'
            . '{"filename":"connections.csv","md5":"def456","size":2048,"lastModified":"2025-01-02T00:00:00Z","reportType":"CREATOR_CONNECTIONS"}'
            . ']}'
        );

        $response = ObjectSerializer::deserialize($payload, ListReportsResponseContent::class, null);

        $this->assertInstanceOf(ListReportsResponseContent::class, $response, 'Payload should deserialize to ListReportsResponseContent.');
        $reports = $response->getReports();
        $this->assertCount(2, $reports, 'Both reports in the payload should be deserialized.');
        $this->assertSame(ReportType::CENTRAL, $reports[0]->getReportType(), 'First report should carry the CREATOR_CENTRAL reportType.');
        $this->assertSame(ReportType::CONNECTIONS, $reports[1]->getReportType(), 'Second report should carry the CREATOR_CONNECTIONS reportType.');
        $this->assertSame('connections.csv', $reports[1]->getFilename(), 'Other ReportMetadata fields should still deserialize alongside reportType.');
    }

    /**
     * Test that ::listInvalidProperties reports a null partnerTag, when partnerTag is unset.
     */
    public function testSearchItemsListInvalidPropertiesReportsMissingPartnerTag(): void
    {
        $content = new SearchItemsRequestContent(['keywords' => 'garden hose']);

        $this->assertContains(
            self::PARTNER_TAG_NULL_MESSAGE,
            $content->listInvalidProperties(),
            'An unset partnerTag should be reported as invalid.'
        );
    }

    /**
     * Test that ::listInvalidProperties reports no partnerTag error, when partnerTag is a valid tag.
     */
    public function testSearchItemsListInvalidPropertiesAcceptsValidPartnerTag(): void
    {
        $content = new SearchItemsRequestContent(['partnerTag' => 'example-20', 'keywords' => 'garden hose']);

        $partnerTagErrors = array_filter(
            $content->listInvalidProperties(),
            static function (string $message): bool {
                return strpos($message, 'partnerTag') !== false;
            }
        );

        $this->assertSame([], array_values($partnerTagErrors), 'A valid partnerTag should produce no partnerTag errors.');
    }
}

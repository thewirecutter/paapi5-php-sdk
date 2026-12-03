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
use Amazon\CreatorsAPI\v1\com\amazon\creators\auth\OAuth2TokenManager;
use GuzzleHttp\Client;
use PHPUnit\Framework\TestCase;

class DefaultApiAuthHeadersTest extends TestCase
{
    const ANY_CREDENTIAL_ID = 'id';
    const ANY_CREDENTIAL_SECRET = 'secret';
    const ANY_AUTH_ENDPOINT = 'https://auth.example.test/token';
    const ANY_RESOURCE_PATH = '/catalog/v1/searchItems';

    /**
     * Provide the credential version and the expected Authorization header for each version family.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function versionProvider(): array
    {
        return [
            '3.x config' => ['3.1', 'Bearer x, Version 3.1'],
            '2.x config' => ['2.1', 'Bearer x, Version 2.1'],
        ];
    }

    /**
     * Build a DefaultApi that exposes buildAuthenticatedHeaders and uses the given token manager.
     *
     * DefaultApi::getOrCreateTokenManager() is private and replaces the manager whenever its private cached* fields
     * differ from the config. A subclass can assign the protected $tokenManager but cannot reach those fields, so they
     * are primed through reflection to match the config and keep the stub in place.
     */
    private function buildApiWithTokenManager(Configuration $config, OAuth2TokenManager $tokenManager): DefaultApi
    {
        $api = new class (new Client(), $config, new HeaderSelector(), 0) extends DefaultApi {
            public function setTokenManager(OAuth2TokenManager $tokenManager): void
            {
                $this->tokenManager = $tokenManager;
            }

            public function headersFor(string $resourcePath): array
            {
                return $this->buildAuthenticatedHeaders($resourcePath);
            }
        };
        $api->setTokenManager($tokenManager);

        $cachedValues = [
            'cachedCredentialId' => $config->getCredentialId(),
            'cachedCredentialSecret' => $config->getCredentialSecret(),
            'cachedVersion' => $config->getVersion(),
            'cachedAuthEndpoint' => $config->getAuthEndpoint(),
        ];
        foreach ($cachedValues as $property => $value) {
            $reflection = new \ReflectionProperty(DefaultApi::class, $property);
            $reflection->setValue($api, $value);
        }

        return $api;
    }

    /**
     * Test that ::buildAuthenticatedHeaders returns the Bearer token with the config version suffix, for any version.
     *
     * @dataProvider versionProvider
     */
    public function testBuildAuthenticatedHeadersAlwaysSendsVersionSuffix(string $version, string $expectedHeader): void
    {
        $config = new Configuration();
        $config->setCredentialId(self::ANY_CREDENTIAL_ID);
        $config->setCredentialSecret(self::ANY_CREDENTIAL_SECRET);
        $config->setVersion($version);
        $config->setAuthEndpoint(self::ANY_AUTH_ENDPOINT);
        $tokenManager = $this->createStub(OAuth2TokenManager::class);
        $tokenManager->method('getToken')->willReturn('x');
        $api = $this->buildApiWithTokenManager($config, $tokenManager);

        $this->assertSame(
            ['Authorization' => $expectedHeader],
            $api->headersFor(self::ANY_RESOURCE_PATH),
            'Authorization header should carry the token and the config version for version ' . $version . '.'
        );
    }
}

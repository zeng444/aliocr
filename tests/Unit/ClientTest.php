<?php

namespace Qwen\ImageOcr\Tests\Unit;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\TestCase;
use Qwen\ImageOcr\Client;
use Qwen\ImageOcr\Config;
use Qwen\ImageOcr\Exception\ApiException;
use Qwen\ImageOcr\Exception\OcrException;
use Qwen\ImageOcr\OcrResult;
use Qwen\ImageOcr\OcrType\VehicleLicense;

class ClientTest extends TestCase
{
    /**
     * 构建带 Mock HTTP 客户端的 OCR Client
     */
    private function buildClient(array $responses): Client
    {
        $mock    = new MockHandler($responses);
        $handler = HandlerStack::create($mock);
        $http    = new HttpClient(['handler' => $handler]);

        $client = new Client('sk-test-key');
        $client->setHttpClient($http);

        return $client;
    }

    /**
     * 构造一个标准的 API 成功响应体
     */
    private function makeApiResponse(string $content): string
    {
        return json_encode([
            'choices' => [
                [
                    'message' => [
                        'role'    => 'assistant',
                        'content' => $content,
                    ],
                ],
            ],
            'model'  => 'qwen-vl-plus',
            'usage'  => ['total_tokens' => 100],
        ]);
    }

    // -------------------------------------------------------------------------

    public function testRecognizeReturnsOcrResult(): void
    {
        $jsonContent = json_encode([
            'texts'      => ['Hello', 'World'],
            'structured' => ['title' => 'Test'],
            'summary'    => 'A test image',
        ]);

        $client = $this->buildClient([
            new Response(200, ['Content-Type' => 'application/json'], $this->makeApiResponse($jsonContent)),
        ]);

        $result = $client->recognize('https://example.com/image.jpg');

        $this->assertInstanceOf(OcrResult::class, $result);
        $this->assertSame(['Hello', 'World'], $result->get('texts'));
        $this->assertSame('A test image', $result->get('summary'));
    }

    public function testRecognizeHandlesMarkdownWrappedJson(): void
    {
        $jsonContent = "```json\n{\"texts\":[\"foo\"],\"summary\":\"bar\"}\n```";

        $client = $this->buildClient([
            new Response(200, ['Content-Type' => 'application/json'], $this->makeApiResponse($jsonContent)),
        ]);

        $result = $client->recognize('https://example.com/image.jpg');

        $this->assertSame(['foo'], $result->get('texts'));
    }

    public function testRecognizeWithCustomPrompt(): void
    {
        $jsonContent = json_encode(['description' => '自定义识别结果']);

        $client = $this->buildClient([
            new Response(200, ['Content-Type' => 'application/json'], $this->makeApiResponse($jsonContent)),
        ]);

        $result = $client->recognizeWithPrompt('https://example.com/image.jpg', '自定义指令');

        $this->assertSame('自定义识别结果', $result->get('description'));
    }

    public function testApiErrorThrowsApiException(): void
    {
        $this->expectException(ApiException::class);

        $client = $this->buildClient([
            new Response(401, [], json_encode(['error' => ['message' => 'Unauthorized']])),
        ]);

        $client->recognize('https://example.com/image.jpg');
    }

    public function testNetworkErrorThrowsApiException(): void
    {
        $this->expectException(ApiException::class);

        $mock    = new MockHandler([
            new RequestException('Connection refused', new Request('POST', 'test')),
        ]);
        $handler = HandlerStack::create($mock);
        $http    = new HttpClient(['handler' => $handler]);

        $client = new Client('sk-test-key');
        $client->setHttpClient($http);

        $client->recognize('https://example.com/image.jpg');
    }

    public function testInvalidJsonResponseThrowsOcrException(): void
    {
        $this->expectException(OcrException::class);

        // 模型返回了无法解析的文本
        $client = $this->buildClient([
            new Response(200, ['Content-Type' => 'application/json'], $this->makeApiResponse('这不是JSON')),
        ]);

        $client->recognize('https://example.com/image.jpg');
    }

    public function testMissingContentFieldThrowsApiException(): void
    {
        $this->expectException(ApiException::class);

        // 响应中缺少 choices[0].message.content
        $body = json_encode(['choices' => [['message' => []]]]);

        $client = $this->buildClient([
            new Response(200, ['Content-Type' => 'application/json'], $body),
        ]);

        $client->recognize('https://example.com/image.jpg');
    }

    public function testClientAcceptsConfigObject(): void
    {
        $config = new Config('sk-test-key', ['timeout' => 30]);
        $client = new Client($config);

        $this->assertInstanceOf(Client::class, $client);
    }

    public function testApiExceptionContainsStatusCode(): void
    {
        $client = $this->buildClient([
            new Response(403, [], json_encode(['error' => ['message' => 'Forbidden']])),
        ]);

        try {
            $client->recognize('https://example.com/image.jpg');
            $this->fail('Expected ApiException was not thrown');
        } catch (ApiException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function testRecognizeAsVehicleLicenseStripsMiddleDot(): void
    {
        // 模型返回了带 "·" 的车牌号
        $jsonContent = json_encode([
            'license_plate' => '津H·SB555',
        ]);

        $client = $this->buildClient([
            new Response(200, ['Content-Type' => 'application/json'], $this->makeApiResponse($jsonContent)),
        ]);

        $result = $client->recognizeAs('https://example.com/license.jpg', new VehicleLicense());

        // "·" 应被 processResult() 剥离
        $this->assertSame('津HSB555', $result->get('license_plate'));
    }

    public function testRecognizeAsVehicleLicenseStripsSpace(): void
    {
        // 模型返回了带空格的车牌号
        $jsonContent = json_encode([
            'license_plate' => '沪A E8888',
        ]);

        $client = $this->buildClient([
            new Response(200, ['Content-Type' => 'application/json'], $this->makeApiResponse($jsonContent)),
        ]);

        $result = $client->recognizeAs('https://example.com/license.jpg', new VehicleLicense());

        // 空格应被 processResult() 剥离
        $this->assertSame('沪AE8888', $result->get('license_plate'));
    }

    public function testRecognizeAsVehicleLicenseWithoutMiddleDot(): void
    {
        // 模型返回了不含分隔符的车牌号
        $jsonContent = json_encode([
            'license_plate' => '津HSB555',
        ]);

        $client = $this->buildClient([
            new Response(200, ['Content-Type' => 'application/json'], $this->makeApiResponse($jsonContent)),
        ]);

        $result = $client->recognizeAs('https://example.com/license.jpg', new VehicleLicense());

        // 正常车牌号不受影响
        $this->assertSame('津HSB555', $result->get('license_plate'));
    }
}

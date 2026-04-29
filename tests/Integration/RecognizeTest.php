<?php

namespace Qwen\ImageOcr\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Qwen\ImageOcr\Client;
use Qwen\ImageOcr\OcrResult;

/**
 * 集成测试：真实调用 DashScope API
 *
 * 运行前需设置环境变量 QWEN_API_KEY，或直接使用代码中的默认 Key。
 * 跳过方式：不设置 RUN_INTEGRATION_TESTS=1 时自动跳过。
 */
class RecognizeTest extends TestCase
{
    /** @var Client */
    private $client;

    protected function setUp(): void
    {
        if (!getenv('RUN_INTEGRATION_TESTS')) {
            $this->markTestSkipped('集成测试已跳过，设置 RUN_INTEGRATION_TESTS=1 启用');
        }

        $apiKey       = getenv('QWEN_API_KEY') ?: 'sk-dcefc4935b8c4211a7a711256e1491bb';
        $this->client = new Client($apiKey);
    }

    public function testRecognizePublicImage(): void
    {
        $imageUrl = 'https://dashscope.oss-cn-beijing.aliyuncs.com/images/dog_and_girl.jpeg';

        $result = $this->client->recognize($imageUrl);

        $this->assertInstanceOf(OcrResult::class, $result);
        $this->assertIsArray($result->getData());
        $this->assertNotEmpty($result->getRawText());

        echo "\n=== 集成测试结果 ===\n";
        echo $result->toJson() . "\n";
    }

    public function testRecognizeWithCustomPrompt(): void
    {
        $imageUrl    = 'https://dashscope.oss-cn-beijing.aliyuncs.com/images/dog_and_girl.jpeg';
        $instruction = '请描述图片内容，输出 JSON 格式，包含 description 字段，只输出 JSON。';

        $result = $this->client->recognizeWithPrompt($imageUrl, $instruction);

        $this->assertInstanceOf(OcrResult::class, $result);
        $this->assertIsArray($result->getData());

        echo "\n=== 自定义 Prompt 集成测试结果 ===\n";
        echo $result->toJson() . "\n";
    }
}

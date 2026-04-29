<?php

namespace Qwen\ImageOcr\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Qwen\ImageOcr\OcrResult;

class OcrResultTest extends TestCase
{
    /** @var OcrResult */
    private $result;

    protected function setUp(): void
    {
        $this->result = new OcrResult(
            '{"texts":["hello"],"summary":"test"}',
            ['texts' => ['hello'], 'summary' => 'test'],
            ['choices' => [['message' => ['content' => '{"texts":["hello"],"summary":"test"}']]]],
        );
    }

    public function testGetRawText(): void
    {
        $this->assertSame('{"texts":["hello"],"summary":"test"}', $this->result->getRawText());
    }

    public function testGetData(): void
    {
        $this->assertSame(['texts' => ['hello'], 'summary' => 'test'], $this->result->getData());
    }

    public function testGetRawResponse(): void
    {
        $raw = $this->result->getRawResponse();
        $this->assertArrayHasKey('choices', $raw);
    }

    public function testToJson(): void
    {
        $json = $this->result->toJson();
        $decoded = json_decode($json, true);

        $this->assertSame(['hello'], $decoded['texts']);
        $this->assertSame('test', $decoded['summary']);
    }

    public function testToJsonWithFlags(): void
    {
        $result = new OcrResult('', ['key' => '中文'], []);
        $json   = $result->toJson(JSON_UNESCAPED_UNICODE);

        $this->assertStringContainsString('中文', $json);
    }

    public function testGetExistingKey(): void
    {
        $this->assertSame(['hello'], $this->result->get('texts'));
        $this->assertSame('test', $this->result->get('summary'));
    }

    public function testGetMissingKeyReturnsDefault(): void
    {
        $this->assertNull($this->result->get('nonexistent'));
        $this->assertSame('default', $this->result->get('nonexistent', 'default'));
    }
}

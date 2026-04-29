<?php

namespace Qwen\ImageOcr\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Qwen\ImageOcr\Exception\OcrException;
use Qwen\ImageOcr\Parser\JsonParser;

class JsonParserTest extends TestCase
{
    /** @var JsonParser */
    private $parser;

    protected function setUp(): void
    {
        $this->parser = new JsonParser();
    }

    public function testParsePlainJson(): void
    {
        $json = '{"texts":["hello","world"],"summary":"test"}';
        $data = $this->parser->parse($json);

        $this->assertSame(['hello', 'world'], $data['texts']);
        $this->assertSame('test', $data['summary']);
    }

    public function testParseMarkdownJsonBlock(): void
    {
        $text = "```json\n{\"texts\":[\"foo\"],\"summary\":\"bar\"}\n```";
        $data = $this->parser->parse($text);

        $this->assertSame(['foo'], $data['texts']);
        $this->assertSame('bar', $data['summary']);
    }

    public function testParseMarkdownBlockWithoutLanguageTag(): void
    {
        $text = "```\n{\"key\":\"value\"}\n```";
        $data = $this->parser->parse($text);

        $this->assertSame('value', $data['key']);
    }

    public function testParseJsonWithWhitespace(): void
    {
        $json = "  \n  {\"a\":1}  \n  ";
        $data = $this->parser->parse($json);

        $this->assertSame(1, $data['a']);
    }

    public function testInvalidJsonThrowsOcrException(): void
    {
        $this->expectException(OcrException::class);
        $this->parser->parse('this is not json at all');
    }

    public function testMarkdownWithInvalidJsonThrowsOcrException(): void
    {
        $this->expectException(OcrException::class);
        $this->parser->parse("```json\nnot valid json\n```");
    }

    public function testComplexStructure(): void
    {
        $json = json_encode([
            'texts'      => ['文字1', '文字2'],
            'structured' => [
                'title'      => '标题',
                'body'       => '正文',
                'tables'     => [],
                'key_values' => ['日期' => '2024-01-01'],
            ],
            'summary' => '这是一张测试图片',
        ], JSON_UNESCAPED_UNICODE);

        $data = $this->parser->parse($json);

        $this->assertSame('标题', $data['structured']['title']);
        $this->assertSame('2024-01-01', $data['structured']['key_values']['日期']);
    }
}

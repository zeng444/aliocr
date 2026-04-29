<?php

namespace Qwen\ImageOcr\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Qwen\ImageOcr\Prompt\PromptBuilder;

class PromptBuilderTest extends TestCase
{
    public function testBuildReturnsCorrectStructure(): void
    {
        $builder  = new PromptBuilder();
        $messages = $builder->build('https://example.com/image.jpg');

        $this->assertCount(1, $messages);
        $this->assertSame('user', $messages[0]['role']);

        $content = $messages[0]['content'];
        $this->assertCount(2, $content);

        // 第一个元素是图片
        $this->assertSame('image_url', $content[0]['type']);
        $this->assertSame('https://example.com/image.jpg', $content[0]['image_url']['url']);

        // 第二个元素是文本指令
        $this->assertSame('text', $content[1]['type']);
        $this->assertNotEmpty($content[1]['text']);
    }

    public function testCustomInstruction(): void
    {
        $builder  = new PromptBuilder('自定义指令');
        $messages = $builder->build('https://example.com/image.jpg');

        $this->assertSame('自定义指令', $messages[0]['content'][1]['text']);
    }

    public function testSetInstruction(): void
    {
        $builder = new PromptBuilder();
        $builder->setInstruction('新指令');

        $this->assertSame('新指令', $builder->getInstruction());

        $messages = $builder->build('https://example.com/image.jpg');
        $this->assertSame('新指令', $messages[0]['content'][1]['text']);
    }

    public function testSetInstructionReturnsSelf(): void
    {
        $builder = new PromptBuilder();
        $result  = $builder->setInstruction('test');

        $this->assertSame($builder, $result);
    }

    public function testDefaultInstructionContainsJsonKeyword(): void
    {
        $builder = new PromptBuilder();
        $this->assertStringContainsString('JSON', $builder->getInstruction());
    }
}

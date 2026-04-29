<?php

namespace Qwen\ImageOcr\Prompt;

/**
 * 构建发送给模型的 Prompt
 *
 * 默认 Prompt 要求模型：
 *   1. 识别图片中所有文字
 *   2. 分析文字的语义结构
 *   3. 仅输出合法的 JSON，不附加任何解释
 */
class PromptBuilder
{
    /** @var string */
    private $instruction;

    public function __construct(string $instruction = '')
    {
        $this->instruction = $instruction ?: $this->defaultInstruction();
    }

    /**
     * 构建 messages 数组（OpenAI 兼容格式）
     *
     * @param string $imageUrl 图片 URL 或 base64 data URI
     */
    public function build(string $imageUrl): array
    {
        return [
            [
                'role'    => 'user',
                'content' => [
                    [
                        'type'      => 'image_url',
                        'image_url' => ['url' => $imageUrl],
                    ],
                    [
                        'type' => 'text',
                        'text' => $this->instruction,
                    ],
                ],
            ],
        ];
    }

    /**
     * 替换默认指令
     */
    public function setInstruction(string $instruction): self
    {
        $this->instruction = $instruction;
        return $this;
    }

    public function getInstruction(): string
    {
        return $this->instruction;
    }

    /**
     * 构建带 system message 的 messages 数组（用于业务类型识别）
     *
     * @param string $imageUrl     图片 URL 或 base64 data URI
     * @param string $systemPrompt 系统提示词，非空时插入 messages 首位
     * @param string $userPrompt   用户提示词（替换默认指令）
     */
    public function buildWithSystem(string $imageUrl, string $systemPrompt, string $userPrompt): array
    {
        $messages = [];

        // 非空时在首位插入 system message
        if ($systemPrompt !== '') {
            $messages[] = [
                'role'    => 'system',
                'content' => $systemPrompt,
            ];
        }

        // 追加 user message（图片 + 用户提示词）
        $messages[] = [
            'role'    => 'user',
            'content' => [
                [
                    'type'      => 'image_url',
                    'image_url' => ['url' => $imageUrl],
                ],
                [
                    'type' => 'text',
                    'text' => $userPrompt,
                ],
            ],
        ];

        return $messages;
    }

    // -------------------------------------------------------------------------

    private function defaultInstruction(): string
    {
        return <<<'PROMPT'
请仔细识别图片中的所有文字内容，并按照以下要求输出：

1. 提取图片中出现的全部文字，保持原有顺序与层级关系。
2. 分析文字的语义结构（如标题、正文、表格、列表、日期、金额等），将其归类整理。
3. 将识别结果以标准 JSON 格式输出，结构示例如下：
{
  "texts": ["识别到的文字1", "识别到的文字2"],
  "structured": {
    "title": "...",
    "body": "...",
    "tables": [],
    "key_values": {}
  },
  "summary": "对图片内容的简短描述"
}
4. 只输出 JSON，不要包含任何额外说明或 Markdown 代码块标记。
PROMPT;
    }
}

<?php

namespace Qwen\ImageOcr\Parser;

use Qwen\ImageOcr\Exception\OcrException;

/**
 * 从模型返回的文本中提取并解析 JSON
 *
 * 支持：
 *   - 纯 JSON 字符串
 *   - Markdown 代码块包裹的 JSON（```json ... ```）
 */
class JsonParser
{
    /**
     * 解析模型返回的文本，提取并返回 JSON 数组
     *
     * @param string $text 模型返回的原始文本
     * @return array
     * @throws OcrException 当无法解析为有效 JSON 时抛出
     */
    public function parse(string $text): array
    {
        $text = trim($text);

        // 尝试提取 Markdown 代码块中的 JSON
        $json = $this->extractFromMarkdown($text);
        if ($json === null) {
            // 如果不是 Markdown 格式，直接当作 JSON 解析
            $json = $text;
        }

        $data = json_decode($json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new OcrException(
                '无法解析模型返回的 JSON：' . json_last_error_msg() . "\n原始文本：\n" . $text
            );
        }

        return $data;
    }

    /**
     * 从 Markdown 代码块中提取 JSON
     *
     * 支持格式：
     *   ```json
     *   { ... }
     *   ```
     *
     * @return string|null 提取到的 JSON 字符串，未匹配则返回 null
     */
    private function extractFromMarkdown(string $text): ?string
    {
        // 匹配 ```json ... ``` 或 ``` ... ```
        if (preg_match('/```(?:json)?\s*\n(.*?)\n```/s', $text, $matches)) {
            return trim($matches[1]);
        }
        return null;
    }
}

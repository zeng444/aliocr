<?php

namespace Qwen\ImageOcr\OcrType;

/**
 * 身份证背面识别
 *
 * 输出字段：issueAuthority、validPeriod
 */
class BackIdCard extends AbstractOcrType
{
    public function getTypeName(): string
    {
        return 'backIdCard';
    }

    public function getSystemPrompt(): string
    {
        return '你是一个专业的身份证 OCR 识别助手，擅长从身份证背面图片中精确提取签发机关和有效期信息。'
             . '请严格按照要求的 JSON 格式输出，不要包含任何额外说明或 Markdown 代码块标记。';
    }

    public function getUserPrompt(): string
    {
        return <<<'PROMPT'
请识别身份证背面图片中的信息，以 JSON 格式输出以下字段：

{
  "issueAuthority": "签发机关",
  "validPeriod": "有效期限（原始文本，如：2015.01.01-2025.01.01）"
}

只输出 JSON，不要包含任何额外说明。以上JSON值为解析值的属性说明，如某字段无法识别，对应值设为空字符串。
PROMPT;
    }
}

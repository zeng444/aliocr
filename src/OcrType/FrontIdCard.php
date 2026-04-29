<?php

namespace Qwen\ImageOcr\OcrType;

/**
 * 身份证正面识别
 *
 * 输出字段：name、gender、ethnicity、birth_date、address、id_number
 */
class FrontIdCard extends AbstractOcrType
{
    public function getTypeName(): string
    {
        return 'frontIdCard';
    }

    public function getSystemPrompt(): string
    {
        return '你是一个专业的身份证 OCR 识别助手，擅长从身份证正面图片中精确提取持证人信息。'
             . '请严格按照要求的 JSON 格式输出，不要包含任何额外说明或 Markdown 代码块标记。';
    }

    public function getUserPrompt(): string
    {
        return <<<'PROMPT'
请识别身份证正面图片中的所有信息，严格按照以下 JSON 结构输出，字段名不得更改：

{
  "name": "姓名",
  "sex": "性别（男/女）",
  "ethnicity": "民族",
  "birthDate": "出生日期（格式：YYYY-MM-DD，例如：1990-01-01）",
  "address": "住址（完整地址）",
  "idNumber": "身份证号码（18位）"
}

只输出 JSON，不要包含任何额外说明。以上JSON值为解析值的属性说明，如某字段无法识别，对应值设为空字符串。
PROMPT;
    }
}

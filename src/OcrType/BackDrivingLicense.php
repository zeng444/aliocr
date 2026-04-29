<?php

namespace Qwen\ImageOcr\OcrType;

/**
 * 驾驶证背面识别
 *
 * 输出字段：archive_number、records
 */
class BackDrivingLicense extends AbstractOcrType
{
    public function getTypeName(): string
    {
        return 'backDrivingLicense';
    }

    public function getSystemPrompt(): string
    {
        return '你是一个专业的驾驶证 OCR 识别助手，擅长从驾驶证背面图片中精确提取档案编号和记录信息。'
             . '请严格按照要求的 JSON 格式输出，不要包含任何额外说明或 Markdown 代码块标记。';
    }

    public function getUserPrompt(): string
    {
        return <<<'PROMPT'
请识别驾驶证背面图片中的所有信息，以 JSON 格式输出以下字段：

{
  "name": "姓名",
  "recordNumber": "档案编号",
  "record": "记录",
  "licenseNumber": "证号"
}

只输出 JSON，不要包含任何额外说明。以上JSON值为解析值的属性说明，如某字段无法识别，对应值设为空字符串。
PROMPT;
    }
}

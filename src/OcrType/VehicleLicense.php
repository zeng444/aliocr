<?php

namespace Qwen\ImageOcr\OcrType;

/**
 * 车牌号识别
 *
 * 输出字段：license_plate
 */
class VehicleLicense extends AbstractOcrType
{
    public function getTypeName(): string
    {
        return 'vehicle_license';
    }

    public function getSystemPrompt(): string
    {
        return '你是一个专业的车牌号 OCR 识别助手，擅长识别车牌号照片上的信息。'
            . '请严格按照要求的 JSON 格式输出，车牌号中不要包含任何分隔符（如”·”、空格等），也不要包含额外说明或 Markdown 代码块标记。';
    }

    public function getUserPrompt(): string
    {
        return <<<'PROMPT'
请识别图片中车牌号信息，以 JSON 格式输出以下字段：

{
  "license_plate": "津HSB555",
}

只输出 JSON，不要包含任何额外说明。以上JSON值为解析值的属性说明，如某字段无法识别，对应值设为空字符串。
PROMPT;
    }

    public function processResult(array $data): array
    {
        // 剥离车牌号中模型可能误加的分隔符（"·"、空格等）
        if (!empty($data['license_plate'])) {
            $data['license_plate'] = preg_replace('/[·\s]/u', '', $data['license_plate']);
        }

        return $data;
    }
}

<?php

namespace Qwen\ImageOcr\OcrType;

/**
 * 行驶证副页识别
 *
 * 输出字段：approved_passengers、gross_weight、curb_weight、
 *           approved_load、overall_dimensions、inspection_records
 */
class BackLicense extends AbstractOcrType
{
    public function getTypeName(): string
    {
        return 'backLicense';
    }

    public function getSystemPrompt(): string
    {
        return '你是一个专业的行驶证 OCR 识别助手，擅长从行驶证副页图片中精确提取车辆技术参数和检验记录。'
             . '请严格按照要求的 JSON 格式输出，不要包含任何额外说明或 Markdown 代码块标记。';
    }

    public function getUserPrompt(): string
    {
        return <<<'PROMPT'
请识别行驶证副页图片中的所有信息，以 JSON 格式输出以下字段：

{
  "licensePlateNumber": "号牌号码",
  "inspectionRecord": "检验记录",
  "passengerCapacity": "核定载人数",
  "totalWeight": "总质量",
  "curbWeight": "整备质量",
  "permittedWeight": "核定载质量",
  "overallDimension": "外廓尺寸",
  "tractionWeight": "准牵引总质量",
  "energySign": "能源标志",
  "recordNumber": "档案编号",
  "remarks": "备注",
  "barcodeNumber": "条形码编号",
}

只输出 JSON，不要包含任何额外说明。以上JSON值为解析值的属性说明，如某字段无法识别，对应值设为空字符串。
PROMPT;
    }
}

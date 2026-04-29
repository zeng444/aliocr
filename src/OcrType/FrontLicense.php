<?php

namespace Qwen\ImageOcr\OcrType;

/**
 * 行驶证正页识别
 *
 * 输出字段：licensePlateNumber、vehicleType、owner、address、model、vinCode、
 *           engineNumber、registrationDate、issueDate、useNature、issueAuthority
 */
class FrontLicense extends AbstractOcrType
{
    public function getTypeName(): string
    {
        return 'frontLicense';
    }

    public function getSystemPrompt(): string
    {
        return '你是一个专业的行驶证 OCR 识别助手，擅长从行驶证正页图片中精确提取车辆登记信息。'
             . '请严格按照要求的 JSON 格式输出，不要包含任何额外说明或 Markdown 代码块标记。';
    }

    public function getUserPrompt(): string
    {
        return <<<'PROMPT'
请识别行驶证正页图片中的所有信息，以 JSON 格式输出以下字段：

{
  "licensePlateNumber": "号牌号码",
  "vehicleType": "车辆类型",
  "owner": "所有人",
  "address": "住址",
  "model": "品牌型号",
  "vinCode": "车辆识别代码（VIN）",
  "engineNumber": "发动机号码",
  "registrationDate": "注册日期（格式：YYYY-MM-DD）",
  "issueDate": "发证日期（格式：YYYY-MM-DD）",
  "useNature": "使用性质（如：非营运、营运）",
  "issueAuthority": "签发机关"
}

只输出 JSON，不要包含任何额外说明。以上JSON值为解析值的属性说明，如某字段无法识别，对应值设为空字符串。
PROMPT;
    }
}

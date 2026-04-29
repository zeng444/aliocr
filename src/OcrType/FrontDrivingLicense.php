<?php

namespace Qwen\ImageOcr\OcrType;

/**
 * 驾驶证正面识别
 *
 * 输出字段：name、gender、nationality、birth_date、address、
 *           license_number、initial_issue_date、vehicle_class、valid_period
 */
class FrontDrivingLicense extends AbstractOcrType
{
    public function getTypeName(): string
    {
        return 'frontDrivingLicense';
    }

    public function getSystemPrompt(): string
    {
        return '你是一个专业的驾驶证 OCR 识别助手，擅长从驾驶证正面图片中精确提取驾驶人信息。'
             . '请严格按照要求的 JSON 格式输出，不要包含任何额外说明或 Markdown 代码块标记。';
    }

    public function getUserPrompt(): string
    {
        return <<<'PROMPT'
请识别驾驶证正面图片中的所有信息，以 JSON 格式输出以下字段：

{
  "licenseNumber": "证号",
  "name": "姓名",
  "sex": "性别",
  "nationality": "国籍",
  "address": "住址",
  "birthDate": "出生日期（格式：YYYY-MM-DD）",
  "initialIssueDate": "初次领证日期（格式：YYYY-MM-DD）",
  "approvedType": "准驾类型",
  "issueAuthority": "发证单位",
  "validFromDate": "有效起始日期（格式：YYYY-MM-DD）",
  "validPeriod": "有效期限（格式：YYYY-MM-DD至YYYY-MM-DD）"
}

只输出 JSON，不要包含任何额外说明。以上JSON值为解析值的属性说明，如某字段无法识别，对应值设为空字符串。
PROMPT;
    }
}

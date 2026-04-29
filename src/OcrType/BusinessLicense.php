<?php

namespace Qwen\ImageOcr\OcrType;

/**
 * 营业执照识别
 *
 * 输出字段：creditCode、companyName、companyType、businessAddress、legalPerson、
 *           businessScope、registeredCapital、RegistrationDate、validPeriod、
 *           validFromDate、validToDate、companyForm、issueDate、title
 */
class BusinessLicense extends AbstractOcrType
{
    public function getTypeName(): string
    {
        return 'businessLicense';
    }

    public function getSystemPrompt(): string
    {
        return '你是一个专业的营业执照 OCR 识别助手，擅长从营业执照图片中精确提取企业工商登记信息。'
             . '请严格按照要求的 JSON 格式输出，不要包含任何额外说明或 Markdown 代码块标记。';
    }

    public function getUserPrompt(): string
    {
        return <<<'PROMPT'
请识别营业执照图片中的所有信息，以 JSON 格式输出以下字段：

{
  "creditCode": "统一社会信用代码（18位）",
  "companyName": "营业名称",
  "companyType": "类型（如：有限责任公司(自然人投资或控股)）",
  "businessAddress": "营业场所/住所",
  "legalPerson": "法人/负责人",
  "businessScope": "经营范围（完整原始文本）",
  "registeredCapital": "注册资本（原始文本，如：壹佰万元整）",
  "RegistrationDate": "注册日期（原始文本，如：2017年01月04日）",
  "validPeriod": "营业期限（原始文本，如：2017年01月04日至长期）",
  "validFromDate": "格式化营业期限起始日期（纯数字，格式：YYYYMMDD，如：20170104）",
  "validToDate": "格式化营业期限终止日期（纯数字，格式：YYYYMMDD，长期则填：29991231）",
  "companyForm": "组成形式（如无则留空）",
  "issueDate": "发照日期（原始文本，如无则留空）",
  "title": "证照标题（如：营业执照）"
}

注意：
- 以上JSON值为解析值的属性说明
- validFromDate 和 validToDate 必须是纯数字整数，格式 YYYYMMDD，不含任何符号
- 营业期限为"长期"时，validToDate 填 29991231
- 只输出 JSON，不要包含任何额外说明
- 如某字段无法识别，对应值设为空字符串

PROMPT;
    }
}

<?php

namespace Qwen\ImageOcr\OcrType;

/**
 * 发票识别（增值税发票 / 数电发票 / 购车发票通用）
 *
 * 字段参考规范：invoiceCode、invoiceNumber、invoiceDate、machineCode、checkCode、
 * purchaserName、purchaserTaxNumber、purchaserContactInfo、purchaserBankAccountInfo、
 * passwordArea、invoiceAmountPreTax、invoiceTax、totalAmountInWords、totalAmount、
 * sellerName、sellerTaxNumber、sellerContactInfo、sellerBankAccountInfo、
 * recipient、reviewer、drawer、remarks、title、invoiceType、formType、
 * printedInvoiceCode、printedInvoiceNumber、specialTag、invoiceDetails
 */
class CarInvoice extends AbstractOcrType
{
    public function getTypeName(): string
    {
        return 'carInvoice';
    }

    public function getSystemPrompt(): string
    {
        return '你是一个专业的发票 OCR 识别助手，擅长从各类发票图片中精确提取发票信息，包括增值税专用发票、'
             . '增值税普通发票、数电发票、机动车销售统一发票等。'
             . '请严格按照要求的 JSON 格式输出，所有字段值均输出为字符串类型，不要包含任何额外说明或 Markdown 代码块标记。';
    }

    public function getUserPrompt(): string
    {
        return <<<'PROMPT'
请识别发票图片中的所有信息，以 JSON 格式输出以下字段，所有值均为字符串类型，无法识别的字段填空字符串：

{
  "invoiceCode": "发票代码",
  "invoiceNumber": "发票号码",
  "invoiceDate": "开票日期（原始文本，如：2017年02月12日）",
  "machineCode": "机器编码",
  "checkCode": "校验码",
  "purchaserName": "受票方名称",
  "purchaserTaxNumber": "受票方税号",
  "purchaserContactInfo": "受票方地址、电话",
  "purchaserBankAccountInfo": "受票方开户行、账号",
  "passwordArea": "密码区（原始文本）",
  "invoiceAmountPreTax": "不含税金额（数字字符串）",
  "invoiceTax": "发票税额（数字字符串）",
  "totalAmountInWords": "大写金额",
  "totalAmount": "发票金额（数字字符串）",
  "sellerName": "销售方名称",
  "sellerTaxNumber": "销售方税号",
  "sellerContactInfo": "销售方地址、电话",
  "sellerBankAccountInfo": "销售方开户行、账号",
  "recipient": "收款人",
  "reviewer": "复核人",
  "drawer": "开票人",
  "remarks": "备注",
  "title": "标题（如：上海增值税电子普通发票）",
  "invoiceType": "发票类型（枚举：数电专用发票、数电普通发票、电子普通发票、电子专用发票、专用发票、普通发票、通用发票）",
  "formType": "联次",
  "printedInvoiceCode": "机打发票代码",
  "printedInvoiceNumber": "机打发票号码",
  "specialTag": "特殊标识信息",
  "invoiceDetails": [
    {
      "itemName": "货物或应税劳务、服务名称",
      "specification": "规格型号",
      "unit": "单位",
      "quantity": "数量（字符串）",
      "unitPrice": "单价（字符串）",
      "amount": "金额（字符串）",
      "taxRate": "税率（如：17%）",
      "tax": "税额（字符串）"
    }
  ]
}

注意：
- 以上JSON值为解析值的属性说明
- invoiceDetails 为数组，每行明细对应一个对象，所有数值字段统一输出为字符串
- 所有金额字段（invoiceAmountPreTax、invoiceTax、totalAmount 及 invoiceDetails 中的 unitPrice、amount、tax）只保留数字和小数点，去除 ￥、¥、元 等货币符号
- 只输出 JSON，不要包含任何额外说明
- 如某字段无法识别则填空字符串，invoiceDetails 无明细时填空数组 []
PROMPT;
    }
}

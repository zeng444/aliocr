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
  "taxCode": "税控码",
  "invoiceDate": "开票日期（原始文本，如：2017年02月12日）",
  "invoiceCode": "发票代码",
  "invoiceNumber": "发票号码",
  "machineCode": "机器编号",
  "purchaserName": "购买方名称",
  "purchaseCode": "购买方身份证号码/组织机构代码",
  "vehicleType": "车辆类型",
  "brandMode": "厂牌型号",
  "origin": "产地",
  "certificateNumber": "合格证号",
  "importCertificateNumber": "进口证明书号",
  "commodityInspectionNumber": "商检单号",
  "engineNumber": "发动机号码",
  "vinCode": "车辆识别代号/车架号码",
  "invoiceAmountCn": "价税合计（大写）",
  "invoiceAmount": "价税合计（小写）",
  "sellerName": "销货单位名称",
  "sellerContact": "销货单位电话",
  "sellerTaxNumber": "销货单位纳税人识别号",
  "sellerBankAccount": "销货单位账号",
  "sellerAddress": "销货单位地址",
  "sellerDepositaryBank": "销货单位开户银行",
  "taxRate": "增值税税率或征收率",
  "tax": "增值税税额",
  "taxAuthoritiesInfo": "主管税务机关及代码",
  "taxAuthoritiesName": "主管税务机关",
  "taxAuthoritiesCode": "主管税务代码",
  "preTaxAmount": "不含税价",
  "passengerLimitNumber": "限乘人数",
  "issuer": "开票人",
  "tonnage": "吨位",
  "purchaserTaxNumber": "购买方纳税人识别号",
  "taxPaymentNumber": "完税凭证号码"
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

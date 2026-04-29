<?php

namespace Qwen\ImageOcr\OcrType;

/**
 * 车辆合格证识别
 *
 * 字段参考规范：certificateNumber、vinCode、vehicleModel、vehicleName、vehicleBrand、
 * manufactureName、manufactureDate、issueDate、engineModel、engineNumber、fuelType、
 * displacement、power、emissionStandard、fuelConsumption、overallDimension、
 * containerDimension、totalWeight、equipmentWeight、maximumLadenMass、
 * massUtilizationCoefficient、tractionWeight、MaximumLoadMass、axleLoad、axleNumber、
 * wheelbase、frontWheelTrack、rearWheelTrack、tireSize、tireNumber、springNumber、
 * steeringForm、cabPassengerCapacity、passengerCapacity、maxDesignSpeed、vehicleColor、
 * chassisModel、chassisId、chassisCertificateNumber、remarks
 */
class Certificate extends AbstractOcrType
{
    public function getTypeName(): string
    {
        return 'certificate';
    }

    public function getSystemPrompt(): string
    {
        return '你是一个专业的车辆合格证 OCR 识别助手，擅长从车辆合格证图片中精确提取所有车辆出厂技术参数。'
             . '请严格按照要求的 JSON 格式输出，所有字段值均输出为字符串类型，不要包含任何额外说明或 Markdown 代码块标记。';
    }

    public function getUserPrompt(): string
    {
        return <<<'PROMPT'
请识别车辆合格证图片中的所有信息，以 JSON 格式输出以下字段，所有值均为字符串类型，无法识别的字段填空字符串：

{
  "certificateNumber": "合格证编号",
  "issueDate": "发证日期（原始文本，如：2021年01月01日）",
  "manufactureName": "车辆制造企业名称",
  "vehicleBrand": "车辆品牌",
  "vehicleName": "车辆名称",
  "vehicleModel": "车辆型号",
  "vinCode": "车辆识别代号/车架号",
  "vehicleColor": "车身颜色",
  "chassisModel": "底盘型号",
  "chassisId": "底盘ID",
  "chassisCertificateNumber": "底盘合格证编号",
  "engineModel": "发动机型号",
  "engineNumber": "发动机号",
  "fuelType": "燃料种类（枚举：天然气、汽油、混合动力、柴油、纯电动）",
  "displacement": "排量",
  "power": "功率",
  "emissionStandard": "排放标准",
  "fuelConsumption": "油耗",
  "overallDimension": "外廓尺寸（长×宽×高，mm）",
  "containerDimension": "货箱内部尺寸",
  "springNumber": "钢板弹簧数",
  "tireNumber": "轮胎数",
  "tireSize": "轮胎规格",
  "frontWheelTrack": "轮距前（mm）",
  "rearWheelTrack": "轮距后（mm）",
  "wheelbase": "轴距（mm）",
  "axleLoad": "轴荷",
  "axleNumber": "轴数",
  "steeringForm": "转向形式",
  "totalWeight": "总质量（kg）",
  "equipmentWeight": "装备质量（kg）",
  "maximumLadenMass": "额定载质量（kg）",
  "massUtilizationCoefficient": "载质量利用系数",
  "tractionWeight": "准牵引总质量",
  "MaximumLoadMass": "半挂车鞍座最大允许总质量",
  "cabPassengerCapacity": "驾驶室准驾人数",
  "passengerCapacity": "额定载客",
  "maxDesignSpeed": "最高设计车速（km/h）",
  "manufactureDate": "车辆制造日期（原始文本，如：2020年12月03日）",
  "remarks": "备注"
}

只输出 JSON，不要包含任何额外说明。以上JSON值为解析值的属性说明，如某字段无法识别，对应值设为空字符串。
PROMPT;
    }
}

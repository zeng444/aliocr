<?php

/**
 * 探测脚本：用真实图片测试每种 OCR 类型，打印原始返回
 * 运行：docker exec ocr php /data/examples/probe_types.php
 */

require __DIR__ . '/../vendor/autoload.php';

use Qwen\ImageOcr\Client;
use Qwen\ImageOcr\Exception\ApiException;
use Qwen\ImageOcr\Exception\OcrException;
use Qwen\ImageOcr\OcrType\BackDrivingLicense;
use Qwen\ImageOcr\OcrType\BackIdCard;
use Qwen\ImageOcr\OcrType\BackLicense;
use Qwen\ImageOcr\OcrType\BusinessLicense;
use Qwen\ImageOcr\OcrType\CarInvoice;
use Qwen\ImageOcr\OcrType\Certificate;
use Qwen\ImageOcr\OcrType\FrontDrivingLicense;
use Qwen\ImageOcr\OcrType\FrontIdCard;
use Qwen\ImageOcr\OcrType\FrontLicense;
use Qwen\ImageOcr\OcrType\VehicleLicense;
$client = new Client('sk-xxx', [
    'model' => 'qwen-vl-plus', //qwen-vl-ocr  qwen-vl-plus-latest qwen3.6-flash
]);

$cases = [
    //营业执照
    ['type' => new BusinessLicense(), 'url' => 'http://e.baoxingtong.cn/img/company/front.jpg'],
    //车辆合格证
    ['type' => new Certificate(), 'url' => 'http://e.baoxingtong.cn/img/cert/front.jpg'],
    //身份证
    ['type' => new FrontIdCard(), 'url' => 'http://e.baoxingtong.cn/img/id/front.jpg'],
    ['type' => new BackIdCard(), 'url' => 'http://e.baoxingtong.cn/img/id/back.jpg'],
    //发票
    ['type' => new CarInvoice(), 'url' => 'http://e.baoxingtong.cn/img/invoice/front.jpg'],
    //行驶证
    ['type' => new FrontLicense(), 'url' => 'http://e.baoxingtong.cn/img/vehicle/front.jpg'],
    ['type' => new BackLicense(), 'url' => 'http://e.baoxingtong.cn/img/vehicle/back.jpg'],
    //驾驶证
    ['type' => new FrontDrivingLicense(), 'url' => 'http://e.baoxingtong.cn/img/driving/front.png'],
    ['type' => new BackDrivingLicense(), 'url' => 'http://e.baoxingtong.cn/img/driving/back.png'],
    //车牌
    ['type' => new VehicleLicense(), 'url' => 'http://e.baoxingtong.cn/img/license/1.jpg'],
    ['type' => new VehicleLicense(), 'url' => 'http://e.baoxingtong.cn/img/license/2.jpg'],
    ['type' => new VehicleLicense(), 'url' => 'http://e.baoxingtong.cn/img/license/3.jpg'],
    ['type' => new VehicleLicense(), 'url' => 'http://e.baoxingtong.cn/img/license/4.jpg'],
    ['type' => new VehicleLicense(), 'url' => 'http://e.baoxingtong.cn/img/license/5.jpg'],
    ['type' => new VehicleLicense(), 'url' => 'http://e.baoxingtong.cn/img/license/6.jpg'],
    ['type' => new VehicleLicense(), 'url' => 'http://e.baoxingtong.cn/img/license/7.jpg'],
];

foreach ($cases as $case) {
    $typeName = $case['type']->getTypeName();
    $url = $case['url'];

    echo "\n" . str_repeat('=', 60) . "\n";
    echo "类型：{$typeName}\n";
    echo "图片：{$url}\n";
    echo str_repeat('-', 60) . "\n";

    try {
        $start = microtime(true);
        $result = $client->recognizeAs($url, $case['type']);
        $elapsed = round(microtime(true) - $start, 3);
        echo "耗时：{$elapsed}s\n";
        echo $result->toJson() . "\n";
    } catch (ApiException $e) {
        echo "[ApiException] HTTP {$e->getStatusCode()}: {$e->getMessage()}\n";
        echo "响应体：{$e->getResponseBody()}\n";
    } catch (OcrException $e) {
        echo "[OcrException] {$e->getMessage()}\n";
    }
}

echo "\n" . str_repeat('=', 60) . "\n";
echo "探测完成\n";

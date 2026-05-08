# 实现计划：业务类型 OCR 对象体系（ocr-sdk）

## 概述

在现有 `Client` + `PromptBuilder` 基础上，引入业务类型对象体系。实现步骤按依赖顺序排列：先定义接口与抽象基类，再实现各证件类型，然后扩展 `PromptBuilder` 和 `Client`，最后补充测试和示例。

## 任务

- [ ] 1. 定义 OcrTypeInterface 接口
  - 在 `src/OcrType/OcrTypeInterface.php` 创建接口文件，命名空间 `Qwen\ImageOcr\OcrType`
  - 声明 `getSystemPrompt(): string` 方法
  - 声明 `getUserPrompt(): string` 方法
  - 声明 `getTypeName(): string` 方法
  - _需求：16.1、16.2、16.3、16.4_

- [ ] 2. 实现 AbstractOcrType 抽象基类
  - 在 `src/OcrType/AbstractOcrType.php` 创建抽象类，命名空间 `Qwen\ImageOcr\OcrType`
  - 声明 `implements OcrTypeInterface`
  - 实现默认 `getSystemPrompt()`，返回通用证件 OCR 助手角色描述（中文，要求严格按 JSON 格式输出，不含 Markdown 标记）
  - 保持 `getUserPrompt()` 和 `getTypeName()` 为抽象方法，由子类实现
  - _需求：19.1、19.2、19.3、19.4_

- [ ] 3. 实现各证件类型具体类
  - [ ] 3.1 实现 FrontIdCard（身份证正面）
    - 创建 `src/OcrType/FrontIdCard.php`，继承 `AbstractOcrType`
    - `getTypeName()` 返回 `"frontIdCard"`
    - `getUserPrompt()` 要求模型以 JSON 格式输出：`name`、`gender`、`ethnicity`、`birth_date`、`address`、`id_number`，不含额外说明
    - _需求：20.1、20.2、20.3、20.4_

  - [ ] 3.2 实现 BackIdCard（身份证背面）
    - 创建 `src/OcrType/BackIdCard.php`，继承 `AbstractOcrType`
    - `getTypeName()` 返回 `"backIdCard"`
    - `getUserPrompt()` 要求模型以 JSON 格式输出：`issuing_authority`、`valid_period`，不含额外说明
    - _需求：21.1、21.2、21.3、21.4_

  - [ ] 3.3 实现 FrontLicense（行驶证正页）
    - 创建 `src/OcrType/FrontLicense.php`，继承 `AbstractOcrType`
    - `getTypeName()` 返回 `"frontLicense"`
    - `getUserPrompt()` 要求模型以 JSON 格式输出：`plate_number`、`vehicle_type`、`owner`、`address`、`brand_model`、`vin`、`engine_number`、`registration_date`、`issue_date`，不含额外说明
    - _需求：22.1、22.2、22.3、22.4_

  - [ ] 3.4 实现 BackLicense（行驶证副页）
    - 创建 `src/OcrType/BackLicense.php`，继承 `AbstractOcrType`
    - `getTypeName()` 返回 `"backLicense"`
    - `getUserPrompt()` 要求模型以 JSON 格式输出：`approved_passengers`、`gross_weight`、`curb_weight`、`approved_load`、`overall_dimensions`、`inspection_records`，不含额外说明
    - _需求：23.1、23.2、23.3、23.4_

  - [ ] 3.5 实现 Certificate（车辆合格证）
    - 创建 `src/OcrType/Certificate.php`，继承 `AbstractOcrType`
    - `getTypeName()` 返回 `"certificate"`
    - `getUserPrompt()` 要求模型以 JSON 格式输出必填字段：`vehicle_model`、`engine_model`、`engine_number`、`vin`、`production_date`、`manufacturer`；可选字段：`axle_load`、`tire_size`、`wheelbase`、`front_track`、`rear_track`，不含额外说明
    - _需求：24.1、24.2、24.3、24.4_

  - [ ] 3.6 实现 FrontDrivingLicense（驾驶证正面）
    - 创建 `src/OcrType/FrontDrivingLicense.php`，继承 `AbstractOcrType`
    - `getTypeName()` 返回 `"frontDrivingLicense"`
    - `getUserPrompt()` 要求模型以 JSON 格式输出：`name`、`gender`、`nationality`、`birth_date`、`address`、`license_number`、`initial_issue_date`、`vehicle_class`、`valid_period`，不含额外说明
    - _需求：25.1、25.2、25.3、25.4_

  - [ ] 3.7 实现 BackDrivingLicense（驾驶证背面）
    - 创建 `src/OcrType/BackDrivingLicense.php`，继承 `AbstractOcrType`
    - `getTypeName()` 返回 `"backDrivingLicense"`
    - `getUserPrompt()` 要求模型以 JSON 格式输出：`archive_number`、`records`，不含额外说明
    - _需求：26.1、26.2、26.3、26.4_

  - [ ] 3.8 实现 CarInvoice（购车发票）
    - 创建 `src/OcrType/CarInvoice.php`，继承 `AbstractOcrType`
    - `getTypeName()` 返回 `"carInvoice"`
    - `getUserPrompt()` 要求模型以 JSON 格式输出必填字段：`invoice_code`、`invoice_number`、`invoice_date`、`buyer_name`、`buyer_tax_id`、`vehicle_type`、`brand_model`、`origin`、`certificate_number`、`engine_number`、`vin`、`price_with_tax`、`tax_rate`、`tax_amount`、`price_without_tax`、`seller_name`、`seller_tax_id`；可选字段：`import_certificate_number`、`inspection_number`、`seller_address_phone`、`seller_bank_account`，不含额外说明
    - _需求：27.1、27.2、27.3、27.4_

- [ ] 4. 检查点 — 确认接口与类型类结构正确
  - 确认所有 8 个具体类均继承 `AbstractOcrType` 并实现 `OcrTypeInterface`
  - 确认 8 个 `getTypeName()` 返回值互不相同
  - 确认所有方法均返回非空字符串
  - 如有问题，请向用户反馈后再继续

- [ ] 5. 扩展 PromptBuilder，新增 buildWithSystem() 方法
  - 在 `src/Prompt/PromptBuilder.php` 中新增 `buildWithSystem(string $imageUrl, string $systemPrompt, string $userPrompt): array` 公开方法
  - 当 `$systemPrompt` 非空时，在返回数组首位插入 `['role' => 'system', 'content' => $systemPrompt]`
  - 当 `$systemPrompt` 为空字符串时，不插入 system 元素，仅返回 user 消息
  - user 消息的 content 包含 `type: image_url`（url 为 `$imageUrl`）和 `type: text`（text 为 `$userPrompt`）两个元素
  - 保持现有 `build()` 方法行为不变（向后兼容）
  - _需求：18.1、18.2、18.3、18.4、18.5_

  - [ ]* 5.1 为 buildWithSystem() 编写单元测试
    - 在 `tests/Unit/PromptBuilderTest.php` 中新增测试方法
    - 测试非空 systemPrompt 时，返回数组第一个元素 role 为 `"system"`，content 为传入的 systemPrompt
    - 测试空 systemPrompt 时，返回数组不含 system 元素，仅含 user 元素
    - 测试 user 消息中 image_url.url 等于传入的 imageUrl，text 等于传入的 userPrompt
    - **属性 15：buildWithSystem 结构合规性**
    - **属性 16：空 systemPrompt 降级**
    - **验证：需求 18.2、18.3、18.4**

- [ ] 6. 扩展 Client，新增 recognizeAs() 方法
  - 在 `src/Client.php` 中新增 `recognizeAs(string $imageUrl, OcrTypeInterface $type): OcrResult` 公开方法
  - 方法内调用 `$type->getSystemPrompt()` 和 `$type->getUserPrompt()` 获取提示词
  - 调用 `$this->promptBuilder->buildWithSystem($imageUrl, $systemPrompt, $userPrompt)` 构建 messages
  - 复用现有私有方法 `callApi()` 和 `extractContent()` 完成 API 调用和内容提取
  - 调用 `$this->parser->parse($rawText)` 解析 JSON，返回 `new OcrResult($rawText, $data, $response)`
  - API 请求失败时抛出 `ApiException`，JSON 解析失败时抛出 `OcrException`
  - 保持现有 `recognize()` 和 `recognizeWithPrompt()` 方法行为不变（向后兼容）
  - 在文件顶部添加 `use Qwen\ImageOcr\OcrType\OcrTypeInterface;`
  - _需求：17.1、17.2、17.3、17.4、17.5、17.6、17.7、17.8_

  - [ ]* 6.1 为 recognizeAs() 编写单元测试
    - 在 `tests/Unit/ClientTest.php` 中新增测试方法，使用 GuzzleHTTP MockHandler 模拟响应
    - 测试正常调用：传入 mock 类型对象，验证返回 OcrResult 且 getData() 非空
    - 测试 API 失败时抛出 ApiException
    - 测试 JSON 解析失败时抛出 OcrException
    - 测试现有 recognize() 和 recognizeWithPrompt() 行为不受影响（向后兼容）
    - **属性 13：recognizeAs 结果完整性**
    - **属性 14：向后兼容性**
    - **验证：需求 17.5、17.6、17.7、17.8**

- [ ] 7. 为各证件类型编写单元测试
  - [ ] 7.1 为 OcrTypeInterface 实现类编写通用契约测试
    - 创建 `tests/Unit/OcrType/OcrTypeContractTest.php`
    - 使用 PHPUnit data provider 遍历全部 8 种类型：`FrontIdCard`、`BackIdCard`、`FrontLicense`、`BackLicense`、`Certificate`、`FrontDrivingLicense`、`BackDrivingLicense`、`CarInvoice`
    - 验证每个类型的 `getSystemPrompt()`、`getUserPrompt()`、`getTypeName()` 均返回非空字符串
    - **属性 11：接口实现完整性**
    - **验证：需求 16.5**

  - [ ]* 7.2 编写类型标识符唯一性属性测试
    - 在 `tests/Unit/OcrType/OcrTypeContractTest.php` 中新增测试方法
    - 收集全部 8 种类型的 `getTypeName()` 返回值，断言无重复
    - **属性 12：类型标识符唯一性**
    - **验证：需求 16.6**

  - [ ]* 7.3 为 AbstractOcrType 默认 getSystemPrompt() 编写单元测试
    - 创建 `tests/Unit/OcrType/AbstractOcrTypeTest.php`
    - 使用匿名子类验证默认 `getSystemPrompt()` 返回非空字符串且包含关键角色描述词
    - 验证子类覆盖 `getSystemPrompt()` 后，子类实现优先于父类默认实现
    - **验证：需求 19.3、19.4、19.5**

  - [ ]* 7.4 为各具体类型编写独立单元测试
    - 创建 `tests/Unit/OcrType/FrontIdCardTest.php`、`BackIdCardTest.php`、`FrontLicenseTest.php`、`BackLicenseTest.php`、`CertificateTest.php`、`FrontDrivingLicenseTest.php`、`BackDrivingLicenseTest.php`、`CarInvoiceTest.php`
    - 每个测试文件验证：`getTypeName()` 返回正确的 camelCase 标识符；`getUserPrompt()` 包含该证件类型所有必填字段名；`getSystemPrompt()` 返回非空字符串
    - **验证：需求 20–27 各类型的 .1、.2、.4 条款**

- [ ] 8. 检查点 — 确认所有测试通过
  - 运行 `./vendor/bin/phpunit tests/Unit/` 确认全部单元测试通过
  - 如有失败，修复后再继续

- [ ] 9. 创建使用示例文件
  - 创建 `examples/ocr_types.php`
  - 示例一：使用 `FrontIdCard` 识别身份证正面，访问 `name`、`id_number` 字段
  - 示例二：使用 `FrontLicense` 识别行驶证正页，访问 `plate_number`、`vin` 字段
  - 示例三：使用 `CarInvoice` 识别购车发票，访问 `invoice_number`、`price_with_tax` 字段
  - 示例四：异常处理（捕获 `ApiException` 和 `OcrException`）
  - 示例五：展示现有 `recognize()` 和 `recognizeWithPrompt()` 方法保持不变（向后兼容）
  - 文件顶部添加 `require 'vendor/autoload.php'` 和必要的 `use` 语句
  - _需求：17.8_

- [ ] 10. 最终检查点 — 确认所有测试通过，代码完整
  - 运行 `./vendor/bin/phpunit tests/Unit/` 确认全部单元测试通过
  - 确认 `src/OcrType/` 目录包含全部 10 个文件（接口 + 抽象基类 + 8 个具体类）
  - 确认 `src/Prompt/PromptBuilder.php` 已新增 `buildWithSystem()` 方法
  - 确认 `src/Client.php` 已新增 `recognizeAs()` 方法
  - 如有问题，请向用户反馈

## 备注

- 标有 `*` 的子任务为可选测试任务，可跳过以加快 MVP 交付
- 每个任务均引用了具体的需求条款，便于追溯
- 属性测试（属性 11–16）验证业务类型体系的核心正确性约束
- 现有代码（`recognize()`、`recognizeWithPrompt()`、`build()` 等）不得修改，仅允许新增

# 需求文档：OCR 业务识别器体系（ocr-recognizers）

## 简介

本模块是 `qwen/image-ocr` PHP SDK 的业务类型识别器子系统，在基础 SDK（ocr-sdk）之上引入按证件类型分类的识别器对象体系。调用方只需传入对应的证件类型对象，即可获得针对该证件优化的结构化 JSON 输出，无需手写 Prompt。

核心扩展包括：`OcrTypeInterface` 接口、`AbstractOcrType` 抽象基类、8 种内置证件类型类、`PromptBuilder::buildWithSystem()` 新方法、`Client::recognizeAs()` 新方法。所有现有公开方法保持向后兼容。

---

## 术语表

- **OcrTypeInterface**：证件类型接口，定义 `getSystemPrompt()`、`getUserPrompt()`、`getTypeName()` 三个方法
- **AbstractOcrType**：抽象基类，提供默认 system prompt，子类实现差异化方法
- **OcrType 实例**：实现了 OcrTypeInterface 的具体证件类型对象（如 `FrontIdCard`、`CarInvoice`）
- **typeName**：证件类型标识符，camelCase 格式（如 `frontIdCard`、`carInvoice`）
- **systemPrompt**：role:system 消息内容，告知模型当前识别的证件类型和角色定位
- **userPrompt**：role:user 消息中的文本指令，包含字段提取指令和 JSON 输出格式要求
- **buildWithSystem**：PromptBuilder 新增方法，支持在 messages 首位插入 system 消息
- **recognizeAs**：Client 新增方法，接收 OcrType 实例并执行针对性识别
- **Client**：OCR SDK 主入口类（继承自 ocr-sdk）
- **PromptBuilder**：Prompt 构建器（继承自 ocr-sdk）
- **OcrResult**：结果封装类（继承自 ocr-sdk）
- **DashScope_API**：阿里云通义千问 API 服务端点
- **Messages**：OpenAI 兼容格式的消息数组

---

## 需求

### 需求 1：OcrTypeInterface 接口定义

**用户故事**：作为开发者，我希望所有业务类型对象实现统一接口，以便通过多态方式传入 `recognizeAs()` 方法，无需关心具体证件类型的实现细节。

#### 验收标准

1. THE OcrTypeInterface SHALL 位于 `src/OcrType/OcrTypeInterface.php`，命名空间为 `Qwen\ImageOcr\OcrType`
2. THE OcrTypeInterface SHALL 声明 `getSystemPrompt(): string` 方法，返回系统提示词
3. THE OcrTypeInterface SHALL 声明 `getUserPrompt(): string` 方法，返回用户提示词（包含字段提取指令和 JSON 格式要求）
4. THE OcrTypeInterface SHALL 声明 `getTypeName(): string` 方法，返回证件类型标识符（camelCase）
5. WHEN 任意类实现 OcrTypeInterface THEN THE 三个方法 SHALL 均返回非空字符串
6. WHEN 比较所有 8 种内置证件类型的 getTypeName() 返回值 THEN THE 返回值 SHALL 互不相同

---

### 需求 2：AbstractOcrType 抽象基类

**用户故事**：作为开发者，我希望有一个抽象基类提供公共逻辑，以便各证件类型子类只需实现差异化的提示词和类型标识符，减少重复代码。

#### 验收标准

1. THE AbstractOcrType SHALL 位于 `src/OcrType/AbstractOcrType.php`，命名空间为 `Qwen\ImageOcr\OcrType`
2. THE AbstractOcrType SHALL 实现 OcrTypeInterface
3. THE AbstractOcrType SHALL 提供默认 `getSystemPrompt()` 实现，返回通用证件 OCR 助手角色描述（非空字符串）
4. WHEN 子类未覆盖 getSystemPrompt() THEN THE 子类 SHALL 继承 AbstractOcrType 的默认实现
5. WHEN 子类覆盖 getSystemPrompt() THEN THE 子类的实现 SHALL 优先于父类默认实现
6. THE AbstractOcrType SHALL 将 getUserPrompt() 和 getTypeName() 声明为抽象方法，强制子类实现

---

### 需求 3：PromptBuilder 扩展（buildWithSystem）

**用户故事**：作为开发者，我希望 PromptBuilder 支持构建带 system message 的 messages 数组，以便业务类型对象能够通过系统提示词引导模型的识别行为。

#### 验收标准

1. THE PromptBuilder SHALL 新增 `buildWithSystem(string $imageUrl, string $systemPrompt, string $userPrompt): array` 公开方法
2. WHEN systemPrompt 非空 THEN THE buildWithSystem() 返回的数组 SHALL 以 `role: system` 消息作为第一个元素，其 content 为 systemPrompt 字符串
3. WHEN systemPrompt 为空字符串 THEN THE buildWithSystem() 返回的数组 SHALL 不包含 `role: system` 元素，仅包含 `role: user` 元素
4. WHEN 调用 buildWithSystem() THEN THE 返回数组中 `role: user` 消息的 content SHALL 包含一个 `type: image_url` 元素（url 为 imageUrl）和一个 `type: text` 元素（text 为 userPrompt）
5. WHEN 调用 buildWithSystem() THEN THE 现有 build() 方法 SHALL 行为保持不变（向后兼容）

---

### 需求 4：Client::recognizeAs() 方法

**用户故事**：作为开发者，我希望能够通过传入业务类型对象来识别特定证件，以便获得针对该证件类型优化的结构化输出，而无需手动编写 Prompt。

#### 验收标准

1. THE Client SHALL 新增 `recognizeAs(string $imageUrl, OcrTypeInterface $type): OcrResult` 公开方法
2. WHEN 调用 recognizeAs() THEN THE Client SHALL 调用 `type->getSystemPrompt()` 和 `type->getUserPrompt()` 获取提示词
3. WHEN 调用 recognizeAs() THEN THE Client SHALL 使用 `PromptBuilder::buildWithSystem()` 构建包含 system message 的 messages 数组
4. WHEN 调用 recognizeAs() THEN THE Client SHALL 执行与 recognize() 相同的 API 调用、内容提取和 JSON 解析流程
5. WHEN recognizeAs() 成功 THEN THE 返回值 SHALL 为 OcrResult 实例，getData() 返回非空数组
6. WHEN recognizeAs() 的 API 请求失败 THEN THE Client SHALL 抛出 ApiException
7. WHEN recognizeAs() 的 JSON 解析失败 THEN THE Client SHALL 抛出 OcrException
8. WHEN recognizeAs() 被引入后 THEN THE 现有 recognize() 和 recognizeWithPrompt() 方法 SHALL 行为保持不变（向后兼容）

---

### 需求 5：FrontIdCard — 身份证正面

**用户故事**：作为开发者，我希望使用 `FrontIdCard` 类型对象识别身份证正面，以便获得包含姓名、性别、民族、出生日期、住址、公民身份号码的结构化 JSON。

#### 验收标准

1. THE FrontIdCard SHALL 位于 `src/OcrType/FrontIdCard.php`，继承 AbstractOcrType
2. THE FrontIdCard::getTypeName() SHALL 返回 `"frontIdCard"`
3. WHEN 使用 FrontIdCard 识别身份证正面图片 THEN THE 模型输出 SHALL 包含以下字段：`name`、`gender`、`ethnicity`、`birth_date`、`address`、`id_number`
4. THE FrontIdCard::getUserPrompt() SHALL 要求模型以 JSON 格式输出上述字段，不含额外说明

---

### 需求 6：BackIdCard — 身份证背面

**用户故事**：作为开发者，我希望使用 `BackIdCard` 类型对象识别身份证背面，以便获得包含签发机关和有效期限的结构化 JSON。

#### 验收标准

1. THE BackIdCard SHALL 位于 `src/OcrType/BackIdCard.php`，继承 AbstractOcrType
2. THE BackIdCard::getTypeName() SHALL 返回 `"backIdCard"`
3. WHEN 使用 BackIdCard 识别身份证背面图片 THEN THE 模型输出 SHALL 包含以下字段：`issuing_authority`、`valid_period`
4. THE BackIdCard::getUserPrompt() SHALL 要求模型以 JSON 格式输出上述字段，不含额外说明

---

### 需求 7：FrontLicense — 行驶证正页

**用户故事**：作为开发者，我希望使用 `FrontLicense` 类型对象识别行驶证正页，以便获得包含号牌号码、车辆类型、所有人等完整字段的结构化 JSON。

#### 验收标准

1. THE FrontLicense SHALL 位于 `src/OcrType/FrontLicense.php`，继承 AbstractOcrType
2. THE FrontLicense::getTypeName() SHALL 返回 `"frontLicense"`
3. WHEN 使用 FrontLicense 识别行驶证正页图片 THEN THE 模型输出 SHALL 包含以下字段：`plate_number`、`vehicle_type`、`owner`、`address`、`brand_model`、`vin`、`engine_number`、`registration_date`、`issue_date`
4. THE FrontLicense::getUserPrompt() SHALL 要求模型以 JSON 格式输出上述字段，不含额外说明

---

### 需求 8：BackLicense — 行驶证副页

**用户故事**：作为开发者，我希望使用 `BackLicense` 类型对象识别行驶证副页，以便获得包含核定载人数、质量参数、外廓尺寸和检验记录的结构化 JSON。

#### 验收标准

1. THE BackLicense SHALL 位于 `src/OcrType/BackLicense.php`，继承 AbstractOcrType
2. THE BackLicense::getTypeName() SHALL 返回 `"backLicense"`
3. WHEN 使用 BackLicense 识别行驶证副页图片 THEN THE 模型输出 SHALL 包含以下字段：`approved_passengers`、`gross_weight`、`curb_weight`、`approved_load`、`overall_dimensions`、`inspection_records`
4. THE BackLicense::getUserPrompt() SHALL 要求模型以 JSON 格式输出上述字段，不含额外说明

---

### 需求 9：Certificate — 车辆合格证

**用户故事**：作为开发者，我希望使用 `Certificate` 类型对象识别车辆合格证，以便获得包含整车型号、发动机信息、车架号、出厂日期和制造厂名称等字段的结构化 JSON。

#### 验收标准

1. THE Certificate SHALL 位于 `src/OcrType/Certificate.php`，继承 AbstractOcrType
2. THE Certificate::getTypeName() SHALL 返回 `"certificate"`
3. WHEN 使用 Certificate 识别车辆合格证图片 THEN THE 模型输出 SHALL 包含以下字段：`vehicle_model`、`engine_model`、`engine_number`、`vin`、`production_date`、`manufacturer`
4. THE Certificate::getUserPrompt() SHALL 要求模型以 JSON 格式输出上述字段（含可选字段 `axle_load`、`tire_size`、`wheelbase`、`front_track`、`rear_track`），不含额外说明

---

### 需求 10：FrontDrivingLicense — 驾驶证正面

**用户故事**：作为开发者，我希望使用 `FrontDrivingLicense` 类型对象识别驾驶证正面，以便获得包含姓名、性别、国籍、出生日期、住址、证号、初次领证日期、准驾车型和有效期限的结构化 JSON。

#### 验收标准

1. THE FrontDrivingLicense SHALL 位于 `src/OcrType/FrontDrivingLicense.php`，继承 AbstractOcrType
2. THE FrontDrivingLicense::getTypeName() SHALL 返回 `"frontDrivingLicense"`
3. WHEN 使用 FrontDrivingLicense 识别驾驶证正面图片 THEN THE 模型输出 SHALL 包含以下字段：`name`、`gender`、`nationality`、`birth_date`、`address`、`license_number`、`initial_issue_date`、`vehicle_class`、`valid_period`
4. THE FrontDrivingLicense::getUserPrompt() SHALL 要求模型以 JSON 格式输出上述字段，不含额外说明

---

### 需求 11：BackDrivingLicense — 驾驶证背面

**用户故事**：作为开发者，我希望使用 `BackDrivingLicense` 类型对象识别驾驶证背面，以便获得包含档案编号和违章记录的结构化 JSON。

#### 验收标准

1. THE BackDrivingLicense SHALL 位于 `src/OcrType/BackDrivingLicense.php`，继承 AbstractOcrType
2. THE BackDrivingLicense::getTypeName() SHALL 返回 `"backDrivingLicense"`
3. WHEN 使用 BackDrivingLicense 识别驾驶证背面图片 THEN THE 模型输出 SHALL 包含以下字段：`archive_number`、`records`
4. THE BackDrivingLicense::getUserPrompt() SHALL 要求模型以 JSON 格式输出上述字段，不含额外说明

---

### 需求 12：CarInvoice — 购车发票

**用户故事**：作为开发者，我希望使用 `CarInvoice` 类型对象识别购车发票，以便获得包含发票代码、发票号码、开票日期、购买方信息、车辆信息、价税信息和销售方信息的完整结构化 JSON。

#### 验收标准

1. THE CarInvoice SHALL 位于 `src/OcrType/CarInvoice.php`，继承 AbstractOcrType
2. THE CarInvoice::getTypeName() SHALL 返回 `"carInvoice"`
3. WHEN 使用 CarInvoice 识别购车发票图片 THEN THE 模型输出 SHALL 包含以下字段：`invoice_code`、`invoice_number`、`invoice_date`、`buyer_name`、`buyer_tax_id`、`vehicle_type`、`brand_model`、`origin`、`certificate_number`、`engine_number`、`vin`、`price_with_tax`、`tax_rate`、`tax_amount`、`price_without_tax`、`seller_name`、`seller_tax_id`
4. THE CarInvoice::getUserPrompt() SHALL 要求模型以 JSON 格式输出上述字段（含可选字段 `import_certificate_number`、`inspection_number`、`seller_address_phone`、`seller_bank_account`），不含额外说明

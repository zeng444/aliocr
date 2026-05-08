# 需求文档：OCR SDK（qwen/image-ocr）

## 简介

`qwen/image-ocr` 是一个基于 PHP 7.2+ 的 Composer 库，通过调用通义千问视觉大模型（qwen-vl-plus）对图片进行文字识别，并将识别结果解析为标准 JSON 结构化数据。本文档定义了该库的功能需求和验收标准。

## 术语表

- **Client**：OCR SDK 的主入口类，协调各组件完成识别流程
- **Config**：配置管理类，存储 API Key、端点 URL、模型名称等配置项
- **PromptBuilder**：Prompt 构建器，生成符合 OpenAI 格式的 messages 数组
- **JsonParser**：JSON 解析器，从模型返回文本中提取并解析 JSON
- **OcrResult**：结果封装类，提供多种方式访问识别结果
- **DashScope_API**：阿里云通义千问 API 服务端点
- **ImageUrl**：图片 URL 或 base64 data URI 字符串
- **Messages**：OpenAI 兼容格式的消息数组
- **RawText**：模型返回的原始文本内容
- **StructuredData**：解析后的 PHP 数组结构

---

## 需求

### 需求 1：客户端初始化

**用户故事**：作为开发者，我希望能够使用 API Key 初始化 OCR 客户端，以便快速开始使用识别功能。

#### 验收标准

1. WHEN 开发者提供有效的 API Key 字符串 THEN THE Client SHALL 成功创建实例
2. WHEN 开发者提供 Config 对象 THEN THE Client SHALL 使用该配置创建实例
3. WHEN 开发者提供空字符串作为 API Key THEN THE Config SHALL 抛出 InvalidArgumentException
4. WHEN 开发者在初始化时提供可选配置项（base_url、model、timeout）THEN THE Client SHALL 使用这些配置覆盖默认值

---

### 需求 2：配置管理

**用户故事**：作为开发者，我希望能够自定义 API 端点、模型和超时时间，以便适应不同的使用场景。

#### 验收标准

1. THE Config SHALL 提供默认 base_url 为 `https://dashscope.aliyuncs.com/compatible-mode/v1`
2. THE Config SHALL 提供默认 model 为 `qwen-vl-plus`
3. THE Config SHALL 提供默认 timeout 为 60 秒
4. WHEN base_url 配置包含尾部斜杠 THEN THE Config SHALL 移除尾部斜杠后存储
5. WHEN base_url 配置不包含尾部斜杠 THEN THE Config SHALL 保持原样存储
6. THE Config SHALL 提供 getApiKey()、getBaseUrl()、getModel()、getTimeout() 方法访问配置项

---

### 需求 3：图片识别（默认 Prompt）

**用户故事**：作为开发者，我希望能够使用默认 Prompt 识别图片中的文字，以便快速获得结构化的识别结果。

#### 验收标准

1. WHEN 开发者调用 recognize() 并提供有效的 ImageUrl THEN THE Client SHALL 返回 OcrResult 实例
2. WHEN 调用 recognize() THEN THE Client SHALL 使用 PromptBuilder 构建 Messages
3. WHEN 调用 recognize() THEN THE Client SHALL 向 DashScope_API 发送 POST 请求到 `/chat/completions` 端点
4. WHEN 调用 recognize() THEN THE Client SHALL 在请求头中包含 `Authorization: Bearer <apiKey>`
5. WHEN 调用 recognize() THEN THE Client SHALL 在请求体中包含 model 和 messages 字段
6. WHEN DashScope_API 返回成功响应 THEN THE Client SHALL 从 `choices[0].message.content` 提取 RawText
7. WHEN 提取到 RawText THEN THE Client SHALL 使用 JsonParser 解析为 StructuredData
8. WHEN 解析成功 THEN THE Client SHALL 创建包含 RawText、StructuredData 和原始响应的 OcrResult

---

### 需求 4：图片识别（自定义 Prompt）

**用户故事**：作为开发者，我希望能够使用自定义指令识别图片，以便针对特定场景（如发票、表格）优化识别效果。

#### 验收标准

1. WHEN 开发者调用 recognizeWithPrompt() 并提供 ImageUrl 和自定义指令 THEN THE Client SHALL 使用该指令构建 Messages
2. WHEN 使用自定义指令 THEN THE Client SHALL 创建新的 PromptBuilder 实例并设置该指令
3. WHEN 使用自定义指令 THEN THE Client SHALL 执行与 recognize() 相同的 API 调用和解析流程

---

### 需求 5：Prompt 构建

**用户故事**：作为开发者，我希望 Prompt 构建器能够生成符合 OpenAI 格式的消息数组，以便与 DashScope API 兼容。

#### 验收标准

1. WHEN PromptBuilder 构建 Messages THEN THE Messages SHALL 包含一个 role 为 "user" 的元素
2. WHEN PromptBuilder 构建 Messages THEN THE content 数组 SHALL 包含一个 type 为 "image_url" 的元素
3. WHEN PromptBuilder 构建 Messages THEN THE image_url 元素 SHALL 包含 url 字段，值为提供的 ImageUrl
4. WHEN PromptBuilder 构建 Messages THEN THE content 数组 SHALL 包含一个 type 为 "text" 的元素
5. WHEN PromptBuilder 构建 Messages THEN THE text 元素 SHALL 包含 text 字段，值为指令文本
6. WHEN PromptBuilder 使用默认指令 THEN THE 指令 SHALL 要求模型提取全部文字、分析语义结构、仅输出 JSON
7. THE PromptBuilder SHALL 提供 setInstruction() 方法替换指令文本
8. THE PromptBuilder SHALL 提供 getInstruction() 方法获取当前指令文本

---

### 需求 6：JSON 解析

**用户故事**：作为开发者，我希望解析器能够处理多种 JSON 格式，以便兼容模型的不同输出风格。

#### 验收标准

1. WHEN JsonParser 接收纯 JSON 字符串 THEN THE JsonParser SHALL 直接解析并返回 PHP 数组
2. WHEN JsonParser 接收 Markdown 代码块格式（\`\`\`json ... \`\`\`）THEN THE JsonParser SHALL 提取代码块内容后解析
3. WHEN JsonParser 接收 Markdown 代码块格式（\`\`\` ... \`\`\`，不带语言标记）THEN THE JsonParser SHALL 提取代码块内容后解析
4. WHEN JsonParser 接收的文本包含前后空白字符 THEN THE JsonParser SHALL 先执行 trim 操作
5. WHEN JsonParser 无法解析为有效 JSON THEN THE JsonParser SHALL 抛出 OcrException
6. WHEN 抛出 OcrException THEN THE 异常消息 SHALL 包含 json_last_error_msg() 和原始文本

---

### 需求 7：结果封装

**用户故事**：作为开发者，我希望能够以多种方式访问识别结果，以便满足不同的使用需求。

#### 验收标准

1. THE OcrResult SHALL 提供 getData() 方法返回解析后的 StructuredData
2. THE OcrResult SHALL 提供 getRawText() 方法返回模型的原始输出文本
3. THE OcrResult SHALL 提供 getRawResponse() 方法返回完整的 API 响应数组
4. THE OcrResult SHALL 提供 toJson() 方法将 StructuredData 序列化为 JSON 字符串
5. WHEN 调用 toJson() 且未指定 flags THEN THE OcrResult SHALL 使用 JSON_UNESCAPED_UNICODE 和 JSON_PRETTY_PRINT 标志
6. THE OcrResult SHALL 提供 get(key, default) 方法快捷访问 StructuredData 的顶层字段
7. WHEN 使用 get() 访问不存在的键 THEN THE OcrResult SHALL 返回提供的默认值

---

### 需求 8：API 错误处理

**用户故事**：作为开发者，我希望能够捕获并处理 API 请求错误，以便实现重试或降级逻辑。

#### 验收标准

1. WHEN HTTP 请求失败（网络错误、超时、DNS 解析失败）THEN THE Client SHALL 抛出 ApiException
2. WHEN HTTP 响应状态码为 4xx 或 5xx THEN THE Client SHALL 抛出 ApiException
3. WHEN 抛出 ApiException THEN THE 异常 SHALL 包含 statusCode 属性（网络错误时为 0）
4. WHEN 抛出 ApiException THEN THE 异常 SHALL 包含 responseBody 属性（包含原始响应体）
5. WHEN API 响应不是有效 JSON THEN THE Client SHALL 抛出 ApiException
6. WHEN API 响应缺少 `choices[0].message.content` 字段 THEN THE Client SHALL 抛出 ApiException
7. WHEN 响应缺少 content 字段且包含 error 字段 THEN THE 异常消息 SHALL 包含 `error.message` 内容

---

### 需求 9：异常体系

**用户故事**：作为开发者，我希望能够通过统一的异常类型捕获所有 OCR 相关错误，以便简化错误处理逻辑。

#### 验收标准

1. THE OcrException SHALL 继承自 RuntimeException
2. THE ApiException SHALL 继承自 OcrException
3. WHEN 捕获 OcrException THEN THE 开发者 SHALL 能够处理所有库抛出的异常
4. THE ApiException SHALL 提供 getStatusCode() 方法返回 HTTP 状态码
5. THE ApiException SHALL 提供 getResponseBody() 方法返回原始响应体

---

### 需求 10：HTTP 客户端配置

**用户故事**：作为开发者，我希望 HTTP 客户端能够自动配置合理的超时和错误处理，以便应对网络波动和大模型推理延迟。

#### 验收标准

1. WHEN Client 创建 HTTP 客户端 THEN THE 客户端 SHALL 使用 Config 中的 timeout 值作为请求超时
2. WHEN Client 创建 HTTP 客户端 THEN THE 客户端 SHALL 使用 10 秒作为连接超时
3. WHEN Client 创建 HTTP 客户端 THEN THE 客户端 SHALL 启用 http_errors 选项（自动抛出 HTTP 错误异常）
4. THE Client SHALL 提供 setHttpClient() 方法替换默认 HTTP 客户端（用于测试或代理场景）

---

### 需求 11：高级定制

**用户故事**：作为高级开发者，我希望能够替换默认的 PromptBuilder 和 HttpClient，以便实现更复杂的定制需求。

#### 验收标准

1. THE Client SHALL 提供 setPromptBuilder() 方法替换默认 PromptBuilder
2. WHEN 调用 setPromptBuilder() THEN THE Client SHALL 在后续 recognize() 调用中使用新的 PromptBuilder
3. THE Client SHALL 提供 setHttpClient() 方法替换默认 HttpClient
4. WHEN 调用 setHttpClient() THEN THE Client SHALL 在后续 API 调用中使用新的 HttpClient
5. WHEN 调用 setPromptBuilder() 或 setHttpClient() THEN THE 方法 SHALL 返回 Client 实例本身（支持链式调用）

---

### 需求 12：输入格式支持

**用户故事**：作为开发者，我希望能够使用 URL 或 base64 两种方式提供图片，以便适应不同的图片来源。

#### 验收标准

1. WHEN ImageUrl 为 HTTP/HTTPS URL THEN THE Client SHALL 将其传递给 DashScope_API
2. WHEN ImageUrl 为 base64 data URI（格式：`data:image/jpeg;base64,...`）THEN THE Client SHALL 将其传递给 DashScope_API
3. THE Client SHALL 不对 ImageUrl 进行格式验证（由 DashScope_API 负责验证）

---

### 需求 13：默认输出结构

**用户故事**：作为开发者，我希望默认 Prompt 能够生成包含 texts、structured 和 summary 字段的 JSON，以便满足常见的 OCR 使用场景。

#### 验收标准

1. WHEN 使用默认 Prompt THEN THE 模型输出 SHALL 包含 `texts` 字段（字符串数组）
2. WHEN 使用默认 Prompt THEN THE 模型输出 SHALL 包含 `structured` 字段（对象）
3. WHEN 使用默认 Prompt THEN THE `structured` 对象 SHALL 可能包含 title、body、tables、key_values 等子字段
4. WHEN 使用默认 Prompt THEN THE 模型输出 SHALL 包含 `summary` 字段（字符串）
5. WHEN 使用自定义 Prompt THEN THE 输出结构 SHALL 由开发者自行定义，不受默认结构约束

---

### 需求 14：安全性

**用户故事**：作为开发者，我希望 SDK 能够安全地处理 API Key 和敏感数据，以便保护用户隐私。

#### 验收标准

1. THE Config SHALL 仅在内存中存储 API Key，不写入日志或文件
2. WHEN 发送 API 请求 THEN THE Client SHALL 通过 `Authorization: Bearer` 头传输 API Key
3. THE Client SHALL 使用 HTTPS 协议与 DashScope_API 通信
4. WHEN GuzzleHTTP 发送 HTTPS 请求 THEN THE 客户端 SHALL 验证 SSL 证书（默认行为）

---

### 需求 15：性能要求

**用户故事**：作为开发者，我希望 SDK 能够高效地处理请求，以便支持生产环境使用。

#### 验收标准

1. WHEN 使用同一 Client 实例多次调用 recognize() THEN THE GuzzleHTTP SHALL 复用 TCP 连接（keep-alive）
2. WHEN 解析 JSON THEN THE JsonParser SHALL 使用 PHP 原生 json_decode 函数
3. WHEN 请求超时 THEN THE Client SHALL 在 timeout 秒后抛出异常（默认 60 秒）
4. WHEN 连接超时 THEN THE Client SHALL 在 10 秒后抛出异常


---

### 需求 16：OcrTypeInterface 接口定义

**用户故事**：作为开发者，我希望所有业务类型对象实现统一接口，以便通过多态方式传入 `recognizeAs()` 方法，无需关心具体证件类型的实现细节。

#### 验收标准

1. WHEN 开发者引入 `OcrTypeInterface` THEN THE 接口 SHALL 位于 `src/OcrType/OcrTypeInterface.php`，命名空间为 `Qwen\ImageOcr\OcrType`
2. THE OcrTypeInterface SHALL 声明 `getSystemPrompt(): string` 方法，返回系统提示词
3. THE OcrTypeInterface SHALL 声明 `getUserPrompt(): string` 方法，返回用户提示词（包含字段提取指令和 JSON 格式要求）
4. THE OcrTypeInterface SHALL 声明 `getTypeName(): string` 方法，返回证件类型标识符（camelCase，如 `frontIdCard`）
5. WHEN 任意类实现 OcrTypeInterface THEN THE 三个方法 SHALL 均返回非空字符串
6. WHEN 比较所有 8 种内置证件类型的 getTypeName() 返回值 THEN THE 返回值 SHALL 互不相同

---

### 需求 17：Client.recognizeAs() 方法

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

### 需求 18：PromptBuilder 扩展（buildWithSystem）

**用户故事**：作为开发者，我希望 PromptBuilder 支持构建带 system message 的 messages 数组，以便业务类型对象能够通过系统提示词引导模型的识别行为。

#### 验收标准

1. THE PromptBuilder SHALL 新增 `buildWithSystem(string $imageUrl, string $systemPrompt, string $userPrompt): array` 公开方法
2. WHEN systemPrompt 非空 THEN THE buildWithSystem() 返回的数组 SHALL 以 `role: system` 消息作为第一个元素，其 content 为 systemPrompt 字符串
3. WHEN systemPrompt 为空字符串 THEN THE buildWithSystem() 返回的数组 SHALL 不包含 `role: system` 元素，仅包含 `role: user` 元素
4. WHEN 调用 buildWithSystem() THEN THE 返回数组中 `role: user` 消息的 content SHALL 包含一个 `type: image_url` 元素（url 为 imageUrl）和一个 `type: text` 元素（text 为 userPrompt）
5. WHEN 调用 buildWithSystem() THEN THE 现有 build() 方法 SHALL 行为保持不变（向后兼容）

---

### 需求 19：AbstractOcrType 抽象基类

**用户故事**：作为开发者，我希望有一个抽象基类提供公共逻辑，以便各证件类型子类只需实现差异化的提示词和类型标识符，减少重复代码。

#### 验收标准

1. THE AbstractOcrType SHALL 位于 `src/OcrType/AbstractOcrType.php`，命名空间为 `Qwen\ImageOcr\OcrType`
2. THE AbstractOcrType SHALL 实现 OcrTypeInterface
3. THE AbstractOcrType SHALL 提供默认 `getSystemPrompt()` 实现，返回通用证件 OCR 助手角色描述
4. WHEN 子类未覆盖 getSystemPrompt() THEN THE 子类 SHALL 继承 AbstractOcrType 的默认实现
5. WHEN 子类覆盖 getSystemPrompt() THEN THE 子类的实现 SHALL 优先于父类默认实现

---

### 需求 20：FrontIdCard — 身份证正面

**用户故事**：作为开发者，我希望使用 `FrontIdCard` 类型对象识别身份证正面，以便获得包含姓名、性别、民族、出生日期、住址、公民身份号码的结构化 JSON。

#### 验收标准

1. THE FrontIdCard SHALL 位于 `src/OcrType/FrontIdCard.php`，实现 OcrTypeInterface
2. THE FrontIdCard::getTypeName() SHALL 返回 `"frontIdCard"`
3. WHEN 使用 FrontIdCard 识别身份证正面图片 THEN THE 模型输出 SHALL 包含以下字段：`name`、`gender`、`ethnicity`、`birth_date`、`address`、`id_number`
4. THE FrontIdCard::getUserPrompt() SHALL 要求模型以 JSON 格式输出上述字段，不含额外说明

---

### 需求 21：BackIdCard — 身份证背面

**用户故事**：作为开发者，我希望使用 `BackIdCard` 类型对象识别身份证背面，以便获得包含签发机关和有效期限的结构化 JSON。

#### 验收标准

1. THE BackIdCard SHALL 位于 `src/OcrType/BackIdCard.php`，实现 OcrTypeInterface
2. THE BackIdCard::getTypeName() SHALL 返回 `"backIdCard"`
3. WHEN 使用 BackIdCard 识别身份证背面图片 THEN THE 模型输出 SHALL 包含以下字段：`issuing_authority`、`valid_period`
4. THE BackIdCard::getUserPrompt() SHALL 要求模型以 JSON 格式输出上述字段，不含额外说明

---

### 需求 22：FrontLicense — 行驶证正页

**用户故事**：作为开发者，我希望使用 `FrontLicense` 类型对象识别行驶证正页，以便获得包含号牌号码、车辆类型、所有人等完整字段的结构化 JSON。

#### 验收标准

1. THE FrontLicense SHALL 位于 `src/OcrType/FrontLicense.php`，实现 OcrTypeInterface
2. THE FrontLicense::getTypeName() SHALL 返回 `"frontLicense"`
3. WHEN 使用 FrontLicense 识别行驶证正页图片 THEN THE 模型输出 SHALL 包含以下字段：`plate_number`、`vehicle_type`、`owner`、`address`、`brand_model`、`vin`、`engine_number`、`registration_date`、`issue_date`
4. THE FrontLicense::getUserPrompt() SHALL 要求模型以 JSON 格式输出上述字段，不含额外说明

---

### 需求 23：BackLicense — 行驶证副页

**用户故事**：作为开发者，我希望使用 `BackLicense` 类型对象识别行驶证副页，以便获得包含核定载人数、质量参数、外廓尺寸和检验记录的结构化 JSON。

#### 验收标准

1. THE BackLicense SHALL 位于 `src/OcrType/BackLicense.php`，实现 OcrTypeInterface
2. THE BackLicense::getTypeName() SHALL 返回 `"backLicense"`
3. WHEN 使用 BackLicense 识别行驶证副页图片 THEN THE 模型输出 SHALL 包含以下字段：`approved_passengers`、`gross_weight`、`curb_weight`、`approved_load`、`overall_dimensions`、`inspection_records`
4. THE BackLicense::getUserPrompt() SHALL 要求模型以 JSON 格式输出上述字段，不含额外说明

---

### 需求 24：Certificate — 车辆合格证

**用户故事**：作为开发者，我希望使用 `Certificate` 类型对象识别车辆合格证，以便获得包含整车型号、发动机信息、车架号、出厂日期和制造厂名称等字段的结构化 JSON。

#### 验收标准

1. THE Certificate SHALL 位于 `src/OcrType/Certificate.php`，实现 OcrTypeInterface
2. THE Certificate::getTypeName() SHALL 返回 `"certificate"`
3. WHEN 使用 Certificate 识别车辆合格证图片 THEN THE 模型输出 SHALL 包含以下字段：`vehicle_model`、`engine_model`、`engine_number`、`vin`、`production_date`、`manufacturer`
4. THE Certificate::getUserPrompt() SHALL 要求模型以 JSON 格式输出上述字段（含可选字段 `axle_load`、`tire_size`、`wheelbase`、`front_track`、`rear_track`），不含额外说明

---

### 需求 25：FrontDrivingLicense — 驾驶证正面

**用户故事**：作为开发者，我希望使用 `FrontDrivingLicense` 类型对象识别驾驶证正面，以便获得包含姓名、性别、国籍、出生日期、住址、证号、初次领证日期、准驾车型和有效期限的结构化 JSON。

#### 验收标准

1. THE FrontDrivingLicense SHALL 位于 `src/OcrType/FrontDrivingLicense.php`，实现 OcrTypeInterface
2. THE FrontDrivingLicense::getTypeName() SHALL 返回 `"frontDrivingLicense"`
3. WHEN 使用 FrontDrivingLicense 识别驾驶证正面图片 THEN THE 模型输出 SHALL 包含以下字段：`name`、`gender`、`nationality`、`birth_date`、`address`、`license_number`、`initial_issue_date`、`vehicle_class`、`valid_period`
4. THE FrontDrivingLicense::getUserPrompt() SHALL 要求模型以 JSON 格式输出上述字段，不含额外说明

---

### 需求 26：BackDrivingLicense — 驾驶证背面

**用户故事**：作为开发者，我希望使用 `BackDrivingLicense` 类型对象识别驾驶证背面，以便获得包含档案编号和违章记录的结构化 JSON。

#### 验收标准

1. THE BackDrivingLicense SHALL 位于 `src/OcrType/BackDrivingLicense.php`，实现 OcrTypeInterface
2. THE BackDrivingLicense::getTypeName() SHALL 返回 `"backDrivingLicense"`
3. WHEN 使用 BackDrivingLicense 识别驾驶证背面图片 THEN THE 模型输出 SHALL 包含以下字段：`archive_number`、`records`
4. THE BackDrivingLicense::getUserPrompt() SHALL 要求模型以 JSON 格式输出上述字段，不含额外说明

---

### 需求 27：CarInvoice — 购车发票

**用户故事**：作为开发者，我希望使用 `CarInvoice` 类型对象识别购车发票，以便获得包含发票代码、发票号码、开票日期、购买方信息、车辆信息、价税信息和销售方信息的完整结构化 JSON。

#### 验收标准

1. THE CarInvoice SHALL 位于 `src/OcrType/CarInvoice.php`，实现 OcrTypeInterface
2. THE CarInvoice::getTypeName() SHALL 返回 `"carInvoice"`
3. WHEN 使用 CarInvoice 识别购车发票图片 THEN THE 模型输出 SHALL 包含以下字段：`invoice_code`、`invoice_number`、`invoice_date`、`buyer_name`、`buyer_tax_id`、`vehicle_type`、`brand_model`、`origin`、`certificate_number`、`engine_number`、`vin`、`price_with_tax`、`tax_rate`、`tax_amount`、`price_without_tax`、`seller_name`、`seller_tax_id`
4. THE CarInvoice::getUserPrompt() SHALL 要求模型以 JSON 格式输出上述字段（含可选字段 `import_certificate_number`、`inspection_number`、`seller_address_phone`、`seller_bank_account`），不含额外说明

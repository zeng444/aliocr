# 设计文档：OCR 业务识别器体系（ocr-recognizers）

## 概述

本模块在 `qwen/image-ocr` 基础 SDK（ocr-sdk）之上，引入按证件类型分类的识别器对象体系。调用方只需传入对应的证件类型对象，即可获得针对该证件优化的结构化 JSON 输出，无需手写 Prompt。

核心扩展点共四处：`OcrTypeInterface`（已存在）、`AbstractOcrType`（已存在）、`PromptBuilder::buildWithSystem()`（新增）、`Client::recognizeAs()`（新增）。所有现有公开方法保持向后兼容。

---

## 架构

```mermaid
graph TD
    subgraph 调用方
        A[开发者代码]
    end

    subgraph Client
        B[Client::recognizeAs]
        C[Client::recognize]
        D[Client::recognizeWithPrompt]
    end

    subgraph PromptBuilder
        E[buildWithSystem]
        F[build]
    end

    subgraph OcrType 体系
        G[OcrTypeInterface]
        H[AbstractOcrType]
        I1[FrontIdCard]
        I2[BackIdCard]
        I3[FrontLicense]
        I4[BackLicense]
        I5[Certificate]
        I6[FrontDrivingLicense]
        I7[BackDrivingLicense]
        I8[CarInvoice]
    end

    subgraph 下游
        J[callApi]
        K[JsonParser]
        L[OcrResult]
    end

    A -->|new FrontIdCard| I1
    A -->|recognizeAs| B
    A -->|recognize| C
    A -->|recognizeWithPrompt| D

    B -->|getSystemPrompt / getUserPrompt| G
    B --> E
    C --> F
    D --> F

    G --> H
    H --> I1
    H --> I2
    H --> I3
    H --> I4
    H --> I5
    H --> I6
    H --> I7
    H --> I8

    E --> J
    F --> J
    J --> K
    K --> L
```

---

## 时序图

### recognizeAs() 调用流程

```mermaid
sequenceDiagram
    participant Dev as 开发者
    participant Client
    participant OcrType as OcrTypeInterface
    participant PB as PromptBuilder
    participant API as DashScope API
    participant Parser as JsonParser

    Dev->>Client: recognizeAs($imageUrl, $type)
    Client->>OcrType: getSystemPrompt()
    OcrType-->>Client: systemPrompt
    Client->>OcrType: getUserPrompt()
    OcrType-->>Client: userPrompt
    Client->>PB: buildWithSystem($imageUrl, $systemPrompt, $userPrompt)
    PB-->>Client: messages[]
    Client->>API: POST /chat/completions {messages}
    API-->>Client: response
    Client->>Parser: parse(content)
    Parser-->>Client: data[]
    Client-->>Dev: OcrResult
```

### buildWithSystem() 消息结构决策

```mermaid
sequenceDiagram
    participant Caller
    participant PB as PromptBuilder

    Caller->>PB: buildWithSystem($imageUrl, $systemPrompt, $userPrompt)
    alt systemPrompt 非空
        PB-->>Caller: [system_msg, user_msg]
    else systemPrompt 为空字符串
        PB-->>Caller: [user_msg]
    end
```

---

## 组件与接口

### OcrTypeInterface

**位置**：`src/OcrType/OcrTypeInterface.php`

**职责**：定义所有证件类型对象必须实现的三个方法，是 `recognizeAs()` 的参数类型约束。

```php
interface OcrTypeInterface
{
    public function getSystemPrompt(): string;
    public function getUserPrompt(): string;
    public function getTypeName(): string;
}
```

### AbstractOcrType

**位置**：`src/OcrType/AbstractOcrType.php`

**职责**：提供默认 system prompt，子类只需实现 `getUserPrompt()` 和 `getTypeName()`。

```php
abstract class AbstractOcrType implements OcrTypeInterface
{
    public function getSystemPrompt(): string
    {
        return '你是一个专业的证件 OCR 识别助手，擅长从图片中精确提取结构化信息。'
             . '请严格按照要求的 JSON 格式输出识别结果，不要包含任何额外说明或 Markdown 代码块标记。';
    }

    abstract public function getUserPrompt(): string;
    abstract public function getTypeName(): string;
}
```

### PromptBuilder::buildWithSystem()（新增）

**位置**：`src/Prompt/PromptBuilder.php`（在现有类中新增方法）

**职责**：构建包含可选 system message 的 messages 数组。

```php
public function buildWithSystem(
    string $imageUrl,
    string $systemPrompt,
    string $userPrompt
): array
```

**行为规则**：
- `$systemPrompt` 非空 → 返回 `[system_msg, user_msg]`
- `$systemPrompt` 为空字符串 → 返回 `[user_msg]`（降级，与 `build()` 等效）
- `user_msg.content` 始终包含 `type:image_url` 和 `type:text` 两个元素

**现有 `build()` 方法不受影响。**

### Client::recognizeAs()（新增）

**位置**：`src/Client.php`（在现有类中新增方法）

**职责**：接收证件类型对象，自动构建带 system message 的 messages，复用现有 `callApi()` 流程。

```php
public function recognizeAs(string $imageUrl, OcrTypeInterface $type): OcrResult
```

**实现逻辑**：

```pascal
PROCEDURE recognizeAs(imageUrl, type)
  INPUT: imageUrl: string, type: OcrTypeInterface
  OUTPUT: OcrResult

  BEGIN
    systemPrompt ← type.getSystemPrompt()
    userPrompt   ← type.getUserPrompt()
    messages     ← promptBuilder.buildWithSystem(imageUrl, systemPrompt, userPrompt)
    response     ← callApi(messages)
    rawText      ← extractContent(response)
    data         ← parser.parse(rawText)
    RETURN new OcrResult(rawText, data, response)
  END
END PROCEDURE
```

**现有 `recognize()` 和 `recognizeWithPrompt()` 方法不受影响。**

---

## 数据模型

### messages 数组结构（带 system message）

```json
[
  {
    "role": "system",
    "content": "<systemPrompt 字符串>"
  },
  {
    "role": "user",
    "content": [
      {
        "type": "image_url",
        "image_url": { "url": "<imageUrl>" }
      },
      {
        "type": "text",
        "text": "<userPrompt 字符串>"
      }
    ]
  }
]
```

### messages 数组结构（无 system message，降级）

```json
[
  {
    "role": "user",
    "content": [
      {
        "type": "image_url",
        "image_url": { "url": "<imageUrl>" }
      },
      {
        "type": "text",
        "text": "<userPrompt 字符串>"
      }
    ]
  }
]
```

---

## 8 种证件类型

### FrontIdCard — 身份证正面

**typeName**：`frontIdCard`  
**位置**：`src/OcrType/FrontIdCard.php`

**JSON 输出结构**：
```json
{
  "name": "姓名",
  "gender": "性别（男/女）",
  "ethnicity": "民族",
  "birth_date": "出生日期（YYYY-MM-DD）",
  "address": "住址",
  "id_number": "公民身份号码（18位）"
}
```

---

### BackIdCard — 身份证背面

**typeName**：`backIdCard`  
**位置**：`src/OcrType/BackIdCard.php`

**JSON 输出结构**：
```json
{
  "issuing_authority": "签发机关",
  "valid_period": "有效期限（如：2020.01.01-2030.01.01）"
}
```

---

### FrontLicense — 行驶证正页

**typeName**：`frontLicense`  
**位置**：`src/OcrType/FrontLicense.php`

**JSON 输出结构**：
```json
{
  "plate_number": "号牌号码",
  "vehicle_type": "车辆类型",
  "owner": "所有人",
  "address": "住址",
  "brand_model": "品牌型号",
  "vin": "车辆识别代号",
  "engine_number": "发动机号码",
  "registration_date": "注册日期（YYYY-MM-DD）",
  "issue_date": "发证日期（YYYY-MM-DD）"
}
```

---

### BackLicense — 行驶证副页

**typeName**：`backLicense`  
**位置**：`src/OcrType/BackLicense.php`

**JSON 输出结构**：
```json
{
  "approved_passengers": "核定载人数",
  "gross_weight": "总质量（kg）",
  "curb_weight": "整备质量（kg）",
  "approved_load": "核定载质量（kg）",
  "overall_dimensions": "外廓尺寸（长×宽×高，mm）",
  "inspection_records": ["检验记录1", "检验记录2"]
}
```

---

### Certificate — 车辆合格证

**typeName**：`certificate`  
**位置**：`src/OcrType/Certificate.php`

**JSON 输出结构**（必填 + 可选）：
```json
{
  "vehicle_model": "整车型号",
  "engine_model": "发动机型号",
  "engine_number": "发动机号",
  "vin": "车辆识别代号",
  "production_date": "出厂日期（YYYY-MM-DD）",
  "manufacturer": "制造厂名称",
  "axle_load": "轴荷（可选）",
  "tire_size": "轮胎规格（可选）",
  "wheelbase": "轴距（可选，mm）",
  "front_track": "前轮距（可选，mm）",
  "rear_track": "后轮距（可选，mm）"
}
```

---

### FrontDrivingLicense — 驾驶证正面

**typeName**：`frontDrivingLicense`  
**位置**：`src/OcrType/FrontDrivingLicense.php`

**JSON 输出结构**：
```json
{
  "name": "姓名",
  "gender": "性别（男/女）",
  "nationality": "国籍",
  "birth_date": "出生日期（YYYY-MM-DD）",
  "address": "住址",
  "license_number": "证号（18位）",
  "initial_issue_date": "初次领证日期（YYYY-MM-DD）",
  "vehicle_class": "准驾车型",
  "valid_period": "有效期限"
}
```

---

### BackDrivingLicense — 驾驶证背面

**typeName**：`backDrivingLicense`  
**位置**：`src/OcrType/BackDrivingLicense.php`

**JSON 输出结构**：
```json
{
  "archive_number": "档案编号",
  "records": ["记录1", "记录2"]
}
```

---

### CarInvoice — 购车发票

**typeName**：`carInvoice`  
**位置**：`src/OcrType/CarInvoice.php`

**JSON 输出结构**（必填 + 可选）：
```json
{
  "invoice_code": "发票代码",
  "invoice_number": "发票号码",
  "invoice_date": "开票日期（YYYY-MM-DD）",
  "buyer_name": "购买方名称",
  "buyer_tax_id": "购买方纳税人识别号",
  "vehicle_type": "车辆类型",
  "brand_model": "厂牌型号",
  "origin": "产地",
  "certificate_number": "合格证号",
  "engine_number": "发动机号码",
  "vin": "车辆识别代号",
  "price_with_tax": "含税价格（元）",
  "tax_rate": "税率（如：13%）",
  "tax_amount": "税额（元）",
  "price_without_tax": "不含税价格（元）",
  "seller_name": "销售方名称",
  "seller_tax_id": "销售方纳税人识别号",
  "import_certificate_number": "进口证明书号（可选）",
  "inspection_number": "商检单号（可选）",
  "seller_address_phone": "销售方地址电话（可选）",
  "seller_bank_account": "销售方开户行及账号（可选）"
}
```

---

## 使用示例

```php
use Qwen\ImageOcr\Client;
use Qwen\ImageOcr\OcrType\FrontIdCard;
use Qwen\ImageOcr\OcrType\CarInvoice;

$client = new Client('sk-xxxxxxxx');

// 识别身份证正面
$result = $client->recognizeAs('https://example.com/id_front.jpg', new FrontIdCard());
echo $result->get('name');       // 张三
echo $result->get('id_number');  // 110101199001011234

// 识别购车发票
$result = $client->recognizeAs('https://example.com/invoice.jpg', new CarInvoice());
echo $result->get('invoice_number');  // 12345678
echo $result->get('price_with_tax'); // 150000.00

// 旧方法不受影响（向后兼容）
$result = $client->recognize('https://example.com/image.jpg');
$result = $client->recognizeWithPrompt('https://example.com/image.jpg', '提取所有文字');
```

---

## 错误处理

| 场景 | 抛出异常 | 说明 |
|------|----------|------|
| API 请求失败（网络/超时/4xx/5xx） | `ApiException` | 继承自 OcrException |
| API 响应缺少 content 字段 | `ApiException` | 响应结构异常 |
| 模型输出无法解析为 JSON | `OcrException` | JsonParser 解析失败 |

---

## 测试策略

### 单元测试

- 每种证件类型：验证 `getTypeName()` 精确值、`getUserPrompt()` 包含所有要求字段名
- `PromptBuilder::buildWithSystem()`：验证 system message 插入逻辑、空 systemPrompt 降级
- `Client::recognizeAs()`：使用 mock HTTP 客户端验证调用链

### 属性测试

使用 [vimeo/psalm](https://psalm.dev/) 或 [phpunit](https://phpunit.de/) + 数据提供者实现属性测试。

---

## 正确性属性

*属性是在所有有效执行中都应成立的系统特征——即关于系统应做什么的形式化陈述。属性是人类可读规范与机器可验证正确性保证之间的桥梁。*

### 属性 1：接口方法完整性

*对所有* 8 种内置证件类型实例，调用 `getSystemPrompt()`、`getUserPrompt()`、`getTypeName()` 均应返回非空字符串。

**Validates: Requirements 1.4**

### 属性 2：类型标识符唯一性

*对所有* 8 种内置证件类型，`getTypeName()` 的返回值集合中不存在重复元素（集合大小等于类型数量）。

**Validates: Requirements 1.5**

### 属性 3：buildWithSystem 结构合规性

*对任意* 非空 `$systemPrompt` 字符串、任意 `$imageUrl` 字符串和任意 `$userPrompt` 字符串，`buildWithSystem()` 返回数组的第一个元素应满足 `role == "system"` 且 `content == $systemPrompt`，第二个元素应满足 `role == "user"` 且 `content` 包含 `type:image_url`（url 为 `$imageUrl`）和 `type:text`（text 为 `$userPrompt`）两个子元素。

**Validates: Requirements 3.2, 3.4**

### 属性 4：buildWithSystem 空 systemPrompt 降级

*对任意* `$imageUrl` 和 `$userPrompt`，当 `$systemPrompt` 为空字符串时，`buildWithSystem()` 返回数组不应包含 `role == "system"` 的元素，且仅包含一个 `role == "user"` 的元素。

**Validates: Requirements 3.3**

### 属性 5：build() 向后兼容性

*对任意* `$imageUrl`，`build()` 方法的返回结构应与引入 `buildWithSystem()` 前完全一致：仅包含一个 `role == "user"` 的元素，不含 `role == "system"` 元素。

**Validates: Requirements 3.5**

### 属性 6：recognize() 和 recognizeWithPrompt() 向后兼容性

*对任意* 图片 URL，`recognize()` 构建的 messages 不应包含 `role == "system"` 元素；*对任意* 图片 URL 和自定义指令，`recognizeWithPrompt()` 构建的 messages 不应包含 `role == "system"` 元素。

**Validates: Requirements 2.8**

### 属性 7：证件类型字段覆盖完整性

*对所有* 内置证件类型实例，`getUserPrompt()` 返回的字符串应包含该类型规范中定义的所有必填字段名（如 `name`、`id_number`、`plate_number` 等），确保模型能够识别并输出所有要求字段。

**Validates: Requirements 2.3, 2.4（各证件类型）**

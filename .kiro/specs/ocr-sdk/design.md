# 设计文档：OCR SDK（qwen/image-ocr）

## 概述

`qwen/image-ocr` 是一个基于 PHP 7.2+ 的 Composer 库，通过调用通义千问视觉大模型（qwen-vl-plus）对图片进行文字识别，并将识别结果解析为标准 JSON 结构化数据。库使用 GuzzleHTTP 作为底层 HTTP 客户端，接口兼容 OpenAI Chat Completions 格式，适合在 PHP 项目中快速集成 AI 驱动的 OCR 能力。

整体设计遵循单一职责原则，将配置管理、HTTP 通信、Prompt 构建、JSON 解析、结果封装各自独立为专属类，通过 `Client` 作为统一入口对外暴露简洁的 API。

---

## 架构

```mermaid
graph TD
    User["调用方（PHP 应用）"]
    Client["Client\n主入口"]
    Config["Config\n配置管理"]
    PromptBuilder["PromptBuilder\nPrompt 构建"]
    HttpClient["GuzzleHTTP\nHTTP 客户端"]
    DashScope["DashScope API\nhttps://dashscope.aliyuncs.com"]
    JsonParser["JsonParser\nJSON 解析"]
    OcrResult["OcrResult\n结果封装"]
    OcrException["OcrException\n通用异常"]
    ApiException["ApiException\nAPI 异常"]

    User -->|"new Client(apiKey)"| Client
    Client -->|"读取配置"| Config
    Client -->|"build(imageUrl)"| PromptBuilder
    Client -->|"POST /chat/completions"| HttpClient
    HttpClient -->|"HTTPS 请求"| DashScope
    DashScope -->|"JSON 响应"| HttpClient
    HttpClient -->|"响应体"| Client
    Client -->|"parse(rawText)"| JsonParser
    JsonParser -->|"array"| Client
    Client -->|"new OcrResult(...)"| OcrResult
    OcrResult -->|"返回"| User
    Client -->|"请求失败"| ApiException
    JsonParser -->|"解析失败"| OcrException
    ApiException -->|"继承"| OcrException
```

---

## 主流程时序图

```mermaid
sequenceDiagram
    participant App as 调用方
    participant Client as Client
    participant PB as PromptBuilder
    participant HTTP as GuzzleHTTP
    participant API as DashScope API
    participant JP as JsonParser

    App->>Client: recognize(imageUrl)
    Client->>PB: build(imageUrl)
    PB-->>Client: messages[]
    Client->>HTTP: POST /chat/completions
    HTTP->>API: HTTPS 请求（含 Authorization）
    API-->>HTTP: 200 OK + JSON 响应体
    HTTP-->>Client: 响应数组
    Client->>Client: extractContent(response)
    Client->>JP: parse(rawText)
    JP-->>Client: array
    Client-->>App: OcrResult
```

---

## 组件与接口

### Client

**职责**：库的统一入口，协调各组件完成完整的 OCR 识别流程。

**接口**：

```php
class Client
{
    // 接受 API Key 字符串或 Config 对象
    public function __construct($apiKeyOrConfig, array $options = []);

    // 使用默认 Prompt 识别图片
    public function recognize(string $imageUrl): OcrResult;

    // 使用自定义指令识别图片
    public function recognizeWithPrompt(string $imageUrl, string $instruction): OcrResult;

    // 替换 Prompt 构建器（高级定制）
    public function setPromptBuilder(PromptBuilder $builder): self;

    // 替换 HTTP 客户端（测试 / 代理场景）
    public function setHttpClient(HttpClient $client): self;
}
```

**职责列表**：
- 接受字符串或 Config 对象两种初始化方式
- 调用 PromptBuilder 构建 messages
- 通过 GuzzleHTTP 发起 POST 请求
- 从响应中提取 `choices[0].message.content`
- 调用 JsonParser 解析文本
- 封装结果为 OcrResult 返回
- 将 HTTP 异常转换为 ApiException

---

### Config

**职责**：集中管理所有配置项，提供合理的默认值。

**接口**：

```php
class Config
{
    const DEFAULT_BASE_URL = 'https://dashscope.aliyuncs.com/compatible-mode/v1';
    const DEFAULT_MODEL    = 'qwen-vl-plus';
    const DEFAULT_TIMEOUT  = 60;

    public function __construct(string $apiKey, array $options = []);

    public function getApiKey(): string;
    public function getBaseUrl(): string;
    public function getModel(): string;
    public function getTimeout(): int;
}
```

**配置项说明**：

| 配置项 | 默认值 | 说明 |
|--------|--------|------|
| `api_key` | 无（必填） | DashScope API Key |
| `base_url` | `https://dashscope.aliyuncs.com/compatible-mode/v1` | API 端点基础 URL |
| `model` | `qwen-vl-plus` | 使用的视觉模型名称 |
| `timeout` | `60` | HTTP 请求超时秒数 |

---

### PromptBuilder

**职责**：构建符合 OpenAI Chat Completions 格式的 `messages` 数组，支持默认 Prompt 和自定义指令。

**接口**：

```php
class PromptBuilder
{
    public function __construct(string $instruction = '');

    // 构建 messages 数组
    public function build(string $imageUrl): array;

    // 替换指令文本
    public function setInstruction(string $instruction): self;

    public function getInstruction(): string;
}
```

**messages 结构**（OpenAI 兼容格式）：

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
        "text": "<instruction>"
      }
    ]
  }
]
```

**默认 Prompt 要求模型**：
1. 提取图片中全部文字，保持原有顺序与层级关系
2. 分析文字的语义结构（标题、正文、表格、列表、日期、金额等）
3. 仅输出合法 JSON，不附加任何说明或 Markdown 代码块标记

---

### JsonParser

**职责**：从模型返回的文本中提取并解析 JSON，兼容纯 JSON 和 Markdown 代码块两种格式。

**接口**：

```php
class JsonParser
{
    // 解析文本，返回 PHP 数组
    public function parse(string $text): array;
}
```

**支持的输入格式**：

```
// 格式一：纯 JSON
{"texts":["文字1"],"summary":"描述"}

// 格式二：Markdown 代码块（带语言标记）
```json
{"texts":["文字1"],"summary":"描述"}
```

// 格式三：Markdown 代码块（不带语言标记）
```
{"texts":["文字1"],"summary":"描述"}
```
```

---

### OcrResult

**职责**：封装 OCR 识别结果，提供多种访问方式。

**接口**：

```php
class OcrResult
{
    public function __construct(string $rawText, array $data, array $rawResponse = []);

    // 获取解析后的结构化数组
    public function getData(): array;

    // 获取模型返回的原始文本
    public function getRawText(): string;

    // 获取完整 API 响应数组
    public function getRawResponse(): array;

    // 序列化为 JSON 字符串
    public function toJson(int $flags = JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT): string;

    // 快捷访问顶层字段
    public function get(string $key, $default = null): mixed;
}
```

---

### 异常体系

```mermaid
graph TD
    RuntimeException["\\RuntimeException"]
    OcrException["OcrException\n通用 OCR 异常"]
    ApiException["ApiException\nAPI 请求异常\n（含 statusCode、responseBody）"]

    RuntimeException --> OcrException
    OcrException --> ApiException
```

**OcrException**：JSON 解析失败或其他业务逻辑错误时抛出。

**ApiException**：HTTP 请求失败时抛出，额外携带：
- `statusCode`：HTTP 状态码（网络错误时为 0）
- `responseBody`：原始响应体字符串

---

## 数据模型

### 默认输出 JSON 结构

```json
{
  "texts": ["识别到的文字1", "识别到的文字2"],
  "structured": {
    "title": "标题文字",
    "body": "正文内容",
    "tables": [],
    "key_values": {
      "日期": "2024-01-01",
      "金额": "¥100.00"
    }
  },
  "summary": "对图片内容的简短描述"
}
```

**字段说明**：

| 字段 | 类型 | 说明 |
|------|------|------|
| `texts` | `string[]` | 图片中识别到的全部文字，按出现顺序排列 |
| `structured.title` | `string` | 图片中的标题文字 |
| `structured.body` | `string` | 图片中的正文内容 |
| `structured.tables` | `array[]` | 表格数据（每个元素为一个表格） |
| `structured.key_values` | `object` | 键值对数据（如日期、金额、编号等） |
| `summary` | `string` | 对图片整体内容的简短描述 |

> 注意：自定义 Prompt 场景下，输出结构由调用方自行定义，不受上述约束。

---

## 关键算法与形式化规约

### 算法一：recognize() 主流程

```pascal
PROCEDURE recognize(imageUrl)
  INPUT:  imageUrl: string（图片 URL 或 base64 data URI）
  OUTPUT: OcrResult

  PRECONDITIONS:
    - imageUrl 非空字符串
    - config.apiKey 非空
    - HTTP 客户端已初始化

  SEQUENCE
    messages ← promptBuilder.build(imageUrl)
    response ← callApi(messages)
    rawText  ← extractContent(response)
    data     ← parser.parse(rawText)
    RETURN new OcrResult(rawText, data, response)
  END SEQUENCE

  POSTCONDITIONS:
    - 返回值为 OcrResult 实例
    - result.getData() 为非空数组
    - result.getRawText() 为模型原始输出
    - 若 API 请求失败，抛出 ApiException
    - 若 JSON 解析失败，抛出 OcrException
END PROCEDURE
```

---

### 算法二：callApi() API 调用

```pascal
PROCEDURE callApi(messages)
  INPUT:  messages: array（OpenAI 兼容格式）
  OUTPUT: array（解码后的响应）

  PRECONDITIONS:
    - messages 为非空数组
    - config.baseUrl 为合法 URL
    - config.apiKey 非空

  SEQUENCE
    payload ← {model: config.model, messages: messages}

    TRY
      response ← http.post(
        url     = config.baseUrl + '/chat/completions',
        json    = payload,
        headers = {Authorization: 'Bearer ' + config.apiKey}
      )
    CATCH RequestException AS e
      statusCode ← e.hasResponse ? e.response.statusCode : 0
      body       ← e.hasResponse ? e.response.body : ''
      THROW ApiException('API 请求失败：' + e.message, statusCode, body)
    END TRY

    body ← response.getBody()
    data ← json_decode(body)

    IF json_last_error() ≠ JSON_ERROR_NONE THEN
      THROW ApiException('API 响应不是合法的 JSON：' + body)
    END IF

    RETURN data
  END SEQUENCE

  POSTCONDITIONS:
    - 返回值为合法的 PHP 数组
    - 网络错误时抛出 ApiException（statusCode = 0）
    - HTTP 错误时抛出 ApiException（statusCode = HTTP 状态码）
    - 响应非 JSON 时抛出 ApiException
END PROCEDURE
```

---

### 算法三：JsonParser.parse() JSON 解析

```pascal
PROCEDURE parse(text)
  INPUT:  text: string（模型返回的原始文本）
  OUTPUT: array

  PRECONDITIONS:
    - text 为字符串（可为空）

  SEQUENCE
    text ← trim(text)

    // 尝试从 Markdown 代码块提取
    json ← extractFromMarkdown(text)

    IF json = null THEN
      json ← text  // 直接当作 JSON 解析
    END IF

    data ← json_decode(json, true)

    IF json_last_error() ≠ JSON_ERROR_NONE THEN
      THROW OcrException('无法解析模型返回的 JSON：' + json_last_error_msg())
    END IF

    RETURN data
  END SEQUENCE

  POSTCONDITIONS:
    - 返回值为 PHP 数组
    - 输入为纯 JSON 时，直接解析返回
    - 输入为 Markdown 代码块时，提取内部 JSON 后解析返回
    - 无法解析时抛出 OcrException

  LOOP INVARIANT（extractFromMarkdown 内部正则匹配）:
    - 正则模式 /```(?:json)?\s*\n(.*?)\n```/s 匹配第一个代码块
    - 匹配成功时返回代码块内容，否则返回 null
END PROCEDURE
```

---

## 示例用法

```php
<?php
require 'vendor/autoload.php';

use Qwen\ImageOcr\Client;
use Qwen\ImageOcr\Config;
use Qwen\ImageOcr\Prompt\PromptBuilder;
use Qwen\ImageOcr\Exception\ApiException;
use Qwen\ImageOcr\Exception\OcrException;

// 示例一：最简用法
$client = new Client('sk-xxxxxxxx');
$result = $client->recognize('https://example.com/image.jpg');
echo $result->toJson();

// 示例二：自定义配置
$config = new Config('sk-xxxxxxxx', [
    'model'   => 'qwen-vl-max',
    'timeout' => 120,
]);
$client = new Client($config);

// 示例三：自定义 Prompt
$result = $client->recognizeWithPrompt(
    'https://example.com/invoice.jpg',
    '请识别发票中的所有字段，以 JSON 格式输出'
);

// 示例四：访问结果
$texts   = $result->get('texts', []);
$summary = $result->get('summary', '');
$data    = $result->getData();

// 示例五：异常处理
try {
    $result = $client->recognize($imageUrl);
} catch (ApiException $e) {
    echo "HTTP {$e->getStatusCode()}: {$e->getMessage()}";
} catch (OcrException $e) {
    echo "解析失败: {$e->getMessage()}";
}
```

---

## 正确性属性

*属性是系统在所有合法执行中应保持为真的特征或行为——本质上是关于系统应做什么的形式化陈述。属性是人类可读规范与机器可验证正确性保证之间的桥梁。*

### 属性 1：API Key 非空约束

对于任意空字符串或纯空白字符串作为 API Key，`Config` 构造函数必定抛出 `InvalidArgumentException`。

**验证：需求 1.3**

---

### 属性 2：结果完整性

对于任意成功的 `recognize()` 调用，返回的 `OcrResult` 中 `getData()` 返回非空数组，`getRawText()` 返回非空字符串。

**验证：需求 3.1、3.8**

---

### 属性 3：JSON 解析幂等性

对于任意合法 JSON 字符串 `$json`，`JsonParser::parse($json)` 的结果与 `json_decode($json, true)` 的结果相等。

**验证：需求 6.1**

---

### 属性 4：Markdown 透明性

对于任意合法 JSON 字符串 `$json`，将其包裹为 `` ```json\n$json\n``` `` 或 `` ```\n$json\n``` `` 后，`JsonParser::parse()` 的结果与直接解析 `$json` 的结果相等。

**验证：需求 6.2、6.3**

---

### 属性 5：异常层次一致性

所有由本库抛出的异常均为 `OcrException` 或其子类，调用方可通过捕获 `OcrException` 统一处理所有错误；`ApiException` 同时也是 `OcrException` 的实例。

**验证：需求 9.1、9.2、9.3**

---

### 属性 6：base_url 尾部斜杠规范化

对于任意带有一个或多个尾部斜杠的 `base_url` 配置，`Config::getBaseUrl()` 返回的值均不含尾部斜杠；对于不含尾部斜杠的 URL，返回值保持不变。

**验证：需求 2.4、2.5**

---

### 属性 7：messages 结构合规性

对于任意非空 `imageUrl`，`PromptBuilder::build()` 返回的数组中，第一个元素的 `role` 为 `"user"`，`content` 数组恰好包含一个 `image_url` 类型元素和一个 `text` 类型元素，且 `image_url.url` 字段值等于传入的 `imageUrl`。

**验证：需求 5.1、5.2、5.3、5.4、5.5**

---

### 属性 8：OcrResult 数据 round-trip

对于任意 `$data` 数组和 `$rawText` 字符串，通过 `new OcrResult($rawText, $data)` 构造后，`getData()` 返回与 `$data` 等价的数组，`getRawText()` 返回与 `$rawText` 相同的字符串。

**验证：需求 7.1、7.2**

---

### 属性 9：toJson 序列化 round-trip

对于任意可 JSON 序列化的 `$data` 数组，`OcrResult::toJson()` 输出的字符串经 `json_decode(..., true)` 后，与原始 `$data` 数组等价。

**验证：需求 7.4、7.5**

---

### 属性 10：PromptBuilder 指令 round-trip

对于任意非空指令字符串 `$instruction`，调用 `setInstruction($instruction)` 后，`getInstruction()` 返回的值与 `$instruction` 相同。

**验证：需求 5.7、5.8**

---

## 错误处理

### 错误场景一：API Key 无效（401）

**触发条件**：API Key 不存在或已过期  
**响应**：DashScope 返回 HTTP 401  
**处理**：GuzzleHTTP 抛出 `RequestException`，Client 捕获后转换为 `ApiException`（statusCode=401）  
**恢复**：调用方检查并更新 API Key

### 错误场景二：网络连接失败

**触发条件**：DNS 解析失败、连接超时、网络不可达  
**响应**：GuzzleHTTP 抛出 `RequestException`（无 HTTP 响应）  
**处理**：Client 捕获后转换为 `ApiException`（statusCode=0）  
**恢复**：调用方实现重试逻辑

### 错误场景三：请求超时

**触发条件**：API 响应时间超过 `timeout` 配置值（默认 60 秒）  
**响应**：GuzzleHTTP 抛出超时异常  
**处理**：转换为 `ApiException`  
**恢复**：调用方增大 `timeout` 配置或优化图片大小

### 错误场景四：模型返回非 JSON 文本

**触发条件**：模型未遵循 Prompt 要求，返回了自然语言文本  
**响应**：`JsonParser::parse()` 解析失败  
**处理**：抛出 `OcrException`，消息中包含原始文本  
**恢复**：调用方可通过 `getRawText()` 获取原始输出，或调整 Prompt

### 错误场景五：响应缺少 content 字段

**触发条件**：API 响应结构异常，`choices[0].message.content` 不存在  
**响应**：`extractContent()` 检测到字段缺失  
**处理**：抛出 `ApiException`，消息中包含错误详情  
**恢复**：检查 API 版本兼容性

---

## 测试策略

### 单元测试

使用 PHPUnit 8.x，通过 GuzzleHTTP `MockHandler` 模拟 API 响应，不发起真实网络请求。

**测试覆盖范围**：

| 测试类 | 覆盖场景 |
|--------|----------|
| `ClientTest` | 正常识别、Markdown JSON、自定义 Prompt、API 错误（401/403）、网络错误、响应缺字段、Config 对象初始化 |
| `ConfigTest` | 默认值验证、自定义配置、空 API Key 异常、base_url 尾部斜杠处理 |
| `JsonParserTest` | 纯 JSON、Markdown 代码块（带/不带语言标记）、空白字符、无效 JSON 异常、复杂嵌套结构 |
| `OcrResultTest` | getData/getRawText/getRawResponse、toJson 序列化、get 快捷访问、默认值 |
| `PromptBuilderTest` | 默认 Prompt 结构、自定义指令、messages 格式合规性 |

### 集成测试

位于 `tests/Integration/`，需设置环境变量 `RUN_INTEGRATION_TESTS=1` 才会执行，发起真实 API 调用。

**运行方式**：
```bash
RUN_INTEGRATION_TESTS=1 DASHSCOPE_API_KEY=sk-xxx ./vendor/bin/phpunit tests/Integration
```

### 属性测试方向

- `JsonParser` 对任意合法 JSON 字符串的解析幂等性
- `Config` 对任意带/不带尾部斜杠的 URL 的规范化一致性
- `PromptBuilder` 对任意非空 imageUrl 的 messages 结构合规性

---

## 性能考量

- **超时控制**：HTTP 请求超时默认 60 秒，连接超时固定 10 秒，适应大模型推理延迟。
- **无连接池**：每次 `recognize()` 调用使用同一 GuzzleHTTP 实例，Guzzle 内部复用 TCP 连接（keep-alive）。
- **图片传输**：支持 URL 和 base64 两种方式，URL 方式由 DashScope 服务端拉取图片，延迟更低；base64 方式适合私有图片但会增加请求体大小。
- **JSON 解析**：使用 PHP 原生 `json_decode`，性能开销可忽略不计。

---

## 安全考量

- **API Key 保护**：API Key 仅存储在 `Config` 对象内存中，通过 `Authorization: Bearer` 头传输，不记录到日志。
- **HTTPS 强制**：默认端点使用 HTTPS，GuzzleHTTP 默认验证 SSL 证书。
- **输入验证**：`Config` 构造时验证 API Key 非空；`imageUrl` 由调用方负责验证合法性。
- **错误信息安全**：`ApiException` 的 `responseBody` 可能包含敏感信息，调用方应避免将其直接暴露给终端用户。

---

## 依赖

| 依赖 | 版本 | 用途 |
|------|------|------|
| `php` | `>=7.2` | 运行环境 |
| `guzzlehttp/guzzle` | `^6.5\|^7.0` | HTTP 客户端 |
| `phpunit/phpunit` | `^8.0`（dev） | 单元测试框架 |

**外部服务**：
- DashScope API：`https://dashscope.aliyuncs.com/compatible-mode/v1`
- 模型：`qwen-vl-plus`（通义千问视觉模型）


---

## 业务类型 OCR 对象体系

### 概述

在现有 `Client` + `PromptBuilder` 基础上，引入**业务类型对象体系**，将各证件类型的系统提示词、用户提示词和输出字段定义封装为独立类。`Client` 新增 `recognizeAs()` 方法，接收任意实现 `OcrTypeInterface` 的类型对象，自动组装带 system message 的 messages 数组并完成识别。

---

### 架构图

```mermaid
graph TD
    User["调用方（PHP 应用）"]
    Client["Client\n主入口"]
    OcrTypeInterface["OcrTypeInterface\n业务类型接口"]
    AbstractOcrType["AbstractOcrType\n抽象基类（可选）"]
    FrontIdCard["FrontIdCard\n身份证正面"]
    BackIdCard["BackIdCard\n身份证背面"]
    FrontLicense["FrontLicense\n行驶证正页"]
    BackLicense["BackLicense\n行驶证副页"]
    Certificate["Certificate\n车辆合格证"]
    FrontDrivingLicense["FrontDrivingLicense\n驾驶证正面"]
    BackDrivingLicense["BackDrivingLicense\n驾驶证背面"]
    CarInvoice["CarInvoice\n购车发票"]
    PromptBuilder["PromptBuilder\n（扩展支持 system message）"]
    OcrResult["OcrResult\n结果封装"]

    User -->|"recognizeAs(imageUrl, type)"| Client
    Client -->|"type.getSystemPrompt()\ntype.getUserPrompt()"| OcrTypeInterface
    OcrTypeInterface --> AbstractOcrType
    AbstractOcrType --> FrontIdCard
    AbstractOcrType --> BackIdCard
    AbstractOcrType --> FrontLicense
    AbstractOcrType --> BackLicense
    AbstractOcrType --> Certificate
    AbstractOcrType --> FrontDrivingLicense
    AbstractOcrType --> BackDrivingLicense
    AbstractOcrType --> CarInvoice
    Client -->|"buildWithSystem(imageUrl, systemPrompt, userPrompt)"| PromptBuilder
    Client -->|"new OcrResult(...)"| OcrResult
    OcrResult -->|"返回"| User
```

---

### 目录结构

```
src/OcrType/
├── OcrTypeInterface.php
├── AbstractOcrType.php
├── FrontIdCard.php
├── BackIdCard.php
├── FrontLicense.php
├── BackLicense.php
├── Certificate.php
├── FrontDrivingLicense.php
├── BackDrivingLicense.php
└── CarInvoice.php
```

---

### Interface 定义

```php
namespace Qwen\ImageOcr\OcrType;

interface OcrTypeInterface
{
    /**
     * 返回系统提示词（role: system 消息内容）
     * 告知模型当前识别的证件类型和角色
     */
    public function getSystemPrompt(): string;

    /**
     * 返回用户提示词（role: user 消息中的文本指令）
     * 包含具体的字段提取指令和 JSON 输出格式要求
     */
    public function getUserPrompt(): string;

    /**
     * 返回类型标识符（camelCase，如 frontIdCard）
     */
    public function getTypeName(): string;
}
```

---

### 抽象基类

```php
namespace Qwen\ImageOcr\OcrType;

abstract class AbstractOcrType implements OcrTypeInterface
{
    /**
     * 默认系统提示词模板，子类可覆盖
     */
    public function getSystemPrompt(): string
    {
        return '你是一个专业的证件 OCR 识别助手，擅长从图片中精确提取结构化信息。'
             . '请严格按照要求的 JSON 格式输出，不要包含任何额外说明或 Markdown 标记。';
    }
}
```

---

### PromptBuilder 扩展

在现有 `PromptBuilder::build()` 基础上，新增 `buildWithSystem()` 方法，支持在 messages 数组首位插入 `role: system` 消息：

```php
/**
 * 构建带 system message 的 messages 数组
 *
 * @param string $imageUrl     图片 URL 或 base64 data URI
 * @param string $systemPrompt 系统提示词（插入 messages 首位）
 * @param string $userPrompt   用户提示词（替换默认指令）
 */
public function buildWithSystem(string $imageUrl, string $systemPrompt, string $userPrompt): array
{
    $messages = [];

    // 在首位插入 system message
    if ($systemPrompt !== '') {
        $messages[] = [
            'role'    => 'system',
            'content' => $systemPrompt,
        ];
    }

    // 追加 user message（图片 + 用户提示词）
    $messages[] = [
        'role'    => 'user',
        'content' => [
            [
                'type'      => 'image_url',
                'image_url' => ['url' => $imageUrl],
            ],
            [
                'type' => 'text',
                'text' => $userPrompt,
            ],
        ],
    ];

    return $messages;
}
```

**messages 结构示例**（带 system message）：

```json
[
  {
    "role": "system",
    "content": "你是一个专业的证件 OCR 识别助手，当前任务是识别身份证正面..."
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
        "text": "请提取以下字段并以 JSON 格式输出：..."
      }
    ]
  }
]
```

---

### Client.recognizeAs() 流程

```mermaid
sequenceDiagram
    participant App as 调用方
    participant Client as Client
    participant Type as OcrTypeInterface
    participant PB as PromptBuilder
    participant HTTP as GuzzleHTTP
    participant API as DashScope API
    participant JP as JsonParser

    App->>Client: recognizeAs(imageUrl, type)
    Client->>Type: getSystemPrompt()
    Type-->>Client: systemPrompt
    Client->>Type: getUserPrompt()
    Type-->>Client: userPrompt
    Client->>PB: buildWithSystem(imageUrl, systemPrompt, userPrompt)
    PB-->>Client: messages[]（含 system + user）
    Client->>HTTP: POST /chat/completions
    HTTP->>API: HTTPS 请求
    API-->>HTTP: 200 OK + JSON 响应体
    HTTP-->>Client: 响应数组
    Client->>JP: parse(rawText)
    JP-->>Client: array
    Client-->>App: OcrResult
```

**Client 新增方法**：

```php
/**
 * 按业务类型识别图片
 *
 * @param string           $imageUrl 图片 URL 或 base64 data URI
 * @param OcrTypeInterface $type     业务类型对象（封装 system/user prompt）
 * @return OcrResult
 * @throws ApiException  API 请求失败时抛出
 * @throws OcrException  JSON 解析失败时抛出
 */
public function recognizeAs(string $imageUrl, OcrTypeInterface $type): OcrResult
{
    $messages = $this->promptBuilder->buildWithSystem(
        $imageUrl,
        $type->getSystemPrompt(),
        $type->getUserPrompt()
    );

    $response = $this->callApi($messages);
    $rawText  = $this->extractContent($response);
    $data     = $this->parser->parse($rawText);

    return new OcrResult($rawText, $data, $response);
}
```

**向后兼容**：现有 `recognize()` 和 `recognizeWithPrompt()` 方法保持不变，不受影响。

---

### 各证件类型 JSON 输出结构

#### FrontIdCard — 身份证正面

```json
{
  "name": "张三",
  "gender": "男",
  "ethnicity": "汉",
  "birth_date": "1990-01-01",
  "address": "北京市朝阳区某街道某号",
  "id_number": "110101199001011234"
}
```

| 字段 | 类型 | 说明 |
|------|------|------|
| `name` | string | 姓名 |
| `gender` | string | 性别（男/女） |
| `ethnicity` | string | 民族 |
| `birth_date` | string | 出生日期（YYYY-MM-DD） |
| `address` | string | 住址 |
| `id_number` | string | 公民身份号码（18位） |

---

#### BackIdCard — 身份证背面

```json
{
  "issuing_authority": "北京市公安局朝阳分局",
  "valid_period": "2015-01-01至2025-01-01"
}
```

| 字段 | 类型 | 说明 |
|------|------|------|
| `issuing_authority` | string | 签发机关 |
| `valid_period` | string | 有效期限（原始文本） |

---

#### FrontLicense — 行驶证正页

```json
{
  "plate_number": "京A12345",
  "vehicle_type": "小型轿车",
  "owner": "张三",
  "address": "北京市朝阳区某街道某号",
  "brand_model": "一汽大众速腾",
  "vin": "LVVDB21B8ED123456",
  "engine_number": "EA888WG1234567",
  "registration_date": "2014-06-01",
  "issue_date": "2014-06-15"
}
```

| 字段 | 类型 | 说明 |
|------|------|------|
| `plate_number` | string | 号牌号码 |
| `vehicle_type` | string | 车辆类型 |
| `owner` | string | 所有人 |
| `address` | string | 住址 |
| `brand_model` | string | 品牌型号 |
| `vin` | string | 车辆识别代号（VIN） |
| `engine_number` | string | 发动机号 |
| `registration_date` | string | 注册日期（YYYY-MM-DD） |
| `issue_date` | string | 发证日期（YYYY-MM-DD） |

---

#### BackLicense — 行驶证副页

```json
{
  "approved_passengers": "5",
  "gross_weight": "1800",
  "curb_weight": "1400",
  "approved_load": "",
  "overall_dimensions": "4568×1820×1462",
  "inspection_records": "2016-06 2018-06 2020-06"
}
```

| 字段 | 类型 | 说明 |
|------|------|------|
| `approved_passengers` | string | 核定载人数 |
| `gross_weight` | string | 总质量（kg） |
| `curb_weight` | string | 整备质量（kg） |
| `approved_load` | string | 核定载质量（kg，货车适用，轿车为空） |
| `overall_dimensions` | string | 外廓尺寸（长×宽×高，mm） |
| `inspection_records` | string | 检验记录（原始文本） |

---

#### Certificate — 车辆合格证

```json
{
  "vehicle_model": "SVW7182NTF",
  "engine_model": "EA888WG",
  "engine_number": "EA888WG1234567",
  "vin": "LVVDB21B8ED123456",
  "production_date": "2014-05-20",
  "manufacturer": "上海大众汽车有限公司",
  "axle_load": "",
  "tire_size": "205/55R16",
  "wheelbase": "2651",
  "front_track": "1530",
  "rear_track": "1510"
}
```

| 字段 | 类型 | 说明 |
|------|------|------|
| `vehicle_model` | string | 整车型号 |
| `engine_model` | string | 发动机型号 |
| `engine_number` | string | 发动机号 |
| `vin` | string | 车架号（VIN） |
| `production_date` | string | 出厂日期（YYYY-MM-DD） |
| `manufacturer` | string | 制造厂名称 |
| `axle_load` | string | 轴荷（可选） |
| `tire_size` | string | 轮胎规格 |
| `wheelbase` | string | 轴距（mm） |
| `front_track` | string | 前轮距（mm） |
| `rear_track` | string | 后轮距（mm） |

---

#### FrontDrivingLicense — 驾驶证正面

```json
{
  "name": "张三",
  "gender": "男",
  "nationality": "中国",
  "birth_date": "1990-01-01",
  "address": "北京市朝阳区某街道某号",
  "license_number": "110101199001011234",
  "initial_issue_date": "2012-06-01",
  "vehicle_class": "C1",
  "valid_period": "2012-06-01至2018-06-01"
}
```

| 字段 | 类型 | 说明 |
|------|------|------|
| `name` | string | 姓名 |
| `gender` | string | 性别 |
| `nationality` | string | 国籍 |
| `birth_date` | string | 出生日期（YYYY-MM-DD） |
| `address` | string | 住址 |
| `license_number` | string | 证号 |
| `initial_issue_date` | string | 初次领证日期（YYYY-MM-DD） |
| `vehicle_class` | string | 准驾车型 |
| `valid_period` | string | 有效期限（原始文本） |

---

#### BackDrivingLicense — 驾驶证背面

```json
{
  "archive_number": "110101-20120601-001",
  "records": "无违章记录"
}
```

| 字段 | 类型 | 说明 |
|------|------|------|
| `archive_number` | string | 档案编号 |
| `records` | string | 记录（违章记录等，原始文本） |

---

#### CarInvoice — 购车发票

```json
{
  "invoice_code": "1100181130",
  "invoice_number": "12345678",
  "invoice_date": "2014-06-01",
  "buyer_name": "张三",
  "buyer_tax_id": "110101199001011234",
  "vehicle_type": "小型轿车",
  "brand_model": "SVW7182NTF",
  "origin": "上海",
  "certificate_number": "CERT20140520001",
  "import_certificate_number": "",
  "inspection_number": "",
  "engine_number": "EA888WG1234567",
  "vin": "LVVDB21B8ED123456",
  "price_with_tax": "189800.00",
  "tax_rate": "17%",
  "tax_amount": "27573.50",
  "price_without_tax": "162226.50",
  "seller_name": "北京某汽车销售有限公司",
  "seller_tax_id": "91110000123456789X",
  "seller_address_phone": "北京市朝阳区某路某号 010-12345678",
  "seller_bank_account": "中国银行北京分行 1234567890"
}
```

| 字段 | 类型 | 说明 |
|------|------|------|
| `invoice_code` | string | 发票代码 |
| `invoice_number` | string | 发票号码 |
| `invoice_date` | string | 开票日期（YYYY-MM-DD） |
| `buyer_name` | string | 购买方名称 |
| `buyer_tax_id` | string | 购买方纳税人识别号 |
| `vehicle_type` | string | 车辆类型 |
| `brand_model` | string | 厂牌型号 |
| `origin` | string | 产地 |
| `certificate_number` | string | 合格证号 |
| `import_certificate_number` | string | 进口证明书号（进口车适用） |
| `inspection_number` | string | 商检单号（进口车适用） |
| `engine_number` | string | 发动机号 |
| `vin` | string | 车架号（VIN） |
| `price_with_tax` | string | 含税价格（元） |
| `tax_rate` | string | 税率 |
| `tax_amount` | string | 税额（元） |
| `price_without_tax` | string | 不含税价格（元） |
| `seller_name` | string | 销售方名称 |
| `seller_tax_id` | string | 销售方纳税人识别号 |
| `seller_address_phone` | string | 销售方地址及电话 |
| `seller_bank_account` | string | 销售方开户行及账号 |

---

### 使用示例

```php
<?php
require 'vendor/autoload.php';

use Qwen\ImageOcr\Client;
use Qwen\ImageOcr\OcrType\FrontIdCard;
use Qwen\ImageOcr\OcrType\BackIdCard;
use Qwen\ImageOcr\OcrType\FrontLicense;
use Qwen\ImageOcr\OcrType\CarInvoice;
use Qwen\ImageOcr\Exception\ApiException;
use Qwen\ImageOcr\Exception\OcrException;

$client = new Client('sk-xxxxxxxx');

// 示例一：识别身份证正面
$result = $client->recognizeAs(
    'https://example.com/id_front.jpg',
    new FrontIdCard()
);
$name     = $result->get('name');       // "张三"
$idNumber = $result->get('id_number'); // "110101199001011234"
echo $result->toJson();

// 示例二：识别行驶证正页
$result = $client->recognizeAs(
    'https://example.com/license_front.jpg',
    new FrontLicense()
);
$plateNumber = $result->get('plate_number'); // "京A12345"
$vin         = $result->get('vin');          // "LVVDB21B8ED123456"

// 示例三：识别购车发票
$result = $client->recognizeAs(
    'https://example.com/invoice.jpg',
    new CarInvoice()
);
$invoiceNumber = $result->get('invoice_number');
$priceWithTax  = $result->get('price_with_tax');

// 示例四：异常处理
try {
    $result = $client->recognizeAs($imageUrl, new FrontIdCard());
} catch (ApiException $e) {
    echo "HTTP {$e->getStatusCode()}: {$e->getMessage()}";
} catch (OcrException $e) {
    echo "解析失败: {$e->getMessage()}";
}

// 示例五：现有方法保持不变（向后兼容）
$result = $client->recognize('https://example.com/image.jpg');
$result = $client->recognizeWithPrompt('https://example.com/image.jpg', '自定义指令');
```

---

### 正确性属性（业务类型体系）

#### 属性 11：接口实现完整性

对于所有实现 `OcrTypeInterface` 的类，`getSystemPrompt()`、`getUserPrompt()`、`getTypeName()` 均返回非空字符串。

**验证：需求 16.2**

---

#### 属性 12：类型标识符唯一性

对于所有 8 种证件类型对象，`getTypeName()` 返回的标识符互不相同。

**验证：需求 16.3**

---

#### 属性 13：recognizeAs 结果完整性

对于任意成功的 `recognizeAs()` 调用，返回的 `OcrResult` 中 `getData()` 返回非空数组，`getRawText()` 返回非空字符串，行为与 `recognize()` 一致。

**验证：需求 17.3**

---

#### 属性 14：向后兼容性

引入业务类型体系后，`recognize()` 和 `recognizeWithPrompt()` 的行为与引入前完全一致，不受任何影响。

**验证：需求 17.4**

---

#### 属性 15：buildWithSystem 结构合规性

对于任意非空 `imageUrl`、`systemPrompt`、`userPrompt`，`PromptBuilder::buildWithSystem()` 返回的数组中，第一个元素的 `role` 为 `"system"`，第二个元素的 `role` 为 `"user"`，且 `user` 消息的 `image_url.url` 等于传入的 `imageUrl`。

**验证：需求 18.2**

---

#### 属性 16：空 systemPrompt 降级

当 `systemPrompt` 为空字符串时，`buildWithSystem()` 返回的数组中不包含 `role: system` 元素，仅包含 `role: user` 元素，结构与 `build()` 相同。

**验证：需求 18.3**

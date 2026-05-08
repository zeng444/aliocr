# 大模型接口参考文档

> 本文档记录 OCR SDK 调用的通义千问视觉大模型接口规范。

---

## 接口基本信息

| 项目 | 值 |
|------|-----|
| 接口地址 | `https://dashscope.aliyuncs.com/compatible-mode/v1/chat/completions` |
| 请求方式 | `POST` |
| 协议 | HTTPS |
| 兼容格式 | OpenAI Chat Completions API |
| 当前使用模型 | `qwen-vl-plus` |

---

## 认证方式

通过 HTTP Header 传递 API Key：

```
Authorization: Bearer <DASHSCOPE_API_KEY>
Content-Type: application/json
```

---

## 请求参数

### Header 参数

| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| `Authorization` | string | 是 | 格式：`Bearer sk-xxxxxxxx` |
| `Content-Type` | string | 是 | 固定值：`application/json` |

---

### Body 参数（JSON）

| 参数名 | 类型 | 必填 | SDK 默认值 | 说明 |
|--------|------|------|------------|------|
| `model` | string | 是 | `qwen-vl-plus` | 模型名称 |
| `messages` | array | 是 | — | 消息数组，见下方结构说明 |
| `temperature` | float | 否 | `0` | 采样温度，范围 [0, 2]。设为 0 时输出确定性最强，适合 OCR 等需要稳定输出的场景。**注意：与 `top_p` 建议只设置其中一个** |
| `top_p` | float | 否 | — | 核采样概率阈值，范围 (0, 1]。控制生成文本的多样性。**注意：与 `temperature` 建议只设置其中一个** |
| `top_k` | integer | 否 | `20` | 候选 Token 数量。值越大输出越随机，值越小输出越确定 |
| `enable_thinking` | boolean | 否 | `false` | 混合思考模式开关。仅在支持思考的模型上生效，开启后模型回复前可选择是否思考 |

---

### messages 结构

`messages` 为数组，每个元素代表一轮对话消息：

```json
[
  {
    "role": "user",
    "content": [
      {
        "type": "image_url",
        "image_url": {
          "url": "<图片URL或base64 data URI>"
        }
      },
      {
        "type": "text",
        "text": "<指令文本>"
      }
    ]
  }
]
```

#### messages[].role 可选值

| 值 | 说明 |
|----|------|
| `user` | 用户消息（当前 SDK 仅使用此角色） |
| `assistant` | 模型回复（多轮对话时使用） |
| `system` | 系统指令（待确认是否支持） |

#### messages[].content 元素类型

| type | 说明 | 必要字段 |
|------|------|----------|
| `image_url` | 图片输入 | `image_url.url` |
| `text` | 文本指令 | `text` |

#### image_url.url 支持格式

| 格式 | 示例 |
|------|------|
| HTTP/HTTPS URL | `https://example.com/image.jpg` |
| base64 data URI | `data:image/jpeg;base64,/9j/4AAQ...` |

---

## 响应参数

### 成功响应（HTTP 200）

```json
{
  "choices": [
    {
      "message": {
        "role": "assistant",
        "content": "<模型输出的文本>"
      },
      "finish_reason": "stop",
      "index": 0
    }
  ],
  "model": "qwen-vl-plus",
  "usage": {
    "prompt_tokens": 0,
    "completion_tokens": 0,
    "total_tokens": 0
  }
}
```

SDK 从 `choices[0].message.content` 提取模型输出文本。

### 响应字段说明

| 字段路径 | 类型 | 说明 |
|----------|------|------|
| `choices` | array | 模型生成结果列表 |
| `choices[0].message.content` | string | 模型输出的文本内容（SDK 核心提取字段） |
| `choices[0].finish_reason` | string | 生成结束原因，`stop` 表示正常结束 |
| `usage.total_tokens` | int | 本次请求消耗的 token 总数 |
| *(待补充)* | | |

---

## 错误响应

### 常见错误码

| HTTP 状态码 | 错误场景 | SDK 处理方式 |
|-------------|----------|--------------|
| `400` | 请求参数错误 | 抛出 `ApiException`（statusCode=400） |
| `401` | API Key 无效或过期 | 抛出 `ApiException`（statusCode=401） |
| `403` | 无权限访问该模型 | 抛出 `ApiException`（statusCode=403） |
| `429` | 请求频率超限 | 抛出 `ApiException`（statusCode=429） |
| `500` | 服务端内部错误 | 抛出 `ApiException`（statusCode=500） |
| `0` | 网络错误/连接超时 | 抛出 `ApiException`（statusCode=0） |

### 错误响应体示例

```json
{
  "error": {
    "message": "Invalid API key",
    "type": "invalid_request_error",
    "code": "invalid_api_key"
  }
}
```

---

## 可用模型列表

| 模型名称 | 说明 | 当前 SDK 默认 |
|----------|------|--------------|
| `qwen-vl-plus` | 通义千问视觉增强版 | ✅ 是 |
| `qwen-vl-max` | 通义千问视觉旗舰版 | — |
| *(待补充)* | | |

---

## 请求示例

### cURL 示例

```bash
curl -X POST https://dashscope.aliyuncs.com/compatible-mode/v1/chat/completions \
  -H "Authorization: Bearer $DASHSCOPE_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "qwen-vl-plus",
    "messages": [
      {
        "role": "user",
        "content": [
          {
            "type": "image_url",
            "image_url": {
              "url": "https://dashscope.oss-cn-beijing.aliyuncs.com/images/dog_and_girl.jpeg"
            }
          },
          {
            "type": "text",
            "text": "请识别图片中的文字，以JSON格式输出"
          }
        ]
      }
    ]
  }'
```

### PHP SDK 对应调用

```php
$client = new Client('sk-xxxxxxxx');
$result = $client->recognize('https://dashscope.oss-cn-beijing.aliyuncs.com/images/dog_and_girl.jpeg');
echo $result->toJson();
```

---

## 待补充内容

以下参数/字段尚未确认，请补充：

- [x] Body 参数：`temperature`、`top_p`、`top_k`、`enable_thinking`
- [ ] Body 参数：`max_tokens`、`stream` 等其他可选参数
- [ ] `image_url` 是否支持额外字段（如 `detail` 精度控制）
- [ ] `finish_reason` 完整枚举值
- [ ] `usage` 字段中 token 计算规则（图片 token 如何计算）
- [ ] 请求频率限制（QPS/RPM）
- [ ] 单次请求最大图片数量限制
- [ ] 图片大小/分辨率限制
- [ ] 支持的图片格式（JPEG、PNG、WebP 等）
- [ ] 可用模型完整列表及能力对比


<?php

namespace Qwen\ImageOcr;

/**
 * OCR 识别结果
 *
 * 封装模型返回的原始文本以及解析后的结构化数据。
 */
class OcrResult
{
    /** @var string 模型返回的原始文本 */
    private $rawText;

    /** @var array 解析后的结构化数据 */
    private $data;

    /** @var array 完整的 API 响应 */
    private $rawResponse;

    public function __construct(string $rawText, array $data, array $rawResponse = [])
    {
        $this->rawText     = $rawText;
        $this->data        = $data;
        $this->rawResponse = $rawResponse;
    }

    /**
     * 获取模型返回的原始文本（可能包含 Markdown 代码块等格式）
     */
    public function getRawText(): string
    {
        return $this->rawText;
    }

    /**
     * 获取解析后的结构化数组
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * 获取完整的 API 响应数组
     */
    public function getRawResponse(): array
    {
        return $this->rawResponse;
    }

    /**
     * 将结构化数据重新序列化为 JSON 字符串
     *
     * @param int $flags json_encode flags，默认输出中文不转义
     */
    public function toJson(int $flags = JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT): string
    {
        return json_encode($this->data, $flags);
    }

    /**
     * 快捷访问结构化数据中的某个键
     *
     * @param string $key     顶层键名
     * @param mixed  $default 键不存在时的默认值
     * @return mixed
     */
    public function get(string $key, $default = null)
    {
        return $this->data[$key] ?? $default;
    }
}

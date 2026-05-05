<?php

namespace Qwen\ImageOcr;

/**
 * 客户端配置
 */
class Config
{
    /** 默认 API 端点 */
    const DEFAULT_BASE_URL = 'https://dashscope.aliyuncs.com/compatible-mode/v1';

    /** 默认模型 */
    const DEFAULT_MODEL = 'qwen-vl-ocr'; //qwen-vl-plus-latest

    /** 默认超时（秒） */
    const DEFAULT_TIMEOUT = 60;

    /**
     * 默认采样温度：0 表示确定性输出，适合 OCR 等需要稳定结果的场景。
     * 注意：temperature 与 top_p 建议只设置其中一个。
     */
    const DEFAULT_TEMPERATURE = 0;

    /**
     * 默认候选 Token 数量。
     * 值越小输出越确定，值越大输出越随机。
     */
    const DEFAULT_TOP_K = 20;

    /** @var string */
    private $apiKey;

    /** @var string */
    private $baseUrl;

    /** @var string */
    private $model;

    /** @var int */
    private $timeout;

    /** @var float */
    private $temperature;

    /** @var float|null null 表示不传递该参数（与 temperature 二选一） */
    private $topP;

    /** @var int */
    private $topK;

    /** @var bool */
    private $enableThinking;

    /**
     * @param string $apiKey   DashScope API Key
     * @param array  $options  可选配置：
     *                         - base_url       string  API 端点基础 URL
     *                         - model          string  模型名称
     *                         - timeout        int     HTTP 请求超时秒数
     *                         - temperature    float   采样温度 [0, 2]，默认 0
     *                         - top_p          float   核采样阈值 (0, 1]，与 temperature 二选一
     *                         - top_k          int     候选 Token 数量，默认 20
     *                         - enable_thinking bool   是否开启混合思考模式，默认 false
     */
    public function __construct(string $apiKey, array $options = [])
    {
        if (empty($apiKey)) {
            throw new \InvalidArgumentException('API Key 不能为空');
        }

        $this->apiKey          = $apiKey;
        $this->baseUrl         = rtrim($options['base_url'] ?? self::DEFAULT_BASE_URL, '/');
        $this->model           = $options['model']           ?? self::DEFAULT_MODEL;
        $this->timeout         = (int)($options['timeout']   ?? self::DEFAULT_TIMEOUT);
        $this->temperature     = (float)($options['temperature'] ?? self::DEFAULT_TEMPERATURE);
        $this->topP            = isset($options['top_p']) ? (float)$options['top_p'] : null;
        $this->topK            = (int)($options['top_k']    ?? self::DEFAULT_TOP_K);
        $this->enableThinking  = (bool)($options['enable_thinking'] ?? false);
    }

    public function getApiKey(): string
    {
        return $this->apiKey;
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function getModel(): string
    {
        return $this->model;
    }

    public function getTimeout(): int
    {
        return $this->timeout;
    }

    public function getTemperature(): float
    {
        return $this->temperature;
    }

    /** @return float|null */
    public function getTopP(): ?float
    {
        return $this->topP;
    }

    public function getTopK(): int
    {
        return $this->topK;
    }

    public function isEnableThinking(): bool
    {
        return $this->enableThinking;
    }
}

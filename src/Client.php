<?php

namespace Qwen\ImageOcr;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\RequestException;
use Qwen\ImageOcr\Exception\ApiException;
use Qwen\ImageOcr\Exception\OcrException;
use Qwen\ImageOcr\OcrType\OcrTypeInterface;
use Qwen\ImageOcr\Parser\JsonParser;
use Qwen\ImageOcr\Prompt\PromptBuilder;

/**
 * 通义千问视觉 OCR 客户端
 *
 * 使用示例：
 * ```php
 * $client = new Client('sk-xxxxxxxx');
 * $result = $client->recognize('https://example.com/image.jpg');
 * echo $result->toJson();
 * ```
 */
class Client
{
    /** @var Config */
    private $config;

    /** @var HttpClient */
    private $http;

    /** @var PromptBuilder */
    private $promptBuilder;

    /** @var JsonParser */
    private $parser;

    /**
     * @param string|Config $apiKeyOrConfig API Key 字符串或 Config 实例
     * @param array         $options        当第一个参数为字符串时，透传给 Config 的选项
     */
    public function __construct($apiKeyOrConfig, array $options = [])
    {
        if ($apiKeyOrConfig instanceof Config) {
            $this->config = $apiKeyOrConfig;
        } else {
            $this->config = new Config((string)$apiKeyOrConfig, $options);
        }

        $this->http          = $this->buildHttpClient();
        $this->promptBuilder = new PromptBuilder();
        $this->parser        = new JsonParser();
    }

    /**
     * 识别图片中的文字并返回结构化结果
     *
     * @param string $imageUrl 图片 URL 或 base64 data URI（data:image/jpeg;base64,...）
     * @return OcrResult
     * @throws ApiException  API 请求失败时抛出
     * @throws OcrException  JSON 解析失败时抛出
     */
    public function recognize(string $imageUrl): OcrResult
    {
        $messages = $this->promptBuilder->build($imageUrl);
        $response = $this->callApi($messages);

        $rawText = $this->extractContent($response);
        $data    = $this->parser->parse($rawText);

        return new OcrResult($rawText, $data, $response);
    }

    /**
     * 使用自定义 Prompt 识别图片
     *
     * @param string $imageUrl   图片 URL 或 base64 data URI
     * @param string $instruction 自定义指令文本
     * @return OcrResult
     */
    public function recognizeWithPrompt(string $imageUrl, string $instruction): OcrResult
    {
        $builder  = new PromptBuilder($instruction);
        $messages = $builder->build($imageUrl);
        $response = $this->callApi($messages);

        $rawText = $this->extractContent($response);
        $data    = $this->parser->parse($rawText);

        return new OcrResult($rawText, $data, $response);
    }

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

        // 业务类型后处理（如清洗噪音字符）
        $data = $type->processResult($data);

        return new OcrResult($rawText, $data, $response);
    }

    /**
     * 替换默认 PromptBuilder（用于高级定制）
     */
    public function setPromptBuilder(PromptBuilder $builder): self
    {
        $this->promptBuilder = $builder;
        return $this;
    }

    /**
     * 替换默认 HttpClient（用于测试或代理场景）
     */
    public function setHttpClient(HttpClient $client): self
    {
        $this->http = $client;
        return $this;
    }

    // -------------------------------------------------------------------------
    // 内部方法
    // -------------------------------------------------------------------------

    /**
     * 调用 DashScope Chat Completions API
     *
     * @param array $messages OpenAI 兼容格式的 messages 数组
     * @return array 解码后的响应数组
     * @throws ApiException
     */
    private function callApi(array $messages): array
    {
        $payload = [
            'model'       => $this->config->getModel(),
            'messages'    => $messages,
            'temperature' => $this->config->getTemperature(),
            'top_k'       => $this->config->getTopK(),
        ];

        // top_p 与 temperature 二选一，仅在显式配置时传递
        if ($this->config->getTopP() !== null) {
            $payload['top_p'] = $this->config->getTopP();
        }

        // enable_thinking 仅在开启时传递，避免不支持该参数的模型报错
        if ($this->config->isEnableThinking()) {
            $payload['enable_thinking'] = true;
        }

        try {
            $response = $this->http->post(
                $this->config->getBaseUrl() . '/chat/completions',
                [
                    'json'    => $payload,
                    'headers' => [
                        'Authorization' => 'Bearer ' . $this->config->getApiKey(),
                        'Content-Type'  => 'application/json',
                    ],
                ]
            );
        } catch (RequestException $e) {
            $statusCode = $e->hasResponse() ? $e->getResponse()->getStatusCode() : 0;
            $body       = $e->hasResponse() ? (string)$e->getResponse()->getBody() : '';
            throw new ApiException(
                'API 请求失败：' . $e->getMessage(),
                $statusCode,
                $body,
                $e
            );
        }

        $body = (string)$response->getBody();
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new ApiException('API 响应不是合法的 JSON：' . $body, $response->getStatusCode(), $body);
        }

        return $data;
    }

    /**
     * 从 API 响应中提取模型生成的文本内容
     *
     * @throws ApiException 当响应结构不符合预期时抛出
     */
    private function extractContent(array $response): string
    {
        $content = $response['choices'][0]['message']['content'] ?? null;

        if ($content === null) {
            // 检查是否有错误信息
            $errorMsg = $response['error']['message'] ?? '未知错误';
            throw new ApiException('API 响应中缺少 content 字段：' . $errorMsg, 0, json_encode($response));
        }

        return (string)$content;
    }

    /**
     * 构建 Guzzle HTTP 客户端
     */
    private function buildHttpClient(): HttpClient
    {
        return new HttpClient([
            'timeout'         => $this->config->getTimeout(),
            'connect_timeout' => 10,
            'http_errors'     => true,
        ]);
    }
}

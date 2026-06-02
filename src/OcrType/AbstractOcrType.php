<?php

namespace Qwen\ImageOcr\OcrType;

/**
 * OCR 业务类型抽象基类
 *
 * 提供默认的系统提示词实现，子类只需实现
 * getUserPrompt() 和 getTypeName() 两个方法。
 */
abstract class AbstractOcrType implements OcrTypeInterface
{
    /**
     * 默认系统提示词：通用证件 OCR 助手角色描述
     * 子类可覆盖此方法以提供更具针对性的角色描述
     */
    public function getSystemPrompt(): string
    {
        return '你是一个专业的证件 OCR 识别助手，擅长从图片中精确提取结构化信息。'
             . '请严格按照要求的 JSON 格式输出识别结果，不要包含任何额外说明或 Markdown 代码块标记。';
    }

    /**
     * 返回用户提示词，由子类实现
     */
    abstract public function getUserPrompt(): string;

    /**
     * 返回证件类型标识符，由子类实现
     */
    abstract public function getTypeName(): string;

    /**
     * {@inheritdoc}
     *
     * 默认不做任何处理，子类可覆盖以实现自定义清洗/规范化逻辑。
     */
    public function processResult(array $data): array
    {
        return $data;
    }
}

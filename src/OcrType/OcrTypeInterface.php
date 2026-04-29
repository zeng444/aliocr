<?php

namespace Qwen\ImageOcr\OcrType;

/**
 * OCR 业务类型接口
 *
 * 所有证件类型对象必须实现此接口，封装该证件专属的
 * 系统提示词、用户提示词和类型标识符。
 */
interface OcrTypeInterface
{
    /**
     * 返回系统提示词（role: system 消息内容）
     * 告知模型当前识别的证件类型和角色定位
     */
    public function getSystemPrompt(): string;

    /**
     * 返回用户提示词（role: user 消息中的文本指令）
     * 包含具体的字段提取指令和 JSON 输出格式要求
     */
    public function getUserPrompt(): string;

    /**
     * 返回证件类型标识符（camelCase）
     * 例如：frontIdCard、backLicense、carInvoice
     */
    public function getTypeName(): string;
}

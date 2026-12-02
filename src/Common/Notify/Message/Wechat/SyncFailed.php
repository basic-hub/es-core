<?php

namespace BasicHub\EsCore\Common\Notify\Message\Wechat;

/**
 * 数据同步失败通知 - 微信普通文本格式
 */
class SyncFailed extends Notice
{
    /**
     * 失败项列表，每项包含: className, errorMessage, failedData
     * @var array
     */
    protected $items = [];

    /**
     * 服务器名称
     * @var string
     */
    protected $servername = '';

    /**
     * 项目名称
     * @var string
     */
    protected $project = '';

    protected function initialize(): void
    {
        parent::initialize();

        if (empty($this->content)) {
            $itemCount = count($this->items);
            $lines = ["【数据同步失败】"];
            $lines[] = "服务器: {$this->servername}";
            $lines[] = "项目: {$this->project}";
            $lines[] = "失败数量: {$itemCount}";
            $lines[] = "---";

            foreach ($this->items as $index => $item) {
                $num = $index + 1;
                $lines[] = "#{$num}";
                $lines[] = "类: {$item['className']}";
                $lines[] = "错误: {$item['errorMessage']}";
                $lines[] = "数据: {$item['failedData']}";
                if ($index < $itemCount - 1) {
                    $lines[] = "---";
                }
            }

            $this->content = implode("\n", $lines);
        }
    }
}

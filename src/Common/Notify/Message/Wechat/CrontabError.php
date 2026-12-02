<?php

namespace BasicHub\EsCore\Common\Notify\Message\Wechat;

/**
 * Crontab异常通知 - 微信普通文本格式
 */
class CrontabError extends Notice
{
    /**
     * 异常项列表,每项包含: id, name, message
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
            $lines = ["【Crontab异常通知】"];
            $lines[] = "服务器: {$this->servername}";
            $lines[] = "项目: {$this->project}";
            $lines[] = "异常数量: " . count($this->items);
            $lines[] = "---";
            
            foreach ($this->items as $index => $item) {
                $num = $index + 1;
                $lines[] = "#{$num}";
                $lines[] = "任务ID: {$item['id']}";
                $lines[] = "任务名称: {$item['name']}";
                $lines[] = "异常信息: {$item['message']}";
                if ($index < count($this->items) - 1) {
                    $lines[] = "---";
                }
            }
            
            $this->content = implode("\n", $lines);
        }
    }
}

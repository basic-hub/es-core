<?php

namespace BasicHub\EsCore\Common\Notify\Message\WeCom;

/**
 * Crontab异常通知 - 企业微信Markdown格式
 */
class CrontabError extends Markdown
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

    /**
     * 发生时间
     * @var string
     */
    protected $datetime = '';

    protected function initialize(): void
    {
        parent::initialize();

        if (empty($this->content)) {
            $lines = [
                '### <font color="warning">⚠️ Crontab异常通知</font>',
                '',
                "**服务器:** {$this->servername}",
                "**项目:** {$this->project}",
                "**时间:** <font color=\"comment\">{$this->datetime}</font>",
                "**异常数量:** " . count($this->items),
                '',
                '---',
                '',
            ];
            
            foreach ($this->items as $index => $item) {
                $num = $index + 1;
                $lines[] = "**#{$num}**";
                $lines[] = "**任务ID:** `{$item['id']}`";
                $lines[] = "**任务名称:** `{$item['name']}`";
                $lines[] = "**异常信息:** <font color=\"warning\">{$item['message']}</font>";
                if ($index < count($this->items) - 1) {
                    $lines[] = '';
                    $lines[] = '---';
                    $lines[] = '';
                }
            }
            
            $this->content = implode("\n", $lines);
        }
    }
}

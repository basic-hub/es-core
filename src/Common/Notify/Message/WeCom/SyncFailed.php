<?php

namespace BasicHub\EsCore\Common\Notify\Message\WeCom;

/**
 * 数据同步失败通知 - 企业微信Markdown格式
 */
class SyncFailed extends Markdown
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
                '### <font color="warning">⚠️ 数据同步失败</font>',
                '',
                "**服务器：** {$this->servername}",
                "**项目：** {$this->project}",
                "**时间：** <font color=\"comment\">{$this->datetime}</font>",
                "**失败数量：** " . count($this->items),
                '',
                '---',
                '',
            ];
            
            foreach ($this->items as $index => $item) {
                $num = $index + 1;
                $lines[] = "**#{$num}**";
                $lines[] = "**同步类：** `{$item['className']}`";
                $lines[] = "**错误信息：** <font color=\"warning\">{$item['errorMessage']}</font>";
                $lines[] = "**失败数据：**";
                $lines[] = "```json";
                $lines[] = $item['failedData'];
                $lines[] = "```";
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

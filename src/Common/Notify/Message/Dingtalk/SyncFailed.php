<?php

namespace BasicHub\EsCore\Common\Notify\Message\Dingtalk;

/**
 * 数据同步失败通知 - 钉钉Markdown格式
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
        
        if (empty($this->title)) {
            $this->title = '数据同步失败';
        }

        if (empty($this->text)) {
            $lines = [
                '### **⚠️ 数据同步失败**',
                '---',
                "- **服务器：** {$this->servername}",
                "- **项目：** {$this->project}",
                "- **时间：** {$this->datetime}",
                "- **失败数量：** " . count($this->items),
                '---',
            ];
            
            foreach ($this->items as $index => $item) {
                $num = $index + 1;
                $lines[] = "#### **#{$num}**";
                $lines[] = "- **同步类：** `{$item['className']}`";
                $lines[] = "- **错误信息：** {$item['errorMessage']}";
                $lines[] = "- **失败数据：**";
                $lines[] = "```json";
                $lines[] = $item['failedData'];
                $lines[] = "```";
                if ($index < count($this->items) - 1) {
                    $lines[] = '---';
                }
            }
            
            $this->text = implode("\n\n", $lines);
        }
    }
}

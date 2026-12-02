<?php

namespace BasicHub\EsCore\Common\Notify\Message\Dingtalk;

/**
 * Crontab异常通知 - 钉钉Markdown格式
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
        
        if (empty($this->title)) {
            $this->title = 'Crontab异常通知';
        }

        if (empty($this->text)) {
            $lines = [
                '### **⚠️ Crontab异常通知**',
                '---',
                "- **服务器:** {$this->servername}",
                "- **项目:** {$this->project}",
                "- **时间:** {$this->datetime}",
                "- **异常数量:** " . count($this->items),
                '---',
            ];
            
            foreach ($this->items as $index => $item) {
                $num = $index + 1;
                $lines[] = "#### **#{$num}**";
                $lines[] = "- **任务ID:** {$item['id']}";
                $lines[] = "- **任务名称:** {$item['name']}";
                $lines[] = "- **异常信息:** {$item['message']}";
                if ($index < count($this->items) - 1) {
                    $lines[] = '---';
                }
            }
            
            $this->text = implode("\n\n", $lines);
        }
    }
}

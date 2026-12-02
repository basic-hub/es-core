<?php

namespace BasicHub\EsCore\Common\Notify\Message\Dingtalk;

/**
 * 数据删除通知 - 钉钉Markdown格式
 */
class DeleteNotice extends Markdown
{
    /**
     * 删除项列表，每项包含: className, rowCount, executedSql
     * @var array
     */
    protected $items = [];

    /**
     * 备份关键字
     * @var string
     */
    protected $backupKey = '';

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
            $this->title = '数据删除通知';
        }

        if (empty($this->text)) {
            $lines = [
                '### **ℹ️ 数据删除通知**',
                '---',
                "- **服务器：** {$this->servername}",
                "- **项目：** {$this->project}",
                "- **时间：** {$this->datetime}",
                "- **删除数量：** " . count($this->items),
                '---',
            ];
            
            foreach ($this->items as $index => $item) {
                $num = $index + 1;
                $lines[] = "#### **#{$num}**";
                $lines[] = "- **删除类：** `{$item['className']}`";
                $lines[] = "- **删除行数：** {$item['rowCount']} 行";
                $lines[] = "- **执行SQL：**";
                $lines[] = "```sql";
                $lines[] = $item['executedSql'];
                $lines[] = "```";
                if ($index < count($this->items) - 1) {
                    $lines[] = '---';
                }
            }
            
            $lines[] = '---';
            $lines[] = "💡 **误删恢复：** 如需恢复数据，请查日志关键字 `{$this->backupKey}`";
            
            $this->text = implode("\n\n", $lines);
        }
    }
}

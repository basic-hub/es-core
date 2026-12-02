<?php

namespace BasicHub\EsCore\Common\Notify\Message\Wechat;

/**
 * 数据删除通知 - 微信普通文本格式
 */
class DeleteNotice extends Notice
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

    protected function initialize(): void
    {
        parent::initialize();

        if (empty($this->content)) {
            $lines = ["【数据删除通知】"];
            $lines[] = "服务器: {$this->servername}";
            $lines[] = "项目: {$this->project}";
            $lines[] = "删除数量: " . count($this->items);
            $lines[] = "恢复关键字: {$this->backupKey}";
            $lines[] = "---";
            
            foreach ($this->items as $index => $item) {
                $num = $index + 1;
                $lines[] = "#{$num}";
                $lines[] = "类: {$item['className']}";
                $lines[] = "删除行数: {$item['rowCount']} 行";
                $lines[] = "SQL: {$item['executedSql']}";
                if ($index < count($this->items) - 1) {
                    $lines[] = "---";
                }
            }
            
            $this->content = implode("\n", $lines);
        }
    }
}

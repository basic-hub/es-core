<?php


namespace BasicHub\EsCore\Crontab;

use Cron\CronExpression;
use EasySwoole\EasySwoole\Crontab\AbstractCronTask;
use EasySwoole\EasySwoole\Task\TaskManager;
use EasySwoole\EasySwoole\Trigger;
use EasySwoole\Task\AbstractInterface\TaskInterface;
use BasicHub\EsCore\Crontab\Driver\Interfaces;
use BasicHub\EsCore\Crontab\Driver\Mysql;
use BasicHub\EsCore\Task\Crontab as CrontabTemplate;

class Crontab extends AbstractCronTask
{
    protected $tableName = 'crontab';

    public static function getRule(): string
    {
        return '* * * * *';
    }

    public static function getTaskName(): string
    {
        $arr = explode('\\', static::class);
        return end($arr);
    }

    public function onException(\Throwable $throwable, int $taskId, int $workerIndex)
    {
        Trigger::getInstance()->throwable($throwable);
        return '执行失败： ' . __CLASS__;
    }

    public function throwable($row, string $message, &$crontabErrorItems = [])
    {
        trace($message . ', task status=' . json_encode(TaskManager::getInstance()->status()), 'error');

        // 收集异常信息到引用参数
        $crontabErrorItems[] = [
            'id' => $row['id'] ?? '',
            'name' => $row['name'] ?? '',
            'message' => $message,
        ];
    }

    public function run(int $taskId, int $workerIndex)
    {
        // 使用局部变量收集异常信息,避免内存泄漏
        $crontabErrorItems = [];

        $config = config('CRONTAB');
        $Drive = $this->driver($config['driver']);
        $backupFile = $config['backup'] ?: (config('LOG.dir') . '/crontab.data');

        try {
            $list = $Drive->list();
            // 成功记录到文件, todo 运行一次的任务此时还未修改
            $this->backupFile($backupFile, $list);
        } catch (\Exception|\Throwable $e) {
            // 失败降级从文件读取
            if ( ! file_exists($backupFile) || ! ($str = file_get_contents($backupFile))) {
                // 连文件都没有，说明从未正常运行过
                throw $e;
            }
            $list = json_decode($str, true);
        }

        if (empty($list) || ! is_array($list)) {
            return;
        }

        $namespace = $config['namespace'] ?: '\\App\\Crontab';
        $namespace = rtrim($namespace, '\\') . '\\';

        $task = TaskManager::getInstance();
        foreach ($list as $value) {
            if ( ! CronExpression::isValidExpression($value['rule'])) {
                $this->throwable($value, "运行规则设置错误 {$value['rule']}", $crontabErrorItems);
                continue;
            }

            if ( ! (CronExpression::factory($value['rule'])->isDue())) {
                // 时间未到
                continue;
            }

            $args = $value['args'] ?: [];
            if (is_string($args)) {
                $args = json_decode($args, true);
            }
            if ( ! is_array($args)) {
                $this->throwable($value, "定时任务参数解析失败: args=" . var_export($value['args'], true), $crontabErrorItems);
                continue;
            }

            $runClass = ucfirst($value['eclass'] ?? '');
            if ($runClass && strpos($runClass, '\\') === false) {
                $runClass = $namespace . $runClass;
            }
            if (empty($runClass) || empty($value['method']) || ! class_exists($runClass) || ! method_exists($runClass, $value['method'])) {
                $this->throwable($value, "参数异常: run class: $runClass, run method: {$value['method']}", $crontabErrorItems);
                continue;
            }
            $value['eclass'] = $runClass;

            $instance = $this->tplInstance($value, $args);
            // 投递给异步任务
            $finish = $task->async($instance, function ($reply, $taskId, $workerIndex) use ($value) {
                trace("[CRONTAB] SUCCESS id={$value['id']}, name={$value['name']}, reply={$reply}, workerIndex={$workerIndex}, taskid={$taskId}");
            });
            // 运行一次
            $once = $config['status_once'] ?? 2;
            // 禁用状态
            $disabled = $config['status_disabled'] ?? 1;
            if ($finish > 0 && $value['status'] == $once) {
                $Drive->update($value['id'], $disabled);
            }

            $this->deliveryFinish($finish, $value, $crontabErrorItems);
        }

        // 发送Crontab异常通知
        $this->sendCrontabErrorNotification($crontabErrorItems);
    }

    /**
     * 发送Crontab异常通知
     * @param array $crontabErrorItems 异常信息列表
     */
    protected function sendCrontabErrorNotification($crontabErrorItems)
    {
        if (empty($crontabErrorItems)) {
            return;
        }

        $servname = config('SERVNAME');
        $servername = config('SERVER_NAME');
        $datetime = date('Y-m-d H:i:s');

        $messages = [];

        // 飞书卡片
        $messages[\BasicHub\EsCore\Common\Notify\NotifyFactory::PLATFORM_FEISHU] = new \BasicHub\EsCore\Common\Notify\Message\Feishu\CardCrontabError([
            'title' => 'Crontab异常',
            'servername' => $servname,
            'project' => $servername,
            'datetime' => $datetime,
            'items' => $crontabErrorItems,
            'isAtAll' => true
        ]);

        // 钉钉 Markdown
        $messages[\BasicHub\EsCore\Common\Notify\NotifyFactory::PLATFORM_DINGTALK] = new \BasicHub\EsCore\Common\Notify\Message\Dingtalk\CrontabError([
            'servername' => $servname,
            'project' => $servername,
            'datetime' => $datetime,
            'items' => $crontabErrorItems,
            'isAtAll' => true
        ]);

        // 企业微信 Markdown
        $messages[\BasicHub\EsCore\Common\Notify\NotifyFactory::PLATFORM_WECOM] = new \BasicHub\EsCore\Common\Notify\Message\WeCom\CrontabError([
            'servername' => $servname,
            'project' => $servername,
            'datetime' => $datetime,
            'items' => $crontabErrorItems,
            'isAtAll' => true
        ]);

        // 微信普通文本
        $messages[\BasicHub\EsCore\Common\Notify\NotifyFactory::PLATFORM_WECHAT] = new \BasicHub\EsCore\Common\Notify\Message\Wechat\CrontabError([
            'servername' => $servname,
            'project' => $servername,
            'items' => $crontabErrorItems,
        ]);

        notify_message_list($messages);
    }

    protected function deliveryFinish($deliveryCode, $item, &$crontabErrorItems = [])
    {
        if ($deliveryCode <= 0) {
            $this->throwable($item, "投递失败: 返回值={$deliveryCode}, id={$item['id']}, name={$item['name']}", $crontabErrorItems);
        }
    }

    protected function driver($name = 'Mysql'): Interfaces
    {
        if (empty($name)) {
            $name = Mysql::class;
        }
        // 允许自定义
        if (strpos($name, '\\') !== false) {
            $Ref = new \ReflectionClass($name);
            if ($Ref->implementsInterface(Interfaces::class)) {
                return $Ref->newInstance();
            } else {
                throw new \Exception($name . ' Please implements Interfaces');
            }
        } else {
            $Ref = new \ReflectionClass(static::class);
            $nameSpace = $Ref->getNamespaceName();
            $name = $nameSpace . '\\Driver\\' . ucfirst($name);
            if (class_exists($name)) {
                return new $name();
            } else {
                throw new \Exception("Class Not found: $name");
            }
        }
    }

    protected function backupFile($filename, $data = [])
    {
        /*
         *    mkdir(): File exists 问题出在并发竞态上：

              协程A: is_dir() → false（目录不存在）
              协程B: is_dir() → false（目录不存在）
              协程A: mkdir()  → 成功
              协程B: mkdir()  → 失败！File exists

              两个协程同时通过了 is_dir 检查，然后都去执行 mkdir，第二个就报错了。

              而 createDirectory 里虽然有 try/catch，但它 catch 的是 \Throwable，mkdir(): File exists 是一个 PHP Warning，不是异常，所以 catch 捕获不到，Warning 会被上层的错误处理器（EasySwoole 的 Trigger）记录为错误。

              真正的修复应该是：忽略这个 Warning，或者在 mkdir 后再做一次 is_dir 兜底判断。最简单的方案是用 @mkdir 抑制 Warning，但那是在 createDirectory 里改。

              在当前代码层面，最直接的修复是：
              @mkdir 抑制 Warning，并发时多个协程同时 mkdir 只有一个成功，其余静默失败。之后再用 is_dir 确认目录确实存在才写文件，这样无论哪个协程"赢得"了 mkdir，后续写文件都能正常执行。
        */
        $dir = dirname($filename);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (is_dir($dir)) {
            $fp = fopen($filename, 'w+');
            fwrite($fp, json_encode($data, JSON_UNESCAPED_UNICODE));
            fclose($fp);
        }
    }

    /**
     * 模板实例
     * @param array $row 单个crontab行
     * @param array $params 模板类实例化参数
     * @return TaskInterface
     */
    protected function tplInstance($row = [], $params = []): TaskInterface
    {
        $dftTpl = CrontabTemplate::class;
        $className = $row['rclass'] ?: $dftTpl;
        // 默认命名空间，跟随CrontabTemplate
        if (strpos($className, '\\') === false) {
            $Ref = new \ReflectionClass($dftTpl);
            $nameSpace = $Ref->getNamespaceName();
            $className = $nameSpace . '\\' . ucfirst($className);
        }

        $RefFull = new \ReflectionClass($className);
        if ($RefFull->implementsInterface(TaskInterface::class)) {
            return $RefFull->newInstance($row, $params);
        } else {
            trace("$className 异步任务模板未实现TaskInterface接口, 已使用默认模板", 'error');
            return new $dftTpl($row, $params);
        }
    }
}

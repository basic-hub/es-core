<?php

namespace BasicHub\EsCore\Common\CloudLib\Email;

use AlibabaCloud\SDK\Dm\V20151123\Dm;
use AlibabaCloud\SDK\Dm\V20151123\Models\SingleSendMailRequest;
use AlibabaCloud\Tea\Exception\TeaError;
use AlibabaCloud\Tea\Utils\Utils\RuntimeOptions;
use Darabonba\OpenApi\Models\Config;

/**
 * composer require alibabacloud/dm-20151123
 * @document https://help.aliyun.com/document_detail/29444.html?spm=a2c4g.29443.0.0.5bfa4b41Fus03q
 */
class Alibaba extends Base
{
    protected $accessKeyId = '';

    protected $accessKeySecret = '';

    protected $endpoint = 'dm.aliyuncs.com';

    protected $accountName = '';

    protected $subject = '';

    protected $htmlBody = '';

    protected $addressType = 0;

    protected $toAddress = '';

    public function send($to = [], array $params = [])
    {
        if ($this->isdebug) {
            trace(__METHOD__ . ', to=' . var_export($to, true) . ', params=' . var_export($params, true));
            return true;
        }

        if (is_string($to)) {
            $to = [$to];
        }
        $this->toAddress = implode(',', $to);
        $this->htmlBody = sprintf($this->htmlBody, ...$params);

        $log = repeat_array_keys(get_object_vars($this), ['accessKeyId', 'accessKeySecret'], 5);
        $endFn = http_tracker('SDK:EMAIL', [
            'url' => '__ALI_EMAIL__',
            'POST' => $log,
            'method' => 'POST',
        ]);

        try {
            $Runtime = new RuntimeOptions();
            $Request = new SingleSendMailRequest([
                'accountName' => $this->firstFromAddress ?: $this->accountName,
                'addressType' => $this->addressType,
                'toAddress' => $this->toAddress,
                'subject' => $this->getSubject($this->subject),
                'htmlBody' => $this->htmlBody,
            ]);
            $Config = new Config([
                "accessKeyId" => $this->accessKeyId,
                "accessKeySecret" => $this->accessKeySecret
            ]);
            // 访问的域名
            $Config->endpoint = $this->endpoint;
            $Client = new Dm($Config);

            $resp = $Client->singleSendMailWithOptions($Request, $Runtime);

            $arr = $resp->toMap();
            $endFn($arr, 200);

            $isSuccess = $resp->body->code === 'OK';

            if ( ! $isSuccess) {
                notify_text('阿里云邮件发送失败1: ' . $resp->body->message);
            }
            return $isSuccess;
        } catch (\Exception $error) {
            if ( ! ($error instanceof TeaError)) {
                $error = new TeaError([], $error->getMessage(), $error->getCode(), $error);
            }
            is_callable($endFn) && $endFn($error->__toString(), $error->getCode());
            $msg = "阿里云邮件发送失败: " . $error->__toString() . ", 收件地址：{$this->toAddress}";
            trace($msg, 'error');
            if (!in_array($error->getCode(), [
                'InvalidReceiverName.Malformed',
                'InvalidMailAddress.NotFound',
                'InvalidReceiver.NotFound',
                'InvalidToAddress',
                'InvalidToAddress.Spam'
            ])) {
                notify_text($msg);
            }
            return false;
        }
    }
}

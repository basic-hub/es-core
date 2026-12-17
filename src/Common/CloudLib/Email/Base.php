<?php

namespace BasicHub\EsCore\Common\CloudLib\Email;

use EasySwoole\Spl\SplBean;

abstract class Base  extends SplBean implements EmailInterface
{
    /**
     * 高优先级的邮件发信地址
     * 非云商API参数，因为不同云商参数名称不同，为了让外部能快速覆盖配置值，而无需关心是哪个云商以及参数名。
     * 有些场景需要根据不同参数使用不同的发信域名。
     * @var string
     */
    protected $firstFromAddress = '';

    /**
     * 如果默认的模板id和邮件主题配置为数组，则此key决定使用哪个模板
     *
     * 'subject' => [
          // 主题-简中
          'verify_code_zh' => '您的邮箱验证码',
          // 主题-繁中
          'verify_code_tw' => '您的電子郵件驗證碼',
          // 主题-英文
          'verify_code_en' => 'Your verification code',
          // 主题-韩文
          'verify_code_ko' => '[서비스명] 이메일 인증번호 안내',
          // 主题-日文
          'verify_code_ja' => '【サービス名】メール認証コードのお知らせ',
      ],
      'templateId' => [
          // 验证码-简中
          'verify_code_zh' => 0,
          // 验证码-繁中
          'verify_code_tw' => 0,
          // 验证码-英文
          'verify_code_en' => 0,
          // 验证码-韩文
          'verify_code_ko' => 0,
          // 验证码-日文
          'verify_code_ja' => 0,
      ],
     *
     * 简单使用示例： email(['templateKey' => 'verify_code_en'])->send()
     * @var string|int
     */
    protected $templateKey = '';

    /**
     * 是否开发环境模式，为true则仅记录&输出，不会真实发送
     * @var bool
     */
    protected $isdebug = false;

    /**
     * 获取邮件主题
     * subject 配置为数组时，根据 templateKey 选取对应值；否则直接返回
     * @param string|array $subjectConfig
     * @return mixed
     */
    protected function getSubject($subjectConfig)
    {
        return $this->getConfigByKey($subjectConfig);
    }

    /**
     * 获取模板id
     * templateId 配置为数组时，根据 templateKey 选取对应值；否则直接返回
     * @param string|int|array $tplConfig
     * @return mixed
     */
    protected function getTplId($tplConfig)
    {
        return $this->getConfigByKey($tplConfig);
    }

    /**
     * 按 templateKey 从多语言配置中取值
     * @param array|string|int $config
     * @return mixed
     */
    protected function getConfigByKey($config)
    {
        if (!is_array($config)) {
            return $config;
        }

        return $config[$this->templateKey] ?? null;
    }

}

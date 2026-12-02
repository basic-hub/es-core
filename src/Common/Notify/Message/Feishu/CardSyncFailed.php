<?php

namespace BasicHub\EsCore\Common\Notify\Message\Feishu;

/**
 * 数据同步失败通知卡片
 * @document https://open.feishu.cn/cardkit/editor
 */
class CardSyncFailed extends Base
{
    /**
     * 标题栏颜色
     * @var string
     */
    protected $titleColor = 'orange';

    /**
     * 失败项列表，每项包含: className, errorMessage, failedData
     * @var array
     */
    protected $items = [];

    /**
     * 发生时间
     * @var string
     */
    protected $datetime = '';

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

    public function fullData()
    {
        $atAllText = [
            'tag' => 'div',
            'text' => [
                'tag' => 'lark_md',
                'content' => $this->getAtText(),
            ],
        ];

        $elements = [
            [
                "tag" => "column_set",
                "flex_mode" => "none",
                "background_style" => "default",
                "columns" => [
                    [
                        "tag" => "column",
                        "width" => "weighted",
                        "vertical_align" => "top",
                        "elements" => [
                            [
                                "tag" => "markdown",
                                "content" => "**服务器：**\n{$this->servername}",
                                "text_align" => "left",
                                "text_size" => "normal"
                            ]
                        ],
                        "weight" => 1
                    ],
                    [
                        "tag" => "column",
                        "width" => "weighted",
                        "vertical_align" => "top",
                        "elements" => [
                            [
                                "tag" => "markdown",
                                "content" => "**项目：**\n{$this->project}",
                                "text_align" => "left",
                                "text_size" => "normal"
                            ]
                        ],
                        "weight" => 1
                    ]
                ],
                "margin" => "16px 0px 0px 0px"
            ],
            [
                "tag" => "column_set",
                "flex_mode" => "none",
                "background_style" => "default",
                "columns" => [
                    [
                        "tag" => "column",
                        "width" => "weighted",
                        "vertical_align" => "top",
                        "elements" => [
                            [
                                "tag" => "markdown",
                                "content" => "**时间：**\n{$this->datetime}",
                                "text_align" => "left",
                                "text_size" => "normal"
                            ]
                        ],
                        "weight" => 1
                    ],
                    [
                        "tag" => "column",
                        "width" => "weighted",
                        "vertical_align" => "top",
                        "elements" => [
                            [
                                "tag" => "markdown",
                                "content" => "**失败数量：**\n" . count($this->items),
                                "text_align" => "left",
                                "text_size" => "normal"
                            ]
                        ],
                        "weight" => 1
                    ]
                ],
                "margin" => "16px 0px 0px 0px"
            ],
            [
                "tag" => "hr"
            ]
        ];

        // 添加每个失败项
        foreach ($this->items as $index => $item) {
            $num = $index + 1;
            $elements[] = [
                "tag" => "markdown",
                "content" => "**#{$num}**",
                "text_size" => "normal"
            ];
            $elements[] = [
                "tag" => "div",
                "text" => [
                    "tag" => "plain_text",
                    "content" => "同步类: {$item['className']}",
                    "text_size" => "normal",
                    "text_align" => "left",
                ],
                "icon" => [
                    "tag" => "standard_icon",
                    "token" => "data-usage_outlined",
                    "color" => "orange"
                ]
            ];
            $elements[] = [
                "tag" => "div",
                "text" => [
                    "tag" => "plain_text",
                    "content" => "错误: {$item['errorMessage']}",
                    "text_size" => "normal",
                    "text_align" => "left",
                ],
                "icon" => [
                    "tag" => "standard_icon",
                    "token" => "close-circle_outlined",
                    "color" => "red"
                ]
            ];
            $elements[] = [
                "tag" => "note",
                "elements" => [
                    [
                        "tag" => "plain_text",
                        "content" => "失败数据: {$item['failedData']}"
                    ]
                ]
            ];
            
            // 不是最后一项时添加分隔线
            if ($index < count($this->items) - 1) {
                $elements[] = ["tag" => "hr"];
            }
        }

        if ($this->isAtAll) {
            $elements[] = $atAllText;
        }

        $data = [
            "i18n_elements" => [
                "zh_cn" => $elements
            ],
            "i18n_header" => [
                "zh_cn" => [
                    "title" => [
                        "tag" => "plain_text",
                        "content" => $this->title
                    ],
                    "template" => $this->titleColor,
                    "ud_icon" => [
                        "tag" => "standard_icon",
                        "token" => "warning_outlined"
                    ]
                ]
            ]
        ];

        return [
            'msg_type' => 'interactive',
            'card' => $data,
        ];
    }
}

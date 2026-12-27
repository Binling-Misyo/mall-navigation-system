<?php

declare(strict_types=1);

/**
 * 配置模板：复制为 config.php 后按实际环境修改。
 * aes_key 生成：php -r "echo base64_encode(random_bytes(32));"
 */
return [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'mall_navigation',
        'user'    => 'root',
        'pass'    => 'your_password',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'debug'   => false,
        'aes_key' => '请替换为 32 字节随机数的 base64',
    ],
    'upload' => [
        'avatar_max'    => 2 * 1024 * 1024,
        'logo_max'      => 2 * 1024 * 1024,
        'shop_img_max'  => 5 * 1024 * 1024,
        'product_img_max' => 2 * 1024 * 1024,
        'max_images'    => 20,
    ],
];

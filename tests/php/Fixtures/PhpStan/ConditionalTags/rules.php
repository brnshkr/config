<?php

declare(strict_types=1);

use Brnshkr\Config\PhpStan\Rule\SuperglobalUsageRule;

return [
    'conditionalTags' => [
        SuperglobalUsageRule::class => [
            'phpstan.rules.rule' => true,
        ],
    ],
];

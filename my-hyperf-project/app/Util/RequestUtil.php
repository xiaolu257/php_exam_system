<?php

declare(strict_types=1);

namespace App\Util;

class RequestUtil
{
    /**
     * 将前端字段名转换为数据库字段名
     */
    public static function requestParamMap(array $fieldMap, string &...$fields): void
    {
        foreach ($fields as &$field) {
            if (isset($fieldMap[$field])) {
                $field = $fieldMap[$field];
            }
        }
    }
}
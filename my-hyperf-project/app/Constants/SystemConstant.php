<?php

namespace App\Constants;

class SystemConstant
{
    /**
     * 系统超级管理员角色
     */
    public const SUPER_ADMIN = 'superAdmin';

    /**
     * 系统保留角色白名单
     */
    public const SYSTEM_ROLE_CODES = [
        self::SUPER_ADMIN,
    ];
}
<?php

declare(strict_types=1);

namespace App\Request;

use Hyperf\Validation\Request\FormRequest;

class RolePermissionRequest extends FormRequest
{

    public const SCENE_GET_ONE_PAGE = 'getOnePage';
    public const SCENE_ADD = 'add';
    public const SCENE_DELETE = 'delete';
    public const SCENE_GET_ROLE_PERMISSIONS_BY_ROLE = 'getRolePermissionsByRole';

    public function authorize(): bool
    {
        return true;
    }

    protected array $scenes = [
        self::SCENE_GET_ONE_PAGE => [
            'page'           => 'required|integer|min:1',
            'orderBy'        => 'string|in:id,role_id,role_code,role_description,permission_id,permission_code,permission_description,path,method,created_at,updated_at',
            'orderDirection' => 'string|in:asc,desc',
            'searchField'    => 'string|in:id,role_id,role_code,role_description,permission_id,permission_code,permission_description,path,method',
            'searchValue'    => 'required_with:searchField|string|max:100',
        ],

        self::SCENE_ADD => [
            'role_id'          => 'required|integer:strict|min:1',
            'permission_ids'   => 'required|array',
            'permission_ids.*' => 'integer:strict|gt:0',
        ],

        self::SCENE_DELETE => [
            'permission_ids'   => 'required|array',
            'permission_ids.*' => 'integer:strict|gt:0',
            'role_id'          => 'required|integer:strict|min:1',
        ],

        self::SCENE_GET_ROLE_PERMISSIONS_BY_ROLE => [
            'role_id'        => 'required|integer|min:1',
            'assign_status'  => 'required|string|in:assigned,unassigned',
            'page'           => 'required|integer|min:1',
            'orderBy'        => 'string|in:id,code,description,path,method',
            'orderDirection' => 'string|in:asc,desc',
            'searchField'    => 'string|in:id,code,description,path,method',
            'searchValue'    => 'required_with:searchField|string|max:100',
        ],
    ];

    public function rules(): array
    {
        return [

        ];
    }

    public function attributes(): array
    {
        return [
            'page'           => '页码',
            'orderBy'        => '排序字段',
            'orderDirection' => '排序方向',
            'searchField'    => '搜索字段',
            'searchValue'    => '搜索值',
            'ids'            => 'ID列表',
            'ids.*'          => 'ID列表的每一项ID',
            'role_id'        => '关联角色',
            'permission_id'  => '关联权限',
        ];
    }

    public function messages(): array
    {
        return [

        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Request;

use Hyperf\Validation\Request\FormRequest;

class UserRequest extends FormRequest
{
    public const SCENE_GET_ONE_PAGE = 'getOnePage';
    public const SCENE_ADD = 'add';
    public const SCENE_UPDATE = 'update';
    public const SCENE_LOGIN = 'login';
    public const SCENE_REGISTER = 'register';
    public const SCENE_GET_USER_AVATAR = 'getUserAvatar';
    public const SCENE_GET_USER_AVATAR_THUMB = 'getUserAvatarThumb';
    public const SCENE_UPDATE_PROFILE = 'updateProfile';
    public const SCENE_CHANGE_PASSWORD = 'changePassword';

    public function authorize(): bool
    {
        return true;
    }

    protected array $scenes = [
        self::SCENE_GET_ONE_PAGE          => [
            'page'           => 'required|integer|min:1',
            'orderBy'        => 'sometimes|required|string|in:id,username,nickname,status,role_code,role_description,created_at,updated_at',
            'orderDirection' => 'string|in:asc,desc',
            'searchField'    => 'sometimes|required|string|in:id,username,nickname,status,role_code,role_description',
            'searchValue'    => 'required_with:searchField|string|max:100',
        ],
        self::SCENE_UPDATE                => [
            'id'     => 'required|integer:strict|min:1',
            'status' => 'required|integer:strict|in:0,1',
        ],
        self::SCENE_LOGIN                 => [
            'username' => 'required|string|min:6|max:20',
            'password' => 'required|string|min:6|max:20',
            'captcha'  => 'required|string|min:1|max:20',
        ],
        self::SCENE_REGISTER              => [
            'username' => 'required|string|min:6|max:20',
            'password' => 'required|string|min:6|max:20',
            'nickname' => 'required|string|min:2|max:20',
            'avatar'   => 'image|max:2048',
        ],
        self::SCENE_ADD                   => [
            'username' => 'required|string|min:6|max:20',
            'password' => 'required|string|min:6|max:20',
            'nickname' => 'required|string|min:2|max:20',
            'role_id'  => 'required|integer:strict|min:1',
        ],
        self::SCENE_GET_USER_AVATAR       => [
            'avatarUrl' => 'required|string',
        ],
        self::SCENE_GET_USER_AVATAR_THUMB => [
            'avatarUrl' => 'required|string',
        ],
        self::SCENE_UPDATE_PROFILE        => [
            'nickname' => 'required_without:avatar|filled|string|min:2|max:20',
            'avatar'   => 'required_without:nickname|filled|image|max:2048',
        ],
        self::SCENE_CHANGE_PASSWORD       => [
            'oldPassword'     => 'required|string|min:6|max:20',
            'newPassword'     => 'required|string|min:6|max:20|different:oldPassword',
            'confirmPassword' => 'required|string|min:6|max:20|same:newPassword',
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
            'username'        => '账号',
            'password'        => '密码',
            'nickname'        => '昵称',
            'avatar'          => '头像',
            'oldPassword'     => '旧密码',
            'newPassword'     => '新密码',
            'confirmPassword' => '确认密码',
            'orderBy'         => '排序依据',
            'searchField'     => '搜索依据',
        ];
    }

    public function messages(): array
    {
        return [
            'orderBy.required'     => ':attribute必须是非空字符串',
            'searchField.required' => ':attribute必须是非空字符串',
            'avatar.filled'        => '上传的头像不能为空',
        ];
    }
}

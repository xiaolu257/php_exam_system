<?php

declare(strict_types=1);

namespace App\Controller\RBAC;

use App\Annotation\SystemPermission;
use App\Constants\SystemConstant;
use App\Model\Role;
use App\Model\User;
use App\Model\UserRole;
use App\Request\UserRequest;
use App\Util\RequestUtil;
use Hyperf\Database\Model\Builder;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Annotation\PutMapping;
use Hyperf\HttpServer\Contract\ResponseInterface;
use Hyperf\Validation\Annotation\Scene;

#[Controller(prefix: 'user')]
class UserController
{
    #[GetMapping('')]
    #[SystemPermission]
    #[Scene(UserRequest::SCENE_GET_ONE_PAGE)]
    public function paginate(UserRequest $request, ResponseInterface $response): \Psr\Http\Message\ResponseInterface
    {
        $validated = $request->validated();

        $page = (int)$validated['page'];
        $orderBy = $validated['orderBy'] ?? 'id';
        $orderDirection = $validated['orderDirection'] ?? 'asc';
        $searchField = $validated['searchField'] ?? '';
        $searchValue = $validated['searchValue'] ?? '';

        RequestUtil::requestParamMap([
            'role_code'        => 'roles.code',
            'role_description' => 'roles.description',
        ], $searchField, $orderBy);

        $paginator = User::query()->orderBy($orderBy, $orderDirection)
                         ->leftJoin('user_roles', 'user_roles.user_id', '=', 'users.id')
                         ->leftJoin('roles', 'roles.id', '=', 'user_roles.role_id')
                         ->when($searchField && $searchValue,
                             function (Builder $query) use ($searchField, $searchValue) {
                                 if (is_numeric($searchValue)) {
                                     $query->where($searchField, $searchValue);
                                 } else {
                                     $query->where($searchField, 'like', "%{$searchValue}%");
                                 }
                             })
                         ->paginate(15, [
                             'users.id',
                             'username',
                             'nickname',
                             'avatar_url',
                             'status',
                             'roles.code as role_code',
                             'roles.description as role_description',
                             'users.created_at',
                             'users.updated_at',
                         ], 'page', $page);

        return $response->json([
            'data'      => $paginator->items(),
            'last_page' => $paginator->lastPage(),
            'total'     => $paginator->total(),
        ]);
    }

    #[PostMapping('')]
    #[SystemPermission]
    #[Scene(UserRequest::SCENE_ADD)]
    public function add(UserRequest $request, ResponseInterface $response): \Psr\Http\Message\ResponseInterface
    {
        $validatedData = $request->validated();

        $roleId = $validatedData['role_id'];
        //不允许新建系统白名单角色的用户
        $roleCode = Role::query()->where('id', $roleId)
                        ->value('code');
        if ((in_array($roleCode, SystemConstant::SYSTEM_ROLE_CODES, true))) {
            return $response->json(['msg' => '无权创建系统白名单角色的用户！'])->withStatus(403);
        }
        $user = new User();
        $user->username = $validatedData['username'];
        $user->password = password_hash($validatedData['password'], PASSWORD_DEFAULT);
        $user->nickname = $validatedData['nickname'];
        $user->save();


        $userRole = new UserRole();
        $userRole->user_id = $user->id;
        $userRole->role_id = $roleId;
        $userRole->save();
        return $response->json(['msg' => '注册成功']);
    }

    #[PutMapping('')]
    #[SystemPermission]
    #[Scene(UserRequest::SCENE_UPDATE)]
    public function update(UserRequest $request, ResponseInterface $response): \Psr\Http\Message\ResponseInterface
    {
        $validatedData = $request->validated();

        $id = $validatedData['id'];
        $status = $validatedData['status'];

        $user = User::query()->find($id);
        if (!$user) {
            return $response->json(['msg' => '用户不存在'])->withStatus(404);
        }
        //不允许修改系统白名单角色的用户
        $roleCode = UserRole::query()->where('user_id', $id)
                            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                            ->value('roles.code');
        if ((in_array($roleCode, SystemConstant::SYSTEM_ROLE_CODES, true))) {
            return $response->json(['msg' => '无法修改系统白名单角色的用户数据！'])->withStatus(403);
        }
        $user->status = $status;
        $user->save();
        return $response->json(['msg' => '修改用户信息成功']);
    }
}

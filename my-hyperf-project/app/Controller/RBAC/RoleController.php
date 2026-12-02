<?php

declare(strict_types=1);

namespace App\Controller\RBAC;

use App\Annotation\AuthOnly;
use App\Model\Role;
use App\Model\RoleMenu;
use App\Model\RolePermission;
use App\Model\UserRole;
use App\Request\RoleRequest;
use App\Util\DeleteResultUtil;
use Hyperf\Database\Model\Builder;
use Hyperf\DbConnection\Db;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\DeleteMapping;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Annotation\PutMapping;
use Hyperf\HttpServer\Contract\ResponseInterface;
use Hyperf\Validation\Annotation\Scene;

#[Controller(prefix: 'role')]
class RoleController
{
    #[GetMapping('selector')]
    #[AuthOnly]
    public function rolesSelector(ResponseInterface $response): \Psr\Http\Message\ResponseInterface
    {
        $data = Role::query()->get([
            'id as value',
            Db::raw("CONCAT(code, '（', description, '）') as label"),
        ]);;
        return $response->json($data->toArray());
    }

    #[GetMapping('')]
    #[AuthOnly]
    //#[Permission('menu:paginate', '获取角色分页数据，支持模糊查询')]
    #[Scene(RoleRequest::SCENE_GET_ONE_PAGE)]
    public function paginate(RoleRequest $request, ResponseInterface $response): \Psr\Http\Message\ResponseInterface
    {
        $validated = $request->validated();

        $page = (int)$validated['page'];
        $orderBy = $validated['orderBy'] ?? 'id';
        $orderDirection = $validated['orderDirection'] ?? 'asc';
        $searchField = $validated['searchField'] ?? null;
        $searchValue = $validated['searchValue'] ?? null;

        $paginator = Role::query()->orderBy($orderBy, $orderDirection)
                         ->when(!is_null($searchField) && !is_null($searchValue),
                             function (Builder $query) use ($searchField, $searchValue) {
                                 $query->where($searchField, 'like', "%{$searchValue}%");
                             })
                         ->paginate(15, [
                             'id',
                             'code',
                             'description',
                             'created_at',
                             'updated_at',
                         ], 'page', $page);

        return $response->json([
            'data'      => $paginator->items(),
            'last_page' => $paginator->lastPage(),
            'total'     => $paginator->total(),
        ]);
    }

    #[PostMapping('')]
    #[AuthOnly]
    //#[Permission('menu:add', '新增角色')]
    #[Scene(RoleRequest::SCENE_ADD)]
    public function add(RoleRequest $request, ResponseInterface $response): \Psr\Http\Message\ResponseInterface
    {
        $validatedData = $request->validated();
        $role = new Role();
        $role->code = $validatedData['code'];
        $role->description = $validatedData['description'];
        $role->save();
        return $response->json(['msg' => '新增角色成功']);
    }

    #[PutMapping('')]
    #[AuthOnly]
    //#[Permission('menu:update', '更新角色')]
    #[Scene(RoleRequest::SCENE_UPDATE)]
    public function update(RoleRequest $request, ResponseInterface $response): \Psr\Http\Message\ResponseInterface
    {
        $validatedData = $request->validated();

        $id = $validatedData['id'];
        $code = $validatedData['code'] ?? null;
        $description = $validatedData['description'] ?? null;

        $role = Role::query()->find($id);
        if (!$role) {
            return $response->json(['msg' => '角色不存在'])->withStatus(404);
        }
        if ($code) {
            $role->code = $code;
        }
        if ($description) {
            $role->description = $description;
        }
        $role->save();
        return $response->json(['msg' => '修改角色成功']);
    }

    #[DeleteMapping('')]
    #[AuthOnly]
    //#[Permission('menu:delete', '(批量)删除角色')]
    #[Scene(RoleRequest::SCENE_DELETE)]
    public function delete(
        RoleRequest       $request,
        ResponseInterface $response
    ): \Psr\Http\Message\ResponseInterface
    {
        $validatedData = $request->validated();

        $ids = array_unique($validatedData['ids']);

        $targetCount = count($ids);
        $notFoundCount = 0;
        $referencedCount = 0;
        $successCount = 0;
        // 事务内完成检查和删除
        Db::transaction(function () use ($ids, $targetCount, &$notFoundCount, &$referencedCount, &$successCount) {

            // 1. 查询并锁定存在的角色
            $existingIds = Role::query()
                               ->whereIn('id', $ids)
                               ->orderBy('id')
                               ->lockForUpdate()
                               ->pluck('id')
                               ->toArray();

            // 2. 计算不存在的角色数量
            $notFoundCount = $targetCount - count($existingIds);

            if (empty($existingIds)) {
                return;
            }

            // 3. 检查角色是否被引用
            $usedIds1 = RoleMenu::query()
                                ->whereIn('role_id', $existingIds)
                                ->distinct()
                                ->pluck('role_id')
                                ->toArray();

            $usedIds2 = RolePermission::query()
                                      ->whereIn('role_id', $existingIds)
                                      ->distinct()
                                      ->pluck('role_id')
                                      ->toArray();

            $usedIds3 = UserRole::query()
                                ->whereIn('role_id', $existingIds)
                                ->distinct()
                                ->pluck('role_id')
                                ->toArray();

            // 4. 合并被引用的角色 ID
            $referencedIds = array_unique(array_merge(
                $usedIds1,
                $usedIds2,
                $usedIds3
            ));

            $referencedCount = count($referencedIds);

            // 5. 计算允许删除的角色 ID
            $canDeleteIds = array_diff(
                $existingIds,
                $referencedIds
            );

            // 6. 删除未被引用的角色
            $successCount = empty($canDeleteIds)
                ? 0
                : Role::query()
                      ->whereIn('id', $canDeleteIds)
                      ->delete();
        });

        return DeleteResultUtil::response(
            $response,
            $targetCount,
            $notFoundCount,
            $referencedCount,
            $successCount
        );
    }

}

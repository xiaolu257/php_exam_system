<?php

declare(strict_types=1);

namespace App\Controller\RBAC;

use App\Annotation\SystemPermission;
use App\Middleware\Helper\MiddlewareContext;
use App\Model\Permission;
use App\Model\RolePermission;
use App\Request\RolePermissionRequest;
use App\Util\DeleteResultUtil;
use Hyperf\Database\Model\Builder as ModelBuilder;
use Hyperf\Database\Query\Builder as QueryBuilder;
use Hyperf\Di\Annotation\Inject;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\DeleteMapping;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Contract\ResponseInterface;
use Hyperf\Validation\Annotation\Scene;

#[Controller(prefix: 'role-permission')]
class RolePermissionController
{
    #[Inject]
    protected MiddlewareContext $middlewareContext;

    #[GetMapping('')]
    #[SystemPermission]
    #[Scene(RolePermissionRequest::SCENE_GET_ONE_PAGE)]
    public function paginate(RolePermissionRequest $request,
                             ResponseInterface     $response): \Psr\Http\Message\ResponseInterface
    {
        $validated = $request->validated();

        $page = (int)$validated['page'];
        $orderBy = $validated['orderBy'] ?? 'id';
        $orderDirection = $validated['orderDirection'] ?? 'asc';
        $searchField = $validated['searchField'] ?? null;
        $searchValue = $validated['searchValue'] ?? null;

        $fieldMap = [
            'role_code'              => 'roles.code',
            'role_description'       => 'roles.description',
            'permission_code'        => 'permissions.code',
            'permission_description' => 'permissions.description',
        ];
        if (isset($fieldMap[$searchField])) {
            $searchField = $fieldMap[$searchField];
        }
        if (isset($fieldMap[$orderBy])) {
            $orderBy = $fieldMap[$orderBy];
        }
        $paginator = RolePermission::query()
                                   ->leftJoin('roles', 'roles.id', '=', 'role_permissions.role_id')
                                   ->leftJoin('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
                                   ->orderBy($orderBy, $orderDirection)
                                   ->when(!is_null($searchField) && !is_null($searchValue),
                                       function (ModelBuilder $query) use ($searchField, $searchValue) {
                                           $query->where($searchField, 'like', "%{$searchValue}%");
                                       })
                                   ->paginate(15, [
                                       'role_permissions.id',
                                       'role_permissions.role_id',
                                       'roles.description as role_description',
                                       'roles.code as role_code',
                                       'role_permissions.permission_id',
                                       'permissions.code as permission_code',
                                       'permissions.description as permission_description',
                                       'permissions.path',
                                       'permissions.method',
                                       'role_permissions.created_at',
                                   ], 'page', $page);
        return $response->json([
            'data'      => $paginator->items(),
            'last_page' => $paginator->lastPage(),
            'total'     => $paginator->total(),
        ]);
    }

    #[PostMapping('')]
    #[SystemPermission]
    #[Scene(RolePermissionRequest::SCENE_ADD)]
    public function add(RolePermissionRequest $request,
                        ResponseInterface     $response): \Psr\Http\Message\ResponseInterface
    {
        $validatedData = $request->validated();

        $roleId = $validatedData['role_id'];
        $permissionIds = $validatedData['permission_ids'];
        $rolePermissions = [];
        foreach ($permissionIds as $permissionId) {
            $rolePermissions[] = [
                'role_id'       => $roleId,
                'permission_id' => $permissionId,
            ];
        }
        RolePermission::query()->insert($rolePermissions);
        return $response->json(['msg' => '授权成功！']);
    }

    #[DeleteMapping('')]
    #[SystemPermission]
    #[Scene(RolePermissionRequest::SCENE_DELETE)]
    public function delete(RolePermissionRequest $request,
                           ResponseInterface     $response): \Psr\Http\Message\ResponseInterface
    {
        $validatedData = $request->validated();

        $roleId = $validatedData['role_id'];
        $permissionIds = $validatedData['permission_ids'];

        $targetCount = count($permissionIds);

        $existingIds = RolePermission::query()
                                     ->where('role_id', $roleId)
                                     ->whereIn('permission_id', $permissionIds)
                                     ->pluck('id')
                                     ->toArray();

        $notFoundCount = $targetCount - count($existingIds);

        $successCount = RolePermission::query()->whereIn('id', $existingIds)->delete();;

        return DeleteResultUtil::response(
            $response,
            $targetCount,
            $notFoundCount,
            0,
            $successCount,
            '取消授权'
        );
    }

    #[GetMapping('getRolePermissionsByRole')]
    #[SystemPermission]
    #[Scene(RolePermissionRequest::SCENE_GET_ROLE_PERMISSIONS_BY_ROLE)]
    public function getRolePermissionsByRole(RolePermissionRequest $request,
                                             ResponseInterface     $response): \Psr\Http\Message\ResponseInterface
    {
        $validated = $request->validated();

        $roleId = (int)$validated['role_id'];
        $assignStatus = $validated['assign_status'];
        $page = (int)$validated['page'];
        $orderBy = $validated['orderBy'] ?? 'id';
        $orderDirection = $validated['orderDirection'] ?? 'asc';
        $searchField = $validated['searchField'] ?? null;
        $searchValue = $validated['searchValue'] ?? null;

        $paginator = Permission::query()
                               ->when($assignStatus,
                                   function (ModelBuilder $query) use ($roleId, $assignStatus) {

                                       $method = $assignStatus === 'assigned'
                                           ? 'whereExists'
                                           : 'whereNotExists';

                                       $query->{$method}(function (QueryBuilder $query) use ($roleId) {
                                           $query->selectRaw('1')
                                                 ->from('role_permissions')
                                                 ->whereColumn('role_permissions.permission_id', 'permissions.id')
                                                 ->where('role_permissions.role_id', $roleId)
                                                 ->whereNull('role_permissions.deleted_at');
                                       });

                                   })
                               ->orderBy($orderBy, $orderDirection)
                               ->when(!is_null($searchField) && !is_null($searchValue),
                                   function (ModelBuilder $query) use ($searchField, $searchValue) {
                                       $query->where($searchField, 'like', "%{$searchValue}%");
                                   })
                               ->distinct()
                               ->paginate(15, [
                                   'id',
                                   'code',
                                   'description',
                                   'path',
                                   'method',
                               ], 'page', $page);
        return $response->json([
            'data'      => $paginator->items(),
            'last_page' => $paginator->lastPage(),
            'total'     => $paginator->total(),
        ]);
    }

    #[GetMapping('getUnassignedRolePermissionsByRole')]
    #[SystemPermission]
    #[Scene(RolePermissionRequest::SCENE_GET_ROLE_PERMISSIONS_BY_ROLE)]
    public function getUnassignedRolePermissionsByRole(RolePermissionRequest $request,
                                                       ResponseInterface     $response): \Psr\Http\Message\ResponseInterface
    {
        $validated = $request->validated();

        $roleId = (int)$validated['role_id'];
        $page = (int)$validated['page'];
        $orderBy = $validated['orderBy'] ?? 'id';
        $orderDirection = $validated['orderDirection'] ?? 'asc';
        $searchField = $validated['searchField'] ?? null;
        $searchValue = $validated['searchValue'] ?? null;

        $paginator = Permission::query()
                               ->whereNotExists(function (QueryBuilder $query) use ($roleId) {
                                   $query->selectRaw('1')
                                         ->from('role_permissions')
                                         ->whereColumn('role_permissions.permission_id', 'permissions.id')
                                         ->where('role_permissions.role_id', $roleId)
                                         ->whereNull('role_permissions.deleted_at');//处理软删除
                               })
                               ->orderBy($orderBy, $orderDirection)
                               ->when(!is_null($searchField) && !is_null($searchValue),
                                   function (ModelBuilder $query) use ($searchField, $searchValue) {
                                       $query->where($searchField, 'like', "%{$searchValue}%");
                                   })
                               ->distinct()
                               ->paginate(15, [
                                   'id',
                                   'code',
                                   'description',
                                   'path',
                                   'method',
                               ], 'page', $page);

        return $response->json([
            'data'      => $paginator->items(),
            'last_page' => $paginator->lastPage(),
            'total'     => $paginator->total(),
        ]);
    }
}

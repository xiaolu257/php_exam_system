<?php

declare(strict_types=1);

namespace App\Controller;

use App\Annotation\PublicAPI;
use App\Constants\SystemConstant;
use App\Middleware\Helper\MiddlewareContext;
use App\Model\Menu;
use App\Model\User;
use App\Model\UserToken;
use App\Request\UserRequest;
use App\Service\ImageService;
use App\Service\UserService;
use App\Util\TokenUtil;
use Exception;
use Firebase\JWT\ExpiredException;
use Gregwar\Captcha\CaptchaBuilder;
use Hyperf\Database\Model\Builder;
use Hyperf\Di\Annotation\Inject;
use Hyperf\HttpMessage\Upload\UploadedFile;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Contract\RequestInterface;
use Hyperf\HttpServer\Contract\ResponseInterface;
use Hyperf\Redis\Redis;
use Hyperf\Validation\Annotation\Scene;

#[Controller(prefix: 'user')]
class UserController
{
    #[Inject]
    protected ImageService $imageService;
    #[Inject]
    protected MiddlewareContext $middlewareContext;
    #[Inject]
    protected Redis $redis;
    #[Inject]
    protected UserService $userService;

    private function getUserMenus($userId): array
    {
        // 1. 查用户拥有的菜单（叶子节点），白名单直接授予全量菜单信息
        $userRoleCode = User::leftJoin('user_roles as ur', 'users.id', '=', 'ur.user_id')
                            ->leftJoin('roles as r', 'ur.role_id', '=', 'r.id')
                            ->where('users.id', $userId)
                            ->value('r.code');
        $menus = Menu::join('role_menus', 'menus.id', '=', 'role_menus.menu_id')
                     ->join('user_roles', 'role_menus.role_id', '=', 'user_roles.role_id')
                     ->when(!in_array($userRoleCode, SystemConstant::SYSTEM_ROLE_CODES, true),
                         function (Builder $query) use ($userId) {
                             $query->where('user_roles.user_id', $userId);
                         })
                     ->groupBy('menus.id')
                     ->orderBy('menus.sort')
                     ->select([
                         'menus.id',
                         'menus.parent_id',
                         'menus.name',
                         'menus.code',
                         'menus.sort',
                     ])
                     ->get()
                     ->toArray();


        if (empty($menus)) {
            return [];
        }

        // 2. 查全量菜单（用于补父级）
        $allMenus = Menu::select([
            'id',
            'parent_id',
            'name',
            'code',
            'sort',
        ])
                        ->orderBy('sort')
                        ->get()
                        ->toArray();

        // 3. 构建 map（id => menu）
        $menuMap = [];
        foreach ($allMenus as $m) {
            $menuMap[$m['id']] = $m;
        }

        // 4. 补全父级菜单（带防环）
        $fullMenus = [];

        foreach ($menus as $menu) {
            $current = $menu;
            $visited = [];

            while ($current) {

                // 🚨 防环（关键）
                if (isset($visited[$current['id']])) {
                    break;
                }
                $visited[$current['id']] = true;

                $fullMenus[$current['id']] = $current;

                if ($current['parent_id'] == 0) {
                    break;
                }

                $current = $menuMap[$current['parent_id']] ?? null;
            }
        }

        // 5. O(n) 构建树（非递归）
        return $this->buildMenuTreeFast(array_values($fullMenus));
    }

    private function buildMenuTreeFast(array $menus): array
    {
        $tree = [];
        $map = [];

        // 1. 构建 map，并初始化 children
        foreach ($menus as $menu) {
            $menu['children'] = [];
            $map[$menu['id']] = $menu;
        }

        // 2. 组装树（一次循环 O(n)）
        foreach ($map as $id => &$node) {

            // 🚨 防自环（只需要一次）
            if ($node['parent_id'] == $id) {
                continue;
            }

            if ($node['parent_id'] == 0) {
                $tree[] = &$node;
            } else {

                if (isset($map[$node['parent_id']])) {
                    $map[$node['parent_id']]['children'][] = &$node;
                } else {
                    // 父不存在 → 当顶级
                    $tree[] = &$node;
                }
            }
        }

        return $tree;
    }

    #[GetMapping('captcha')]
    #[PublicAPI]
    public function getCaptcha(UserRequest $request, ResponseInterface $response): \Psr\Http\Message\ResponseInterface
    {
        $builder = new CaptchaBuilder();
        //使用系统字体
//        $builder->build(160, 50, '/usr/share/fonts/dejavu-sans-fonts/DejaVuSans.ttf');
        $builder->build(
            160,
            50,
            BASE_PATH . '/vendor/gregwar/captcha/src/Gregwar/Captcha/Font/captcha0.ttf'
        );
        $code = strtolower($builder->getPhrase());
        $fingerprint = $request->getHeaderLine('Fingerprint');
        $this->redis->set("captcha:{$fingerprint}", $code, 300);
        // 返回图片流（关键）
        $response = $response->withHeader('Content-Type', 'image/jpeg');
        $response->getBody()->write($builder->get());
        return $response;
    }

    #[PostMapping('register')]
    #[PublicAPI]
    #[Scene(UserRequest::SCENE_REGISTER)]
    public function register(UserRequest $request, ResponseInterface $response): \Psr\Http\Message\ResponseInterface
    {
        $data = $request->validated();
        if (User::where('username', $data['username'])->value('id')) {
            return $response->json(['msg' => '用户账号重复，注册失败'])->withStatus(422);
        }
        $image = $request->file('avatar');
        if ($image instanceof UploadedFile) {
            $avatar_url = $this->imageService->saveUserAvatar($image, $data['username']);
            if (!$avatar_url) {
                return $response->json(['msg' => '由于头像保存失败，因此注册失败，请稍后重试'])->withStatus(422);
            }
            $data['avatar_url'] = $avatar_url;
        }
        User::create(array_filter([
            'username'   => $data['username'],
            'password'   => password_hash($data['password'], PASSWORD_DEFAULT),
            'nickname'   => $data['nickname'] ?? null,
            'avatar_url' => $data['avatar_url'] ?? null,
        ], fn($v) => !is_null($v)));
        return $response->json(['msg' => '注册成功']);
    }

    #[PostMapping('login')]
    #[PublicAPI]
    #[Scene(UserRequest::SCENE_LOGIN)]
    public function login(UserRequest $request, ResponseInterface $response): \Psr\Http\Message\ResponseInterface
    {
        $validated = $request->validated();
        // ✅ 获取设备指纹（来自请求头）
        $fingerprint = $request->header('Fingerprint');
        if (!$fingerprint) {
            return $response->json(['msg' => '无效的请求'])->withStatus(422);
        }
        return $this->userService->login($validated, $fingerprint, $response, $this->redis);
    }

    #[PostMapping('validate-admin-token')]
    #[PublicAPI]
    public function validateAdminToken(RequestInterface  $request,
                                       ResponseInterface $response): \Psr\Http\Message\ResponseInterface
    {
        try {
            // 获取前端传来的 Authorization 头部
            $authHeader = $request->header('Authorization');
            if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
                return $response->json(['msg' => '缺少或非法的 Authorization 头部'])->withStatus(422);
            }
            $postFingerprint = $request->header('Fingerprint');
            if (!$postFingerprint) {
                return $response->json(['msg' => '设备指纹不能为空'])->withStatus(422);
            }
            $accessToken = substr($authHeader, 7); // 去掉 Bearer 空格
            // 解码 Token（会校验签名和 exp）
            $decoded = TokenUtil::decodeToken($accessToken);
            $adminId = $decoded->uid ?? null;
            $fingerprint = $decoded->fingerprint ?? null;

            if (!$adminId || !$fingerprint) {
                return $response->json(['msg' => 'Token 数据不完整'])->withStatus(422);
            }

            if (!password_verify($postFingerprint, $fingerprint)) {
                return $response->json(['msg' => '设备指纹不一致'])->withStatus(401);
            }

            // 进一步验证数据库中的 token 是否存在
            $model = UserToken::where('user_id', $adminId)
                              ->select(['access_token'])
                              ->first();
            if (!$model) {
                return $response->json(['msg' => '不存在相关管理员'])->withStatus(404);
            }
            if (!password_verify($accessToken, $model->access_token)) {
                return $response->json(['msg' => '非法Token,code'])->withStatus(401);
            }
            // 可选：更新 token 的最后使用时间
            $model->save(['update_time' => date('Y-m-d H:i:s')]);

            // 加载管理员数据
            $admin = User::find($adminId);
            if (!$admin) {
                return $response->json([
                    'success' => false,
                    'error'   => '管理员不存在',
                ]);
            }

            return $response->json([
                'success'  => true,
                'userData' => [
                    'id'         => $admin->id,
                    'username'   => $admin->username,
                    'nickname'   => $admin->nickname,
                    'role'       => $admin->role,
                    'avatar_url' => $admin->avatar_url,
                ],
                'menus'    => $this->getUserMenus($admin->id),
            ]);
        } catch (ExpiredException $e) {
            return $response->json(['msg' => 'Token 已过期'])->withStatus(401);
        } catch (Exception $e) {
            return $response->json(['msg' => 'Token 无效：' . $e->getMessage()])->withStatus(401);
        }
    }

    #[GetMapping('get-user-avatar-thumb')]
    #[PublicAPI]
    #[Scene(UserRequest::SCENE_GET_USER_AVATAR_THUMB)]
    public function getUserAvatarThumb(UserRequest       $request,
                                       ResponseInterface $response): \Psr\Http\Message\ResponseInterface
    {
        $validated = $request->validated();
        $avatarPath = BASE_PATH . "/uploads/userAvatars/thumb/" . $validated['avatarUrl'];
        if (!file_exists($avatarPath)) {
            return $response->json(['error' => '头像路径不存在'])->withStatus(404);
        }

        return $response->download($avatarPath, $validated['avatarUrl']);
    }

    #[GetMapping('get-user-avatar')]
    #[PublicAPI]
    #[Scene(UserRequest::SCENE_GET_USER_AVATAR)]
    public function getUserAvatar(UserRequest       $request,
                                  ResponseInterface $response): \Psr\Http\Message\ResponseInterface
    {
        $validated = $request->validated();
        $avatarPath = BASE_PATH . "/uploads/userAvatars/original/" . $validated['avatarUrl'];
        if (!file_exists($avatarPath)) {
            return $response->json(['error' => '头像路径不存在'])->withStatus(404);
        }

        return $response->download($avatarPath, $validated['avatarUrl']);
    }

    #[PostMapping('update-profile')]
    #[Scene(UserRequest::SCENE_UPDATE_PROFILE)]
    public function updateProfile(UserRequest       $request,
                                  ResponseInterface $response): \Psr\Http\Message\ResponseInterface
    {
        $validated = $request->validated();
        $user_id = $this->middlewareContext->getUserId();
        $model = User::query()->select([
            'id',
            'username',
            'nickname',
            'avatar_url',
        ])->find($user_id);
        $image = $request->file('avatar');
        $oldAvatarUrl = $model->avatar_url;
        $newAvatarUrl = null;
        if ($image instanceof UploadedFile) {
            $newAvatarUrl = $this->imageService->saveUserAvatar($image, $model->username);
            if (!$newAvatarUrl) {
                return $response->json(['msg' => '由于新头像保存失败，因此修改个人资料失败，请稍后重试'])
                                ->withStatus(422);
            }
            $validated['avatar_url'] = $newAvatarUrl;

        }
        $updateData = array_filter([
            'nickname'   => $validated['nickname'] ?? null,
            'avatar_url' => $validated['avatar_url'] ?? null,
        ], fn($v) => !is_null($v));
        $model->update($updateData);
        //执行到这一步说明更新操作没抛出异常，如果上传有新头像可以安全删除旧头像
        if ($newAvatarUrl && $oldAvatarUrl && $oldAvatarUrl != $newAvatarUrl) {
            $this->imageService->deleteUserAvatar($oldAvatarUrl);
        }
        return $response->json([
            'msg'      => '修改个人资料成功',
            'userData' => $updateData,
        ]);
    }

    #[PostMapping('change-password')]
    #[Scene(UserRequest::SCENE_CHANGE_PASSWORD)]
    public function changePassword(UserRequest       $request,
                                   ResponseInterface $response): \Psr\Http\Message\ResponseInterface
    {
        $validated = $request->validated();
        $user_id = $this->middlewareContext->getUserId();
        $user = User::query()->select([
            'id',
            'password',
        ])->find($user_id);
        if (!password_verify($validated['oldPassword'], $user->password)) {
            return $response->json(['msg' => '旧密码错误，请重新尝试'])->withStatus(422);
        }
        $user->password = password_hash($validated['newPassword'], PASSWORD_DEFAULT);
        $user->save();
        return $response->json(['msg' => '修改密码成功']);
    }
}

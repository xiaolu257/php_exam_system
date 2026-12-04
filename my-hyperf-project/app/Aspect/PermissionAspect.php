<?php

namespace App\Aspect;

use App\Annotation\Permission;
use App\Constants\SystemConstant;
use App\Middleware\Helper\MiddlewareContext;
use App\Model\User;
use Hyperf\Di\Annotation\Aspect;
use Hyperf\Di\Annotation\Inject;
use Hyperf\Di\Aop\AbstractAspect;
use Hyperf\Di\Aop\ProceedingJoinPoint;
use Hyperf\HttpServer\Contract\RequestInterface;
use Hyperf\HttpServer\Contract\ResponseInterface;
use Hyperf\Redis\Redis;

#[Aspect]
class PermissionAspect extends AbstractAspect
{
    #[Inject]
    protected Redis $redis;
    #[Inject]
    protected RequestInterface $request;
    #[Inject]
    protected ResponseInterface $response;
    // 要切入的类或 Trait，可以多个，亦可通过 :: 标识到具体的某个方法，通过 * 可以模糊匹配
    public array $classes = [

    ];

    // 要切入的注解，具体切入的还是使用了这些注解的类，仅可切入类注解和类方法注解
    public array $annotations = [
        Permission::class,
    ];

    public function process(ProceedingJoinPoint $proceedingJoinPoint)
    {
        // 切面切入后，执行对应的方法会由此来负责
        // $proceedingJoinPoint 为连接点，通过该类的 process() 方法调用原方法并获得结果
        // 在调用前进行某些处理
        $metadata = $proceedingJoinPoint->getAnnotationMetadata();
        /** @var Permission $permission */
        $permission = $metadata->method[Permission::class];
        $code = $permission->code;
        $userId = MiddlewareContext::getUserId();
        if (!$userId) {
            return $this->response->json(['msg' => '未登录用户无法使用本接口'])->withStatus(401);
        }

        //用户级限流
        $path = trim($this->request->getPathInfo(), '/');
        $method = $this->request->getMethod();
        $ipKey = "$path:$method:userId:{$userId}";
        $ipCount = $this->redis->incr($ipKey);
        if ($ipCount === 1) $this->redis->expire($ipKey, 60);
        if ($ipCount > 30) {
            return $this->response->json(['msg' => '请求过于频繁，请稍后再试'])->withStatus(429);
        }
        //白名单直接放行
        $userRoleCode = User::leftJoin('user_roles as ur', 'users.id', '=', 'ur.user_id')
                            ->leftJoin('roles as r', 'ur.role_id', '=', 'r.id')
                            ->where('users.id', $userId)
                            ->value('r.code');

        if (in_array($userRoleCode, SystemConstant::SYSTEM_ROLE_CODES, true)) {
            return $proceedingJoinPoint->process();
        }
        //获取用户权限表
        $userPermission = User::leftJoin('user_roles as ur', 'users.id', '=', 'ur.user_id')
                              ->leftJoin('roles as r', 'ur.role_id', '=', 'r.id')
                              ->leftJoin('role_permissions as rp', 'r.id', '=', 'rp.role_id')
                              ->leftJoin('permissions as p', 'rp.permission_id', '=', 'p.id')
                              ->where('users.id', $userId)
                              ->distinct()
                              ->pluck('p.code')
                              ->toArray();
        if (!in_array($code, $userPermission)) {
            return $this->response->json(['msg' => '您的权限不足，无法使用本接口'])->withStatus(403);
        }

        // 在调用后进行某些处理
        return $proceedingJoinPoint->process();
    }
}

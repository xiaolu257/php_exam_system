<?php

declare(strict_types=1);

namespace App\Exception\Handler;

use App\Util\CorsUtil;
use Hyperf\Context\Context;
use Hyperf\Database\Exception\QueryException;
use Hyperf\ExceptionHandler\ExceptionHandler;
use Hyperf\HttpMessage\Stream\SwooleStream;
use Psr\Http\Message\MessageInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

class QueryExceptionHandler extends ExceptionHandler
{
    private const UNIQUE_INDEX_MESSAGES = [
        'roles.uk_role_active_code' => [
            'INSERT' => '角色标识已存在，请勿重复添加！',
            'UPDATE' => '角色标识已被其他角色使用，请更换后重试！',
        ],
        'users.username'            => [
            'INSERT' => '账号已存在，请检查后重试！',
        ],
    ];

    /**
     * 从 MySQL 错误信息中提取表名和唯一索引名称
     */
    private function getDuplicateIndexName(QueryException $exception): ?string
    {
        $errorMessage = (string)($exception->errorInfo[2] ?? '');

        if ($errorMessage === '') {
            $errorMessage = $exception->getMessage();
        }

        if (preg_match(
            '/for key [\'"]([^\'"]+)[\'"]/i',
            $errorMessage,
            $matches
        )) {
            return $matches[1];
        }

        return null;
    }

    public function handle(
        Throwable         $throwable,
        ResponseInterface $response
    ): MessageInterface|ResponseInterface
    {
        $this->stopPropagation();

        // 获取当前请求的 Origin
        $origin = Context::get(ServerRequestInterface::class)
                         ?->getHeaderLine('Origin');

        /** @var QueryException $throwable */
        $mysqlCode = (int)($throwable->errorInfo[1] ?? 0);
        if ($mysqlCode === 1062) {
            // 获取发生冲突的唯一索引名称
            $indexName = $this->getDuplicateIndexName($throwable);
            $sql = ltrim($throwable->getSql());

            $operation = match (true) {
                preg_match('/^INSERT\b/i', $sql) === 1 => 'INSERT',
                preg_match('/^UPDATE\b/i', $sql) === 1 => 'UPDATE',
                default => 'OTHER',
            };

            $messages = self::UNIQUE_INDEX_MESSAGES[$indexName] ?? [];
            // 根据索引名称获取对应的业务提示
            $message = $messages[$operation]
                ?? '数据存在唯一性冲突，请检查后重试！' . $throwable->getMessage();

            $statusCode = 409;
        } else {
//            正式版仅提示'数据库异常，请稍后重试！'
//            $message = '数据库异常，请稍后重试！';
            $message = '数据库异常，请稍后重试！' . $throwable->getMessage();
            $statusCode = 500;
        }

        $response = $response
            ->withStatus($statusCode)
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withBody(new SwooleStream(json_encode(
                ['msg' => $message],
                JSON_UNESCAPED_UNICODE
            )));

        // 统一处理 CORS
        return CorsUtil::apply($response, $origin);
    }

    public function isValid(Throwable $throwable): bool
    {
        return $throwable instanceof QueryException;
    }
}

<?php

declare(strict_types=1);

namespace App\Util;

use Hyperf\HttpServer\Contract\ResponseInterface;

class DeleteResultUtil
{
    /**
     * 生成批量删除结果响应
     *
     * @param ResponseInterface $response
     * @param int $targetCount 目标删除数 A
     * @param int $notFoundCount 不存在数 B
     * @param int $referencedCount 被引用无法删除数 C
     * @param int $successCount 成功删除数 D
     * @return \Psr\Http\Message\ResponseInterface
     */
    public static function response(
        ResponseInterface $response,
        int               $targetCount,
        int               $notFoundCount,
        int               $referencedCount,
        int               $successCount,
        string            $operateName = '删除',
    ): \Psr\Http\Message\ResponseInterface
    {
        // 所有目标均“操作”成功
        if ($targetCount === $successCount) {
            $message = "成功“{$operateName}” {$successCount} 条数据";
            $statusCode = 200;
        } else {
            $message = "目标“{$operateName}” {$targetCount} 条数据，成功“{$operateName}” {$successCount} 条";

            if ($notFoundCount > 0) {
                $message .= "；{$notFoundCount} 条数据不存在，无法“{$operateName}”";
            }

            if ($referencedCount > 0) {
                $message .= "；{$referencedCount} 条数据被引用，无法“{$operateName}”";
            }

            if ($targetCount - $notFoundCount - $referencedCount - $successCount > 0) {
                $message .= "；{$referencedCount} 条数据未知原因，“{$operateName}”失败";

            }

            $message .= '！';
            $statusCode = $successCount > 0 ? 200 : 409;
        }

        return $response->json([
            'msg' => $message,
        ])->withStatus($statusCode);
    }
}

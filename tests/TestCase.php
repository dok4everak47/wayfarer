<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * 在应用启动前确保测试用 SQLite 文件存在。Laravel 的 SQLite 连接器要求
     * 数据库文件已存在，否则报 "does not exist. Ensure this is an absolute path"。
     * 路径取自 phpunit.xml 的 DB_DATABASE 环境变量（绝指向开发库 database/database.sqlite）。
     * 必须在 createApplication() 内、容器启动之前完成，避免触碰尚未绑定的容器。
     */
    public function createApplication()
    {
        $db = $_SERVER['DB_DATABASE'] ?? ($_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE'));
        if (is_string($db) && $db !== ':memory:' && ! file_exists($db)) {
            $dir = dirname($db);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            touch($db);
        }

        return parent::createApplication();
    }
}

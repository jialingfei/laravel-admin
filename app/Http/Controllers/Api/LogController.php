<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;

class LogController extends Controller
{
    public function showLogs($path = 'logs')
    {
        $fullPath = storage_path($path);

        // 获取指定路径下的文件和子目录
        $items = File::allFiles($fullPath);

        // 获取目录结构
        $directories = [];
        $files = [];

        foreach ($items as $item) {
            if ($item->isDir()) {
                $directories[] = $item->getFilename();
            } else {
                $files[] = $item->getFilename();
            }
        }

        // 传递目录结构到视图
        return view('logs.index', [
            'path' => $path,
            'directories' => $directories,
            'files' => $files,
        ]);
    }
    public function readLog($path, $file)
    {
        $filePath = storage_path("$path/$file");
        $logContent = File::get($filePath);


        // 在这里你可以对$logContent进行处理，例如输出到视图或者返回给前端

        // 示例：输出到控制台
        echo "<h3>日志文件: $file</h3>";
        echo "<pre>$logContent</pre>";
    }

}

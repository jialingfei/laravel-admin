# 平台

#### 介绍
基于laravel8.6 && layuiAdmin 

#### 安装教程
1.  composer install
2.  cp .env.example .env
3.  php artisan key:generate
4.  php artisan migrate --seed   //创建数据表，数据填充

###清空缓存
php artisan cache:forget spatie.permission.cache
php artisan cache:clear

php artisan config:cache


###重新加载入口文件
composer dump-auto


###Error1
composer安装时出现： Undefined index: name
1. 找到这个文件：vendor/laravel/framework/src/Illuminate/Foundation/PackageManifest.php
2. 在这行代码下：packages=jsond_ecode(this->files->get($path), true);加上以下两行代码
3. $installed = jsonde_code(this->files->get($path), true);
4. $packages  = $installed['packages'] ?? $installed;



###redis常用
Redis::expire($key,10);     #设置过期时间
Redis::ttl($key);           #-1未设置过期时间  -2已过期
Redis::keys('*');           #查看所有key

Redis::sadd($key,2);        #写入无序集合，不会有重复值
Redis::smembers($key);      #获取无序集合所有值

Redis::rpush($key,'abcd');  #队列入栈
Redis::lpop($key);          #队列出栈
Redis::lrange($key,0,-1);   
Redis::llen($key);          #数据长度




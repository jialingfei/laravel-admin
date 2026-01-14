<?php
namespace App\Models;

class Permission extends \Spatie\Permission\Models\Permission
{

    protected function serializeDate(\DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

}

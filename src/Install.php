<?php

namespace Chenggx\DouyinDanmu;

class Install
{
    const WEBMAN_PLUGIN = true;

    protected static $pathRelation = [
        'config/plugin/chenggx/douyin-danmu'
            => 'config/plugin/chenggx/douyin-danmu',
    ];

    public static function install()
    {
        static::installByRelation();
    }

    public static function uninstall()
    {
        static::uninstallByRelation();
    }

    public static function installByRelation()
    {
        foreach (static::$pathRelation as $source => $dest) {
            $parent = dirname(base_path() . '/' . $dest);
            if (!is_dir($parent)) {
                mkdir($parent, 0777, true);
            }
            copy_dir(__DIR__ . '/' . $source, base_path() . '/' . $dest);
            echo "Create $dest\r\n";
        }
    }

    public static function uninstallByRelation()
    {
        foreach (static::$pathRelation as $source => $dest) {
            $path = base_path() . '/' . $dest;
            if (is_dir($path)) {
                remove_dir($path);
                echo "Remove $dest\r\n";
            }
        }
    }
}

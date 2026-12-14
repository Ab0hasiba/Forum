<?php
defined('FORUM_APP') || exit;
final class DatabaseConnectionSingleton {
    private static ?DatabaseClass $connection = null;
    private function __construct() {}
    public static function client(): DatabaseClass {
        return self::$connection ??= DatabaseClass::client();
    }
}

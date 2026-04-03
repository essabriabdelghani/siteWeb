<?php
require_once __DIR__ . '/../config/database.php';

if (!class_exists('Database')) {
    class Database {
        private static ?PDO $instance = null;

        public static function getInstance(): PDO {
            if (self::$instance === null) {
                $dsn = "mysql:host=127.0.0.1;port=3307;dbname=naja7prepa;charset=utf8mb4";
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
                ];
                try {
                    self::$instance = new PDO($dsn, 'root', '', $options);
                } catch (PDOException $e) {
                    http_response_code(500);
                    die(json_encode([
                        'success' => false,
                        'message' => $e->getMessage()
                    ]));
                }
            }
            return self::$instance;
        }
    }
}
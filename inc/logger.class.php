<?php

use Monolog\Handler\StreamHandler;
use Monolog\Logger;

/**
 * Log diario em files/_log/smartassign/ (diretorio de log do GLPI), retido por 7 dias.
 * A pasta do plugin nao e gravavel quando ele vem do marketplace.
 */
class PluginSmartassignLogWriter
{
    protected static $logger = null;
    protected static $failed = false;

    protected static function getLogDir()
    {
        $base = defined('GLPI_LOG_DIR') ? GLPI_LOG_DIR : sys_get_temp_dir();
        return rtrim($base, '/') . '/smartassign/';
    }

    protected static function getLogger()
    {
        if (self::$logger !== null || self::$failed) {
            return self::$logger;
        }

        $logDir = self::getLogDir();
        if (!is_dir($logDir) && !@mkdir($logDir, 0755, true)) {
            self::$failed = true;
            return null;
        }

        try {
            $logger = new Logger('smartassign');
            // 100 = DEBUG (aceito como int no Monolog 2 e 3)
            $logger->pushHandler(new StreamHandler($logDir . 'smartassign_' . date('Y-m-d') . '.log', 100));
            self::$logger = $logger;
        } catch (\Throwable $e) {
            self::$failed = true;
            return null;
        }

        self::cleanOldLogs($logDir, 7);
        return self::$logger;
    }

    protected static function add($level, $message, $details = [])
    {
        $logger = self::getLogger();
        if ($logger === null) {
            return;
        }
        $details = is_array($details) ? $details : [];
        switch ($level) {
            case 100:
                $logger->debug($message, $details);
                break;
            case 300:
                $logger->warning($message, $details);
                break;
            case 400:
                $logger->error($message, $details);
                break;
            case 500:
                $logger->critical($message, $details);
                break;
            default:
                $logger->info($message, $details);
                break;
        }
    }

    protected static function cleanOldLogs($logDir, $days)
    {
        $timeLimit = time() - ($days * 86400);
        foreach ((array) @scandir($logDir) as $file) {
            $filePath = $logDir . $file;
            if (is_file($filePath) && strpos($file, 'smartassign_') === 0 && filemtime($filePath) < $timeLimit) {
                @unlink($filePath);
            }
        }
    }

    public static function addDebug($message, $details = [])
    {
        self::add(100, $message, $details);
    }

    public static function addInfo($message, $details = [])
    {
        self::add(200, $message, $details);
    }

    public static function addWarning($message, $details = [])
    {
        self::add(300, $message, $details);
    }

    public static function addError($message, $details = [])
    {
        self::add(400, $message, $details);
    }

    public static function addCritical($message, $details = [])
    {
        self::add(500, $message, $details);
    }
}

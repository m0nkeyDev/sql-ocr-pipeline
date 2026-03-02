<?php

/**
 * Config class handles loading and managing configuration values from .env file
 */
class Config
{
    private static $config = [];

    /**
     * Load configuration from .env file
     */
    public static function load($envFile = '.env')
    {
        if (!file_exists($envFile)) {
            throw new Exception("Environment file {$envFile} not found");
        }

        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            // Skip comments and empty lines
            if (strpos($line, '#') === 0 || trim($line) === '') {
                continue;
            }

            // Parse KEY=VALUE pairs
            $parts = explode('=', $line, 2);
            if (count($parts) === 2) {
                $key = trim($parts[0]);
                $value = trim($parts[1]);

                // Remove quotes if present
                if ((startsWith($value, '"') && endsWith($value, '"')) ||
                    (startsWith($value, "'") && endsWith($value, "'"))) {
                    $value = substr($value, 1, -1);
                }

                self::$config[$key] = $value;
            }
        }
    }

    /**
     * Get configuration value by key
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function get($key, $default = null)
    {
        return isset(self::$config[$key]) ? self::$config[$key] : $default;
    }

    /**
     * Check if a configuration key exists
     *
     * @param string $key
     * @return bool
     */
    public static function has($key)
    {
        return isset(self::$config[$key]);
    }
}

// Helper functions
function startsWith($haystack, $needle)
{
    return substr($haystack, 0, strlen($needle)) === $needle;
}

function endsWith($haystack, $needle)
{
    return substr($haystack, -strlen($needle)) === $needle;
}
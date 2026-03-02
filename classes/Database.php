<?php

require_once 'Config.php';

/**
 * Database class handles MySQL connections and queries
 */
class Database
{
    private $connection;
    private $host;
    private $dbname;
    private $username;
    private $password;
    private $port;

    /**
     * Initialize database connection parameters from config
     */
    public function __construct()
    {
        $this->host = Config::get('DB_HOST');
        $this->dbname = Config::get('DB_NAME');
        $this->username = Config::get('DB_USER');
        $this->password = Config::get('DB_PASSWORD');
        $this->port = Config::get('DB_PORT', 3306);

        $this->connect();
    }

    /**
     * Establish database connection
     */
    private function connect()
    {
        try {
            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->dbname};charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            $this->connection = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            throw new Exception("D4tabase connection failed: " . $e->getMessage());
        }
    }

    /**
     * Get database connection
     *
     * @return PDO
     */
    public function getConnection()
    {
        return $this->connection;
    }

    /**
     * Execute a SELECT query
     *
     * @param string $sql
     * @param array $params
     * @return array
     */
    public function select($sql, $params = [])
    {
        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Execute an UPDATE query
     *
     * @param string $sql
     * @param array $params
     * @return int Number of affected rows
     */
    public function update($sql, $params = [])
    {
        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * Execute an INSERT query
     *
     * @param string $sql
     * @param array $params
     * @return string Last inserted ID
     */
    public function insert($sql, $params = [])
    {
        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        return $this->connection->lastInsertId();
    }

    /**
     * Close database connection
     */
    public function close()
    {
        $this->connection = null;
    }
}
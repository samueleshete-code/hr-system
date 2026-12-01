<?php
/**
 * Wuludebrihan Sunday School Management System
 * Database Configuration & Connection Handler
 * 
 * PDO-based database connection with connection pooling and error handling
 */

namespace App\Config;

class Database
{
    private static $instance = null;
    private $connection;
    private $config;

    /**
     * Private constructor - Singleton pattern
     */
    private function __construct()
    {
        $this->loadConfig();
        $this->connect();
    }

    /**
     * Load configuration from environment variables or defaults
     */
    private function loadConfig()
    {
        $this->config = [
            'host' => getenv('DB_HOST') ?: 'localhost',
            'port' => (int)(getenv('DB_PORT') ?: 3306),
            'user' => getenv('DB_USER') ?: 'root',
            'pass' => getenv('DB_PASS') ?: '',
            'name' => getenv('DB_NAME') ?: 'wuludebrihan_db',
            'charset' => getenv('DB_CHARSET') ?: 'utf8mb4',
            'timezone' => getenv('APP_TIMEZONE') ?: 'Africa/Addis_Ababa'
        ];
    }

    /**
     * Establish PDO connection
     */
    private function connect()
    {
        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $this->config['host'],
                $this->config['port'],
                $this->config['name'],
                $this->config['charset']
            );

            // Use UTC offset +03:00 for Addis Ababa — MariaDB on XAMPP does not
            // have named timezone tables populated, so 'Africa/Addis_Ababa' fails.
            $this->connection = new \PDO(
                $dsn,
                $this->config['user'],
                $this->config['pass'],
                [
                    \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    \PDO::ATTR_EMULATE_PREPARES   => false,
                    \PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->config['charset']}",
                ]
            );

        } catch (\PDOException $e) {
            error_log("Database Connection Error: " . $e->getMessage());
            throw new \Exception("Cannot connect to database. Check configuration in .env file.");
        }
    }

    /**
     * Get singleton instance
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get PDO connection object
     */
    public function getConnection()
    {
        if ($this->connection === null) {
            $this->connect();
        }
        return $this->connection;
    }

    /**
     * Execute a query with prepared statement
     * 
     * @param string $sql SQL query with ? placeholders
     * @param array $params Parameters to bind
     * @return \PDOStatement
     */
    public function query($sql, $params = [])
    {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (\PDOException $e) {
            error_log("Query Error: " . $e->getMessage() . " | SQL: " . $sql);
            throw new \Exception("Database query failed. Please try again.");
        }
    }

    /**
     * Fetch single row
     */
    public function fetchOne($sql, $params = [])
    {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }

    /**
     * Fetch all rows
     */
    public function fetchAll($sql, $params = [])
    {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Insert record and return last insert ID
     */
    public function insert($table, $data)
    {
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        
        $sql = "INSERT INTO $table (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $this->query($sql, array_values($data));
        
        return $this->connection->lastInsertId();
    }

    /**
     * Update record
     */
    public function update($table, $data, $where, $whereParams = [])
    {
        $sets = [];
        $values = [];
        
        foreach ($data as $key => $value) {
            $sets[] = "$key = ?";
            $values[] = $value;
        }
        
        $sql = "UPDATE $table SET " . implode(', ', $sets) . " WHERE $where";
        $this->query($sql, array_merge($values, $whereParams));
    }

    /**
     * Delete record (soft or hard)
     */
    public function delete($table, $where, $params = [])
    {
        $sql = "DELETE FROM $table WHERE $where";
        $this->query($sql, $params);
    }

    /**
     * Start transaction
     */
    public function beginTransaction()
    {
        return $this->connection->beginTransaction();
    }

    /**
     * Commit transaction
     */
    public function commit()
    {
        return $this->connection->commit();
    }

    /**
     * Rollback transaction
     */
    public function rollback()
    {
        return $this->connection->rollBack();
    }

    /**
     * Test database connection
     */
    public static function testConnection()
    {
        try {
            $db = self::getInstance();
            $result = $db->fetchOne("SELECT 1 as test");
            return $result !== false;
        } catch (\Exception $e) {
            return false;
        }
    }
}

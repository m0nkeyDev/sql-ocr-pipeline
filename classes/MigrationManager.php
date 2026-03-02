<?php

require_once 'Config.php';
require_once 'Database.php';

/**
 * MigrationManager class handles database schema management
 */
class MigrationManager
{
    private $db;
    private $migrationsDir;

    public function __construct()
    {
        $this->db = (new Database())->getConnection();
        $this->migrationsDir = __DIR__ . '/migrations';

        // Create migrations directory if it doesn't exist
        if (!is_dir($this->migrationsDir)) {
            mkdir($this->migrationsDir, 0755, true);
        }
    }
    
    /**
     * Check if a migration has already been applied
     */
    private function hasMigrationBeenApplied($migrationName)
    {
        // Without a migrations table, we'll use a simple in-memory tracking
        static $appliedMigrations = [];
        return isset($appliedMigrations[$migrationName]);
    }

    /**
     * Mark a migration as applied
     */
    private function markMigrationAsApplied($migrationName)
    {
        // Without a migrations table, we'll use a simple in-memory tracking
        static $appliedMigrations = [];
        $appliedMigrations[$migrationName] = true;
    }
    
    /**
     * Run all pending migrations
     */
    public function runMigrations()
    {
        // Define all available migrations - only index migrations since table already exists
        $migrations = [
            'add_indexes_to_documents' => [$this, 'addIndexesToDocuments'],
        ];

        foreach ($migrations as $migrationName => $callback) {
            if (!$this->hasMigrationBeenApplied($migrationName)) {
                echo "Running migration: {$migrationName}\n";

                try {
                    call_user_func($callback);
                    $this->markMigrationAsApplied($migrationName);
                    echo "Migration {$migrationName} completed successfully.\n";
                } catch (Exception $e) {
                    echo "Migration {$migrationName} failed: " . $e->getMessage() . "\n";
                    throw $e;
                }
            } else {
                echo "Skipping already applied migration: {$migrationName}\n";
            }
        }
    }
    
    /**
     * Migration: Create documents table
     */
    private function createDocumentsTable()
    {
        $sql = "
            CREATE TABLE IF NOT EXISTS documents (
                id INT AUTO_INCREMENT PRIMARY KEY,
                document_filename VARCHAR(255) NOT NULL,
                document_path VARCHAR(500),
                status ENUM('pending', 'processed', 'failed') DEFAULT 'pending',
                api_response TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                processed_at TIMESTAMP NULL
            )
        ";
        
        $this->db->exec($sql);
    }
    
    /**
     * Migration: Add indexes to documents table
     */
    private function addIndexesToDocuments()
    {
        // Add index for status column
        $this->createIndexIfNotExists('idx_status', 'documents', 'status');
        
        // Add index for created_at column
        $this->createIndexIfNotExists('idx_created_at', 'documents', 'created_at');
        
        // Add index for combination of status and created_at
        $this->createIndexIfNotExists('idx_status_created_at', 'documents', 'status, created_at');
    }
    
    /**
     * Helper method to create an index if it doesn't exist
     */
    private function createIndexIfNotExists($indexName, $tableName, $columns)
    {
        try {
            // Check if index exists
            $stmt = $this->db->prepare("
                SELECT COUNT(1) 
                FROM information_schema.statistics 
                WHERE table_schema = DATABASE() 
                AND table_name = ? 
                AND index_name = ?
            ");
            $stmt->execute([$tableName, $indexName]);
            
            if ($stmt->fetchColumn() == 0) {
                $sql = "ALTER TABLE `{$tableName}` ADD INDEX `{$indexName}` ({$columns})";
                $this->db->exec($sql);
            }
        } catch (Exception $e) {
            // If checking fails, try to create the index anyway
            try {
                $sql = "ALTER TABLE `{$tableName}` ADD INDEX `{$indexName}` ({$columns})";
                $this->db->exec($sql);
            } catch (PDOException $e) {
                // Index might already exist, ignore error
            }
        }
    }
    
    /**
     * Rollback the last migration
     */
    public function rollbackLast()
    {
        echo "Rollback functionality requires a migrations table which has been removed.\n";
        echo "Manual rollback required.\n";
    }
    
    /**
     * Rollback: Drop documents table
     */
    private function dropDocumentsTable()
    {
        $sql = "DROP TABLE IF EXISTS documents";
        $this->db->exec($sql);
    }
    
    /**
     * Rollback: Remove indexes from documents table
     */
    private function removeIndexesFromDocuments()
    {
        $indexes = ['idx_status', 'idx_created_at', 'idx_status_created_at'];
        
        foreach ($indexes as $indexName) {
            try {
                $sql = "ALTER TABLE `documents` DROP INDEX `{$indexName}`";
                $this->db->exec($sql);
            } catch (PDOException $e) {
                // Index might not exist, ignore error
            }
        }
    }
    
    /**
     * Get list of applied migrations
     */
    public function getAppliedMigrations()
    {
        return []; // Return empty array since we're not tracking migrations in a table anymore
    }
}
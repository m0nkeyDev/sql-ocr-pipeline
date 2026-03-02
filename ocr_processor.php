<?php

require_once 'classes/Config.php';
require_once 'classes/Database.php';
require_once 'classes/MigrationManager.php';
require_once 'classes/Document.php';
require_once 'classes/DocumentProcessor.php';
require_once 'classes/OCRClient.php';
require_once 'classes/Encryption.php';

/**
 * OCRProcessor class orchestrates the entire OCR processing workflow using ORM and Migrations
 */
class OCRProcessor
{
    private $documentModel;
    private $documentProcessor;
    private $ocrClient;
    private $encryption;
    private $migrationManager;

    /**
     * Initialize the OCR processor with all required components
     */
    public function __construct()
    {
        // Load configuration
        Config::load('.env');
        
        // Initialize components
        $this->documentModel = new Document();
        $this->documentProcessor = new DocumentProcessor();
        $this->ocrClient = new OCRClient();
        $this->encryption = new Encryption();
        $this->migrationManager = new MigrationManager();
    }

    /**
     * Process a single document by ID
     *
     * @param int $documentId Document ID to process
     * @return array Processing result
     */
    public function processDocumentById($documentId)
    {
        // Fetch the specific document by ID using ORM
        $record = $this->documentModel->find($documentId);

        if (!$record) {
            throw new Exception("Document with ID {$documentId} not found");
        }

        try {
            $result = $this->processSingleDocument($record);

            if ($result['success']) {
                echo "Document ID {$result['codigo']} processed successfully. Images processed: {$result['images_processed']}\n";
            } else {

                foreach ($result['errors'] as $error) {
                    echo "Error for Document ID {$result['codigo']}: {$error}\n";
                }
            }

            return $result;

        } catch (Exception $e) {
            $errorResult = [
                'id' => $record['codigo'],
                'success' => false,
                'error' => $e->getMessage(),
                'response' => null
            ];

            return $errorResult;
        }
    }

    /**
     * Process a single document - handles multiple talonarios (1, 2, 3)
     * Detects which talonario fields are NULL, loads images from img folder,
     * sends them in a single request, and updates the OCR result fields
     *
     * @param array $record Document record from database
     * @return array Processing result
     */
    private function processSingleDocument($record)
    {
        // Get non-null talonario images from the record
        $images = $this->documentModel->getTalonarioImages($record);

        if (empty($images)) {
            return [
                'id' => $record['codigo'],
                'success' => false,
                'error' => 'No talonario images found (arc_talonario1, arc_talonario2, arc_talonario3 are all NULL)',
                'response' => null
            ];
        }

        // Send all talonario images to OCR in a single batch
        $ocrResults = $this->documentModel->sendTalonariosToOCR($images, $this->ocrClient);

        // Update the database with OCR results for all three fields
        $updateSuccess = $this->documentModel->updateTalonariosOCR($record, $ocrResults);

        // Check for errors in OCR results
        $hasErrors = false;
        $errors = [];
        foreach ($ocrResults as $fieldName => $result) {
            if (isset($result['error'])) {
                $hasErrors = true;
                $errors[] = "{$fieldName}: {$result['error']}";
            }
        }

        return [
            'codigo' => $record['codigo'],
            'id' => $record['codigo'],
            'success' => $updateSuccess && !$hasErrors,
            'response' => $ocrResults,
            'images_processed' => count($images),
            'errors' => $errors
        ];
    }

    /**
     * Process documents from the database using ORM
     *
     * @param int $limit Number of records to process (default: 10)
     * @return array Results of processing
     */
    public function processDocuments($limit = 10)
    {
        $results = [];

        try {
            // Fetch documents that need processing using ORM
            $records = $this->documentModel->getAllDocuments($limit);

            foreach ($records as $record) {
                try {
                    $result = $this->processSingleDocument($record);
                    $results[] = $result;

                    // updateTalonariosOCR is already called inside processSingleDocument
                    // No need to call updateNameAndJson here

                } catch (Exception $e) {
                    $errorResult = [
                        'id' => $record['codigo'],
                        'success' => false,
                        'error' => $e->getMessage(),
                        'response' => null
                    ];

                    $results[] = $errorResult;
                }
            }
        } catch (Exception $e) {
            throw new Exception("Error processing documents: " . $e->getMessage());
        }

        return $results;
    }

    /**
     * Run database migrations to set up the schema
     */
    public function initializeDatabase()
    {
        $this->migrationManager->runMigrations();
        echo "Database initialized successfully.\n";
    }
    
    /**
     * Add a new document to the processing queue
     */
    public function addDocument($name, $json = null)
    {
        return $this->documentModel->create($name, $json);
    }
    
    /**
     * Get the migration manager instance
     */
    public function getMigrationManager()
    {
        return $this->migrationManager;
    }
}

// Main execution
try {
    $processor = new OCRProcessor();
    
    // Initialize database (run migrations)
    // $processor->initializeDatabase();
    
    // Check if document ID is provided as command line argument
    if (isset($argv[1])) {
        $documentId = $argv[1];
        
        echo "Processing document with ID: {$documentId}\n";
        
        $result = $processor->processDocumentById($documentId);
        
        if ($result['success']) {
            echo "Document ID {$result['id']} ({$result['document_name']}) processed successfully.\n";
        } else {
            echo "Document ID {$result['id']} description: {$result['error']} \n";
        }
    } else {
        // If no ID provided, show usage information
        echo "Usage: php ocr_processor.php <document_id>\n";
        echo "Example: php ocr_processor.php 123\n";
        echo "\nTo process multiple pending documents:\n";
        echo "php ocr_processor.php batch [limit]\n";
        
        if (isset($argv[1]) && $argv[1] === 'batch') {
            $limit = isset($argv[2]) ? (int)$argv[2] : 10;
            $results = $processor->processDocuments($limit);
            
            // Output results
            echo "Batch processing completed. Results:\n";
            foreach ($results as $result) {
                if ($result['success']) {
                    echo "Document ID {$result['id']} ({$result['document_name']}) processed successfully.\n";
                } else {
                    echo "Document ID {$result['id']} failed: {$result['error']}\n";
                }
            }
            
            echo "Total processed: " . count($results) . "\n";
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
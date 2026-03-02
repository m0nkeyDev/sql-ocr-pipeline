<?php

require_once 'Config.php';

/**
 * ORM Base class provides common database operations
 */
abstract class ORMBase
{
    protected $db;
    protected $table;
    protected $primaryKey;

    public function __construct()
    {
        $this->db = (new Database())->getConnection();
        $this->primaryKey = Config::get('PRIMARY_KEY', 'id'); // Default to 'id' if not set
    }
    
    /**
     * Find a record by primary key
     */
    public function find($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get talonario image paths from a record
     * Returns array of non-null talonario fields with their field names
     * 
     * @param array $rowData Record data from find()
     * @return array Array of ['field_name' => 'arc_talonarioX', 'filename' => 'image.jpg']
     */
    public function getTalonarioImages($rowData)
    {
        $images = [];
        $talonarioFields = ['arc_talonario1', 'arc_talonario2', 'arc_talonario3'];

        foreach ($talonarioFields as $field) {
            if (!empty($rowData[$field])) {
                $images[] = [
                    'field_name' => $field,
                    'filename' => $rowData[$field]
                ];
            }
        }

        return $images;
    }

    /**
     * Load and encode image file to base64
     * 
     * @param string $filename Image filename from img directory
     * @return string Base64 encoded image content
     */
    public function loadImageAsBase64($filename)
    {
        $imgDir = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'img';
        $fullPath = realpath($imgDir . DIRECTORY_SEPARATOR . $filename);

        if (!$fullPath || !file_exists($fullPath)) {
            throw new Exception("Image file not found: {$filename}");
        }

        if (!is_readable($fullPath)) {
            throw new Exception("Image file is not readable: {$filename}");
        }

        $content = file_get_contents($fullPath);
        if ($content === false) {
            throw new Exception("Failed to read image: {$filename}");
        }

        return base64_encode($content);
    }

    /**
     * Send multiple talonario images to OCR endpoint in a single request
     * 
     * @param array $images Array of ['field_name' => 'arc_talonarioX', 'filename' => 'image.jpg']
     * @param OCRClient $ocrClient OCR client instance
     * @return array OCR results keyed by field name
     */
    public function sendTalonariosToOCR($images, $ocrClient)
    {
        if (empty($images)) {
            return [];
        }

        $results = [];

        foreach ($images as $image) {
            $fieldName = $image['field_name'];
            $filename = $image['filename'];

            try {
                $base64Content = $this->loadImageAsBase64($filename);
                
                $metadata = [
                    'field_name' => $fieldName,
                    'filename' => $filename,
                    'timestamp' => time()
                ];

                $response = $ocrClient->processDocument($base64Content, $metadata);
                $results[$fieldName] = $response;
            } catch (Exception $e) {
                $results[$fieldName] = [
                    'error' => $e->getMessage(),
                    'filename' => $filename
                ];
            }
        }

        return $results;
    }

    /**
     * Update OCR results for all three talonario fields
     * 
     * @param array $rowData Record data containing 'codigo'
     * @param array $ocrResults OCR results keyed by field name (arc_talonario1_ocr, etc.)
     * @return bool True if update was successful
     */
    public function updateTalonariosOCR($rowData, $ocrResults)
    {
        $whereId = $rowData["codigo"];
        
        $fields = [
            'arc_talonario1_ocr' => $ocrResults['arc_talonario1'] ?? null,
            'arc_talonario2_ocr' => $ocrResults['arc_talonario2'] ?? null,
            'arc_talonario3_ocr' => $ocrResults['arc_talonario3'] ?? null,
        ];

        $setParts = [];
        $values = [];

        foreach ($fields as $field => $value) {

            if (isset($value["success"]) && $value["success"] == true) {
                $data_parsed = $this->updateNameAndJson($value);
                $fields[$field]["details"]["full_text"] = $data_parsed;
                $value = $data_parsed;
            }

            if ($value !== null) {
                $setParts[] = "{$field} = ?";
                $values[] = is_array($value) ? json_encode($value) : $value;
            }
        }

        if (empty($setParts)) {
            return false;
        }

        $setClause = implode(', ', $setParts);
        $values[] = $whereId;

        $stmt = $this->db->prepare("UPDATE {$this->table} SET {$setClause} WHERE codigo = ?");

        return $stmt->execute($values);
    }
    
    /**
     * Find records by conditions
     */
    public function where($column, $value)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE {$column} = ?");
        $stmt->execute([$value]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get all records
     */
    public function all()
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table}");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get records with limit
     */
    public function limit($limit)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} LIMIT ?");
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Insert a new record
     */
    public function insert(array $data)
    {
        $columns = implode(',', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        
        $stmt = $this->db->prepare("INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})");
        $result = $stmt->execute($data);
        
        if ($result) {
            return $this->db->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Update a record - updates all three talonario OCR fields
     * 
     * @param array $rowData Record data containing 'codigo'
     * @param array|string $json_string OCR results array or JSON string
     *        If array: expects keys 'arc_talonario1', 'arc_talonario2', 'arc_talonario3'
     *        If string: treated as JSON string for backward compatibility (updates arc_talonario1_ocr only)
     * @return bool True if update was successful
     */
    public function update($rowData, $json_string)
    {
        $whereId = $rowData["codigo"];

        // If json_string is a string, treat as legacy format (only arc_talonario1_ocr)
        if (is_string($json_string)) {
            $stmt = $this->db->prepare("UPDATE {$this->table} SET arc_talonario1_ocr = ? WHERE codigo = ?");
            return $stmt->execute([$json_string, $whereId]);
        }

        // If json_string is an array, use new format for all three fields
        return $this->updateTalonariosOCR($rowData, $json_string);
    }
    
    /**
     * Delete a record
     */
    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?");
        return $stmt->execute([$id]);
    }
    
    /**
     * Get the table name
     */
    public function getTable()
    {
        return $this->table;
    }
}
<?php

require_once 'ORMBase.php';
require_once 'Config.php';

/**
 * Document entity class represents a document record in the database
 */
class Document extends ORMBase
{
    protected $table;

    // Define properties that map to database columns (id, name, json as per requirements)
    public $id;
    public $name;
    public $json;

    /**
     * Constructor to initialize object properties
     */
    public function __construct($data = [])
    {
        // Initialize table name from config
        $this->table = Config::get('TABLE_NAME', 'documents');

        parent::__construct();

        if (!empty($data)) {
            $this->id = $data['id'] ?? null;
            $this->name = $data['name'] ?? null;
            $this->json = $data['json'] ?? null;
        }
    }
    
    /**
     * Find documents by name (since there's no status column anymore)
     */
    public function findByName($name, $limit = null)
    {
        $sql = "SELECT * FROM {$this->table} WHERE name LIKE :name";
        $params = [':name' => '%' . $name . '%'];

        if ($limit) {
            $sql .= " LIMIT :limit";
            $params[':limit'] = $limit;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function buildJsonString($data)
    {

        # $perciones_pat = '/(\d{1,3}(?:,\d{3})*\.\d{2})\s*TOTAL PERCEPCIONES:\s*DGPe difunde/s';
        # $perciones_pat = '/([\d,]+\.?\d*)\s*TOTAL PERCEPCIONES:\s*DGPe difunde/s';
        
        $perciones_pat = '/([\d,]+\.?\d*)\s*TOTAL PERCEPCIONES:/s';
        $descuentos_pat = '/TOTAL DESCUENTOS:\s*([\d.,]+)/';
        $desc_value = -1;
        $perc_value = -1;

        if (preg_match($descuentos_pat, $data, $matches)) {
            $desc_value = $matches[1];
        }        

        if (preg_match($perciones_pat, $data, $matches)) {
            $perc_value = $matches[1];
        }

        $jsonData = [
            'total_percepciones' => $perc_value,
            'total_descuentos' => $desc_value
        ];

        $json_string = json_encode($jsonData);
        return $json_string;
    }
    
    /**
     * Update document name and JSON data
     */
    public function updateNameAndJson($apiResponse)
    {
        $data = $apiResponse["details"]["full_text"];
        $json_string = $this->buildJsonString($data);

        return $json_string;
    }
    
    /**
     * Create a new document record
     */
    public function create($name, $json = null)
    {
        $data = [
            'name' => $name,
            'json' => $json !== null ? (is_array($json) ? json_encode($json) : $json) : ''
        ];

        return $this->insert($data);
    }
    
    /**
     * Get all documents for processing
     */
    public function getAllDocuments($limit = 10)
    {
        $sql = "SELECT * FROM {$this->table}";
        $params = [];

        if ($limit) {
            $sql .= " LIMIT :limit";
            $params[':limit'] = $limit;
        }

        $stmt = $this->db->prepare($sql);
        if ($limit) {
            $stmt->bindParam(':limit', $params[':limit'], PDO::PARAM_INT);
        }
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Convert object to array
     */
    public function toArray()
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'json' => $this->json
        ];
    }
}
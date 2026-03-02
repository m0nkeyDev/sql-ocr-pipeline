<?php

require_once 'Config.php';
require_once 'Encryption.php';

/**
 * OCRClient class handles communication with OCR API
 */
class OCRClient
{
    private $apiEndpoint;
    private $apiKey;
    private $encryption;
    private $timeout;

    /**
     * Initialize OCR client with configuration
     */
    public function __construct()
    {
        $this->apiEndpoint = Config::get('API_ENDPOINT');
        $this->apiKey = Config::get('API_KEY');
        $this->timeout = 30; // Default timeout in seconds
        $this->encryption = new Encryption();

        if (empty($this->apiEndpoint)) {
            throw new Exception('API endpoint is not defined in config');
        }

        if (empty($this->apiKey)) {
            throw new Exception('API key is not defined in config');
        }
    }

    /**
     * Send document to OCR API
     *
     * @param string $documentContent Base64 encoded document content
     * @param array $metadata Additional metadata to send with the request
     * @return array Response from OCR API
     */
    public function processDocument($documentContent, $metadata = [])
    {
        $payload = [
            'file' => $documentContent,
            'metadata' => $metadata,
            'title' => "kuka.pdf",
            'timestamp' => time(),
        ];

        // Optionally encrypt sensitive parts of the payload
        $encryptedPayload = $this->encryptPayload($payload);

        // Prepare headers
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey,
            'X-API-Key: ' . $this->apiKey,
            'User-Agent: PHPOCRClient/1.0'
        ];

        // Initialize cURL
        $ch = curl_init();
        
        // Set cURL options
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->apiEndpoint,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($encryptedPayload),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => true, 
            CURLOPT_FOLLOWLOCATION => true, // Follow redirects
            CURLOPT_MAXREDIRS => 3, // Max redirect count
        ]);

        // Execute the request
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);

        // Handle cURL errors
        if ($error) {
            throw new Exception("cURL Error: " . $error);
        }

        // Handle HTTP errors
        if ($httpCode >= 400) {
            throw new Exception("HTTP Error: {$httpCode} - " . $response);
        }

        // Decode and return the response
        $decodedResponse = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Invalid JSON response: " . json_last_error_msg());
        }

        // Decrypt response if needed
        return $this->decryptResponse($decodedResponse);
    }

    /**
     * Encrypt the request payload
     *
     * @param array $payload
     * @return array
     */
    private function encryptPayload($payload)
    {
        // For security, we might want to encrypt sensitive fields
        // In this case, we'll encrypt the document content
        $encryptedPayload = $payload;
        
        if (isset($encryptedPayload['document'])) {
            $encryptedPayload['document'] = $this->encryption->encryptForTransmission($encryptedPayload['document']);
        }
        
        return $encryptedPayload;
    }

    /**
     * Decrypt the API response
     *
     * @param array $response
     * @return array
     */
    private function decryptResponse($response)
    {
        // If the response contains encrypted data, decrypt it here
        // For now, assuming the response is not encrypted
        return $response;
    }

    /**
     * Set custom timeout for API requests
     *
     * @param int $seconds
     */
    public function setTimeout($seconds)
    {
        $this->timeout = $seconds;
    }
}
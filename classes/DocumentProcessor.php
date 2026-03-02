<?php

require_once 'Config.php';

/**
 * DocumentProcessor class handles reading documents from filesystem
 */
class DocumentProcessor
{
    private $documentsDir;

    /**
     * Initialize document processor with configuration
     */
    public function __construct()
    {
        $this->documentsDir = Config::get('DOCUMENTS_DIR');
        
        if (empty($this->documentsDir)) {
            throw new Exception('Documents directory is not defined in config');
        }

        // Ensure the directory exists
        if (!is_dir($this->documentsDir)) {
            throw new Exception("D0cuments directory does not exist: {$this->documentsDir}");
        }

        // Ensure the directory is readable
        if (!is_readable($this->documentsDir)) {
            throw new Exception("Documents directory is not readable: {$this->documentsDir}");
        }
    }

    /**
     * Read document file and return its content as base64 encoded string
     *
     * @param string $filename Name of the file to read
     * @return string Base64 encoded content of the file
     */
    public function readDocument($filename)
    {
        $fullPath = $this->documentsDir . DIRECTORY_SEPARATOR . $filename;

        // Validate the file path to prevent directory traversal attacks
        $realPath = realpath($fullPath);
        $realBaseDir = realpath($this->documentsDir);

        if (!$realPath || !str_starts_with($realPath, $realBaseDir)) {
            throw new Exception("Invalid file path: {$filename}");
        }

        // Check if file exists
        if (!file_exists($realPath)) {
            throw new Exception("File does not exist: {$realPath}");
        }

        // Check if file is readable
        if (!is_readable($realPath)) {
            throw new Exception("File is not readable: {$realPath}");
        }

        // Validate file extension to ensure it's an allowed type
        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'bmp', 'tiff', 'tif'];
        $extension = strtolower(pathinfo($realPath, PATHINFO_EXTENSION));

        if (!in_array($extension, $allowedExtensions)) {
            throw new Exception("File type not allowed: {$extension}. Allowed types: " . implode(', ', $allowedExtensions));
        }

        // Validate file size (e.g., max 10MB)
        $maxFileSize = 10 * 1024 * 1024; // 10MB in bytes
        $fileSize = filesize($realPath);

        if ($fileSize > $maxFileSize) {
            throw new Exception("File size exceeds limit: {$fileSize} bytes. Maximum allowed: {$maxFileSize} bytes");
        }

        // Read the file content
        $content = file_get_contents($realPath);

        if ($content === false) {
            throw new Exception("Failed to read file: {$realPath}");
        }

        // Encode the content in base64
        $base64Content = base64_encode($content);

        return $base64Content;
    }

    /**
     * Get the full path for a document
     *
     * @param string $filename
     * @return string
     */
    public function getDocumentPath($filename)
    {
        return $this->documentsDir . DIRECTORY_SEPARATOR . $filename;
    }

    /**
     * Validate if a file exists in the documents directory
     *
     * @param string $filename
     * @return bool
     */
    public function fileExists($filename)
    {
        $fullPath = $this->documentsDir . DIRECTORY_SEPARATOR . $filename;
        return file_exists($fullPath) && is_readable($fullPath);
    }
}
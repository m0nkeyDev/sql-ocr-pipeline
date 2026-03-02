<?php

require_once 'Config.php';

/**
 * Encryption class handles encryption and decryption of data
 */
class Encryption
{
    private $encryptionKey;
    private $method;

    /**
     * Initialize encryption parameters from config
     */
    public function __construct()
    {
        $this->encryptionKey = Config::get('ENCRYPTION_KEY');
        $this->method = Config::get('ENCRYPTION_METHOD', 'AES-256-CBC');

        if (empty($this->encryptionKey)) {
            throw new Exception('Encryption key is not defined in config');
        }

        // Validate key length for the chosen method
        $expectedKeyLength = openssl_cipher_iv_length($this->method) ?: 32;
        if (strlen($this->encryptionKey) !== $expectedKeyLength) {
            throw new Exception("Invalid encryption key length. Expected {$expectedKeyLength} characters.");
        }
    }

    /**
     * Encrypt data
     *
     * @param string $data
     * @return string Encrypted data in base64 format
     */
    public function encrypt($data)
    {
        $ivLength = openssl_cipher_iv_length($this->method);
        $iv = openssl_random_pseudo_bytes($ivLength);

        $encryptedData = openssl_encrypt($data, $this->method, $this->encryptionKey, 0, $iv);

        if ($encryptedData === false) {
            throw new Exception('Encryption failed');
        }

        // Combine IV and encrypted data
        $encryptedPayload = base64_encode($iv . $encryptedData);
        return $encryptedPayload;
    }

    /**
     * Decrypt data
     *
     * @param string $encryptedData Base64 encoded encrypted data
     * @return string Decrypted data
     */
    public function decrypt($encryptedData)
    {
        $encryptedData = base64_decode($encryptedData);

        if ($encryptedData === false) {
            throw new Exception('Invalid encrypted data format');
        }

        $ivLength = openssl_cipher_iv_length($this->method);
        $iv = substr($encryptedData, 0, $ivLength);
        $encryptedPayload = substr($encryptedData, $ivLength);

        $decryptedData = openssl_decrypt($encryptedPayload, $this->method, $this->encryptionKey, 0, $iv);

        if ($decryptedData === false) {
            throw new Exception('Decryption failed');
        }

        return $decryptedData;
    }

    /**
     * Encrypt and encode data to base64 for transmission
     *
     * @param string $data
     * @return string
     */
    public function encryptForTransmission($data)
    {
        return base64_encode($this->encrypt($data));
    }

    /**
     * Decrypt data received from transmission
     *
     * @param string $encodedEncryptedData
     * @return string
     */
    public function decryptFromTransmission($encodedEncryptedData)
    {
        $encryptedData = base64_decode($encodedEncryptedData);
        if ($encryptedData === false) {
            throw new Exception('Invalid encoded encrypted data');
        }
        return $this->decrypt($encryptedData);
    }
}
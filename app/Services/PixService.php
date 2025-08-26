<?php

namespace App\Services;

use App\Config\Config;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

class PixService
{
    private $pixKey;
    private $recipientName;
    
    public function __construct()
    {
        $this->pixKey = Config::getPixKeyCpf();
        $this->recipientName = Config::getPixRecipientName();
    }
    
    /**
     * Gera o payload PIX
     */
    public function generatePixPayload($amount, $description = '')
    {
        // Remover formatação do CPF
        $cpf = preg_replace('/[^0-9]/', '', $this->pixKey);
        
        // Validar CPF
        if (strlen($cpf) !== 11) {
            throw new \InvalidArgumentException('CPF inválido');
        }
        
        // Formatar valor (máximo 2 casas decimais)
        $amount = number_format($amount, 2, '.', '');
        
        // Construir payload PIX
        $payload = '';
        
        // Payload Format Indicator
        $payload .= $this->generateEMVTag('00', '01');
        
        // Point of Initiation Method (opcional)
        $payload .= $this->generateEMVTag('01', '12');
        
        // Merchant Account Information
        $merchantInfo = '';
        $merchantInfo .= $this->generateEMVTag('00', 'BR.GOV.BCB.PIX');
        $merchantInfo .= $this->generateEMVTag('01', $cpf);
        $payload .= $this->generateEMVTag('26', $merchantInfo);
        
        // Merchant Category Code
        $payload .= $this->generateEMVTag('52', '0000');
        
        // Transaction Currency
        $payload .= $this->generateEMVTag('53', '986'); // BRL
        
        // Transaction Amount
        if ($amount > 0) {
            $payload .= $this->generateEMVTag('54', $amount);
        }
        
        // Country Code
        $payload .= $this->generateEMVTag('58', 'BR');
        
        // Merchant Name
        $payload .= $this->generateEMVTag('59', substr($this->recipientName, 0, 25));
        
        // Merchant City
        $payload .= $this->generateEMVTag('60', 'SAO PAULO');
        
        // Additional Data Field Template
        if (!empty($description)) {
            $additionalData = $this->generateEMVTag('05', substr($description, 0, 25));
            $payload .= $this->generateEMVTag('62', $additionalData);
        }
        
        // CRC16
        $payload .= '6304';
        $crc = $this->calculateCRC16($payload);
        $payload .= strtoupper(dechex($crc));
        
        return $payload;
    }
    
    /**
     * Gera QR Code PIX
     */
    public function generateQrCode($amount, $description = '', $size = 300)
    {
        $payload = $this->generatePixPayload($amount, $description);
        
        $qrCode = new QrCode($payload);
        $qrCode->setSize($size);
        $qrCode->setMargin(10);
        
        $writer = new PngWriter();
        $result = $writer->write($qrCode);
        
        return [
            'payload' => $payload,
            'qr_code_data' => $result->getDataUri(),
            'qr_code_string' => $result->getString()
        ];
    }
    
    /**
     * Salva QR Code em arquivo
     */
    public function saveQrCodeToFile($amount, $description = '', $filePath = null, $size = 300)
    {
        if (!$filePath) {
            $filePath = sys_get_temp_dir() . '/pix_qr_' . time() . '.png';
        }
        
        $result = $this->generateQrCode($amount, $description, $size);
        file_put_contents($filePath, $result['qr_code_string']);
        
        return [
            'file_path' => $filePath,
            'payload' => $result['payload'],
            'qr_code_data' => $result['qr_code_data']
        ];
    }
    
    /**
     * Gera tag EMV
     */
    private function generateEMVTag($tag, $value)
    {
        $length = str_pad(strlen($value), 2, '0', STR_PAD_LEFT);
        return $tag . $length . $value;
    }
    
    /**
     * Calcula CRC16
     */
    private function calculateCRC16($data)
    {
        $crc = 0xFFFF;
        
        for ($i = 0; $i < strlen($data); $i++) {
            $crc ^= ord($data[$i]) << 8;
            
            for ($j = 0; $j < 8; $j++) {
                if ($crc & 0x8000) {
                    $crc = ($crc << 1) ^ 0x1021;
                } else {
                    $crc = $crc << 1;
                }
                $crc &= 0xFFFF;
            }
        }
        
        return $crc;
    }
    
    /**
     * Formata valor para exibição
     */
    public function formatAmount($amount)
    {
        return 'R$ ' . number_format($amount, 2, ',', '.');
    }
    
    /**
     * Valida CPF
     */
    private function validateCPF($cpf)
    {
        $cpf = preg_replace('/[^0-9]/', '', $cpf);
        
        if (strlen($cpf) != 11) {
            return false;
        }
        
        // Verifica se todos os dígitos são iguais
        if (preg_match('/(\d)\1{10}/', $cpf)) {
            return false;
        }
        
        // Calcula os dígitos verificadores
        for ($t = 9; $t < 11; $t++) {
            for ($d = 0, $c = 0; $c < $t; $c++) {
                $d += $cpf[$c] * (($t + 1) - $c);
            }
            $d = ((10 * $d) % 11) % 10;
            if ($cpf[$c] != $d) {
                return false;
            }
        }
        
        return true;
    }
}


<?php

class SMSService {
    private $provider;
    private $apiKey;
    private $apiSecret;
    private $senderId;
    
    public function __construct() {
        // Configure your SMS provider here
        // Options: 'africas_talking', 'twilio', 'pindo', 'test'
        $this->provider = 'test'; // Changed to test mode - will log SMS instead of sending
        
        // Configure your API credentials
        $this->apiKey = 'YOUR_API_KEY'; // Replace with your API key
        $this->apiSecret = 'YOUR_API_SECRET'; // Replace with your API secret
        $this->senderId = 'KIBUNGO-L2TH'; // Your sender ID
    }
    
    /**
     * Send SMS to patient with their identifier
     */
    public function sendPatientIdentifier($phoneNumber, $patientName, $identifier) {
        // Format phone number for Rwanda (ensure it starts with +250)
        $phoneNumber = $this->formatPhoneNumber($phoneNumber);
        
        if (!$phoneNumber) {
            return [
                'success' => false,
                'error' => 'Invalid phone number'
            ];
        }
        
        // Prepare message
        $message = "Dear {$patientName},\n\nYour registration at Kibungo L2TH is successful.\n\nYour Patient ID: {$identifier}\n\nPlease keep this ID for future visits.\n\nKibungo L2TH";
        
        // Send via configured provider
        switch ($this->provider) {
            case 'africas_talking':
                return $this->sendViaAfricasTalking($phoneNumber, $message);
            case 'twilio':
                return $this->sendViaTwilio($phoneNumber, $message);
            case 'pindo':
                return $this->sendViaPindo($phoneNumber, $message);
            default:
                // Log only mode (for testing)
                error_log("SMS to {$phoneNumber}: {$message}");
                return [
                    'success' => true,
                    'message' => 'SMS logged (test mode)',
                    'phone' => $phoneNumber
                ];
        }
    }
    
    /**
     * Format phone number for Rwanda
     */
    private function formatPhoneNumber($phone) {
        // Remove spaces, dashes, and special characters
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        
        // Handle different formats
        if (substr($phone, 0, 4) === '+250') {
            return $phone; // Already formatted
        } elseif (substr($phone, 0, 3) === '250') {
            return '+' . $phone;
        } elseif (substr($phone, 0, 1) === '0' && strlen($phone) === 10) {
            return '+25' . substr($phone, 1); // Convert 0788... to +25788...
        } elseif (strlen($phone) === 9) {
            return '+250' . $phone; // Add country code
        }
        
        return null; // Invalid format
    }
    
    /**
     * Send SMS via Africa's Talking
     */
    private function sendViaAfricasTalking($phoneNumber, $message) {
        try {
            $url = 'https://api.africastalking.com/version1/messaging';
            
            $data = [
                'username' => 'YOUR_USERNAME', // Replace with your Africa's Talking username
                'to' => $phoneNumber,
                'message' => $message,
                'from' => $this->senderId
            ];
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'apiKey: ' . $this->apiKey,
                'Content-Type: application/x-www-form-urlencoded'
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 201) {
                return [
                    'success' => true,
                    'message' => 'SMS sent successfully',
                    'provider' => 'Africa\'s Talking'
                ];
            } else {
                throw new Exception('SMS API returned status: ' . $httpCode);
            }
            
        } catch (Exception $e) {
            error_log("Africa's Talking SMS Error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Send SMS via Twilio
     */
    private function sendViaTwilio($phoneNumber, $message) {
        try {
            $accountSid = $this->apiKey;
            $authToken = $this->apiSecret;
            $twilioNumber = $this->senderId;
            
            $url = "https://api.twilio.com/2010-04-01/Accounts/{$accountSid}/Messages.json";
            
            $data = [
                'From' => $twilioNumber,
                'To' => $phoneNumber,
                'Body' => $message
            ];
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERPWD, "{$accountSid}:{$authToken}");
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 201) {
                return [
                    'success' => true,
                    'message' => 'SMS sent successfully',
                    'provider' => 'Twilio'
                ];
            } else {
                throw new Exception('Twilio API returned status: ' . $httpCode);
            }
            
        } catch (Exception $e) {
            error_log("Twilio SMS Error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Send SMS via Pindo (Rwanda)
     */
    private function sendViaPindo($phoneNumber, $message) {
        try {
            $url = 'https://api.pindo.io/v1/sms/';
            
            $data = [
                'to' => $phoneNumber,
                'text' => $message,
                'sender' => $this->senderId
            ];
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $this->apiKey,
                'Content-Type: application/json'
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 200 || $httpCode === 201) {
                return [
                    'success' => true,
                    'message' => 'SMS sent successfully',
                    'provider' => 'Pindo'
                ];
            } else {
                throw new Exception('Pindo API returned status: ' . $httpCode);
            }
            
        } catch (Exception $e) {
            error_log("Pindo SMS Error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}
?>

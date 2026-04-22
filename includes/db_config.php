<?php
/**
 * Database Configuration & Connection
 * Baby Care System
 */

// Database Configuration
define('DB_HOST', 'localhost:3306');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'baby_tracker');

// Python API Configuration
define('PYTHON_API_BASE_URL', 'http://127.0.0.1:5000/api');
define('PYTHON_API_TIMEOUT', 30);

// API Functions
class DatabaseHelper {
    private $conn;
    
    public function __construct() {
        $this->connect();
    }
    
    private function connect() {
        try {
            $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            
            if ($this->conn->connect_error) {
                throw new Exception("Connection Failed: " . $this->conn->connect_error);
            }
            
            $this->conn->set_charset("utf8mb4");
        } catch (Exception $e) {
            die("Database Connection Error: " . $e->getMessage());
        }
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    public function query($sql) {
        return $this->conn->query($sql);
    }
    
    public function escape($string) {
        return $this->conn->real_escape_string($string);
    }
    
    public function close() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
}

/**
 * Call Python AI API via cURL
 */
class PythonAIBridge {
    
    public static function callGrowthPrediction($ageMonths, $weight, $height, $gender = 'male') {
        $data = [
            'age_months' => (int)$ageMonths,
            'current_weight' => (float)$weight,
            'current_height' => (float)$height,
            'gender' => $gender
        ];
        
        return self::makeRequest(PYTHON_API_BASE_URL . '/growth-prediction', $data);
    }
    
    public static function callCryAnalysis($durationSeconds, $intensity, $timeOfDay, $lastFedMinutes = null, $ageMonths = null) {
        $data = [
            'duration_seconds' => (int)$durationSeconds,
            'intensity_1_10' => (int)$intensity,
            'time_of_day' => $timeOfDay,
            'last_fed_minutes_ago' => $lastFedMinutes,
            'age_months' => $ageMonths
        ];
        
        return self::makeRequest(PYTHON_API_BASE_URL . '/cry-analysis', $data);
    }
    
    public static function callSymptomGuidance($symptom, $temperature = 36.5, $durationHours = 1, $ageMonths = 6) {
        $data = [
            'symptom' => $symptom,
            'temperature' => (float)$temperature,
            'duration_hours' => (int)$durationHours,
            'age_months' => (int)$ageMonths
        ];
        
        return self::makeRequest(PYTHON_API_BASE_URL . '/symptom-guidance', $data);
    }
    
    private static function makeRequest($url, $data) {
        try {
            $ch = curl_init($url);
            
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_TIMEOUT, PYTHON_API_TIMEOUT);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            
            curl_close($ch);
            
            if ($error) {
                return [
                    'success' => false,
                    'error' => 'API Connection Error: ' . $error
                ];
            }
            
            if ($httpCode !== 200) {
                return [
                    'success' => false,
                    'error' => 'API Error: HTTP ' . $httpCode
                ];
            }
            
            return json_decode($response, true);
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => 'Exception: ' . $e->getMessage()
            ];
        }
    }
}

/**
 * Guest Data Helper
 */
class GuestDataHelper {
    private $db;
    
    public function __construct(DatabaseHelper $db) {
        $this->db = $db;
    }
    
    public function getGrowthStatistics() {
        $query = "SELECT 
                    COUNT(DISTINCT user_id) as total_babies,
                    AVG(weight) as avg_weight,
                    AVG(height) as avg_height,
                    COUNT(CASE WHEN is_archived = 0 THEN 1 END) as active_babies
                  FROM children
                  WHERE is_archived = 0";
        
        $result = $this->db->query($query);
        return $result->fetch_assoc() ?? [];
    }
    
    public function getVaccinationStatistics() {
        $query = "SELECT 
                    COUNT(*) as total_vaccines,
                    COUNT(CASE WHEN status = 'administered' THEN 1 END) as administered,
                    COUNT(CASE WHEN status = 'due' THEN 1 END) as due,
                    COUNT(CASE WHEN status = 'missed' THEN 1 END) as missed
                  FROM child_vaccines";
        
        $result = $this->db->query($query);
        return $result->fetch_assoc() ?? [];
    }
    
    public function getCommonSymptoms() {
        $query = "SELECT id, symptom_name, description, severity_level, home_remedies, when_to_see_doctor
                  FROM common_symptoms
                  LIMIT 8";
        
        $result = $this->db->query($query);
        $symptoms = [];
        
        while ($row = $result->fetch_assoc()) {
            $symptoms[] = $row;
        }
        
        return $symptoms;
    }
    
    public function getGrowthBenchmarks($ageMonths = null) {
        if ($ageMonths === null) {
            $query = "SELECT * FROM growth_standards ORDER BY age_months";
        } else {
            $query = "SELECT * FROM growth_standards 
                     WHERE age_months = " . intval($ageMonths);
        }
        
        $result = $this->db->query($query);
        $benchmarks = [];
        
        while ($row = $result->fetch_assoc()) {
            $benchmarks[] = $row;
        }
        
        return $benchmarks;
    }
    
    public function saveLandingStatistic($key, $value, $description = null) {
        $conn = $this->db->getConnection();
        $key = $conn->real_escape_string($key);
        $value = $conn->real_escape_string($value);
        $description = $conn->real_escape_string($description ?? '');
        
        $query = "INSERT INTO landing_statistics (stat_key, stat_value, description)
                 VALUES ('$key', '$value', '$description')
                 ON DUPLICATE KEY UPDATE 
                 stat_value = '$value',
                 description = '$description'";
        
        return $this->db->query($query);
    }
    
    public function saveAIAnalysis($guestName, $guestEmail, $analysisType, $inputData, $result, $confidenceScore = null) {
        $conn = $this->db->getConnection();
        
        $guestName = $conn->real_escape_string($guestName);
        $guestEmail = $conn->real_escape_string($guestEmail);
        $analysisType = $conn->real_escape_string($analysisType);
        $inputJson = json_encode($inputData);
        $resultJson = json_encode($result);
        
        $query = "INSERT INTO guest_ai_analysis 
                 (guest_name, guest_email, analysis_type, input_data, ai_result, confidence_score)
                 VALUES ('$guestName', '$guestEmail', '$analysisType', '$inputJson', '$resultJson', " . 
                 ($confidenceScore !== null ? floatval($confidenceScore) : 'NULL') . ")";
        
        return $this->db->query($query);
    }
    public function getParentsCount() {
    $query = "SELECT COUNT(*) as parent_count 
              FROM users 
              WHERE user_type = 'parent'";
    
    $result = $this->db->query($query);
    
    if ($result === false) {
        error_log("خطأ في استعلام عدد الآباء: " . $this->db->getConnection()->error);
        return 0;
    }
    
    $row = $result->fetch_assoc();
    return (int) ($row['parent_count'] ?? 0);
}
}
?>

<?php
require_once __DIR__ . '/../config/config.php';

class SystemConfig {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function get($key, $default = null) {
        $stmt = $this->db->prepare("SELECT config_value FROM system_config WHERE config_key = ?");
        $stmt->bind_param("s", $key);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result ? $result['config_value'] : $default;
    }
    
    public function set($key, $value, $userId = null) {
        $stmt = $this->db->prepare("
            UPDATE system_config SET config_value = ?, updated_by = ? WHERE config_key = ?
        ");
        $stmt->bind_param("sis", $value, $userId, $key);
        
        if ($stmt->execute()) {
            logActivity($userId, 'update_config', "Updated config: $key = $value");
            return true;
        }
        return false;
    }
    
    public function getAll() {
        $result = $this->db->query("SELECT * FROM system_config ORDER BY config_key");
        $configs = [];
        while ($row = $result->fetch_assoc()) {
            $configs[$row['config_key']] = $row;
        }
        return $configs;
    }
    
    public function getTransactionTypes() {
        $result = $this->db->query("SELECT * FROM transaction_types WHERE is_active = 1 ORDER BY type_name");
        $types = [];
        while ($row = $result->fetch_assoc()) {
            $types[] = $row;
        }
        return $types;
    }
    
    public function updateTransactionType($id, $data) {
        $updates = [];
        $params = [];
        $types = "";
        
        if (isset($data['type_name'])) {
            $updates[] = "type_name = ?";
            $params[] = $data['type_name'];
            $types .= "s";
        }
        
        if (isset($data['priority_weight'])) {
            $updates[] = "priority_weight = ?";
            $params[] = $data['priority_weight'];
            $types .= "d";
        }
        
        if (isset($data['estimated_service_time'])) {
            $updates[] = "estimated_service_time = ?";
            $params[] = $data['estimated_service_time'];
            $types .= "i";
        }
        
        if (isset($data['is_active'])) {
            $updates[] = "is_active = ?";
            $params[] = $data['is_active'];
            $types .= "i";
        }
        
        if (empty($updates)) return false;
        
        $params[] = $id;
        $types .= "i";
        
        $sql = "UPDATE transaction_types SET " . implode(", ", $updates) . " WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        return $stmt->execute();
    }
    
    public function getPriorityCategories() {
        $result = $this->db->query("SELECT * FROM priority_categories WHERE is_active = 1 ORDER BY priority_level DESC");
        $categories = [];
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
        return $categories;
    }
    
    public function updatePriorityCategory($id, $data) {
        $updates = [];
        $params = [];
        $types = "";
        
        if (isset($data['category_name'])) {
            $updates[] = "category_name = ?";
            $params[] = $data['category_name'];
            $types .= "s";
        }
        
        if (isset($data['priority_level'])) {
            $updates[] = "priority_level = ?";
            $params[] = $data['priority_level'];
            $types .= "i";
        }
        
        if (isset($data['is_active'])) {
            $updates[] = "is_active = ?";
            $params[] = $data['is_active'];
            $types .= "i";
        }
        
        if (empty($updates)) return false;
        
        $params[] = $id;
        $types .= "i";
        
        $sql = "UPDATE priority_categories SET " . implode(", ", $updates) . " WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        return $stmt->execute();
    }
    
    public function backupDatabase() {
        $tables = [];
        $result = $this->db->query("SHOW TABLES");
        while ($row = $result->fetch_row()) {
            $tables[] = $row[0];
        }
        
        $backup = "";
        foreach ($tables as $table) {
            $result = $this->db->query("SELECT * FROM $table");
            $numFields = $result->field_count;
            
            $backup .= "DROP TABLE IF EXISTS $table;\n";
            $createTable = $this->db->query("SHOW CREATE TABLE $table")->fetch_row();
            $backup .= $createTable[1] . ";\n\n";
            
            while ($row = $result->fetch_row()) {
                $backup .= "INSERT INTO $table VALUES(";
                for ($i = 0; $i < $numFields; $i++) {
                    $row[$i] = addslashes($row[$i]);
                    $row[$i] = str_replace("\n", "\\n", $row[$i]);
                    $backup .= isset($row[$i]) ? '"' . $row[$i] . '"' : '""';
                    if ($i < $numFields - 1) $backup .= ',';
                }
                $backup .= ");\n";
            }
            $backup .= "\n\n";
        }
        
        return $backup;
    }
    
    public function downloadBackup() {
        $backup = $this->backupDatabase();
        $filename = 'qodss_backup_' . date('Y-m-d_H-i-s') . '.sql';
        
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($backup));
        
        echo $backup;
        exit;
    }
}
?>

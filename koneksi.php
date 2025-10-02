<?php
/**
 * File Koneksi Database SIKEMAS
 * Sistem Keuangan Mahasiswa
 * 
 * @author Administrator
 * @version 1.0
 */

// Konfigurasi database
$host = "localhost";
$username = "root";
$password = "";
$database = "mhs";

// Create connection
$conn = mysqli_connect($host, $username, $password, $database);

// Check connection
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Set charset to utf8
mysqli_set_charset($conn, "utf8");

// Function to execute query and return result
function query($sql) {
    global $conn;
    $result = mysqli_query($conn, $sql);
    
    if (!$result) {
        // Log error untuk debugging (dalam production, jangan tampilkan error detail)
        error_log("Query Error: " . mysqli_error($conn) . " - SQL: " . $sql);
        die("Terjadi kesalahan dalam proses data. Silakan coba lagi.");
    }
    
    return $result;
}

// Function to escape string for security
function escape($string) {
    global $conn;
    return mysqli_real_escape_string($conn, $string);
}

// Function to get single row
function getSingle($sql) {
    $result = query($sql);
    return mysqli_fetch_assoc($result);
}

// Function to get multiple rows
function getAll($sql) {
    $result = query($sql);
    $rows = [];
    
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    
    return $rows;
}

// Function to insert data and return last insert ID
function insert($sql) {
    global $conn;
    query($sql);
    return mysqli_insert_id($conn);
}

// Function to update data
function update($sql) {
    return query($sql);
}

// Function to delete data
function delete($sql) {
    return query($sql);
}

// Function to count rows
function countRows($sql) {
    $result = query($sql);
    return mysqli_num_rows($result);
}

// Function to verify user credentials
function verifyUser($username, $password) {
    $username = escape($username);
    $query = "SELECT * FROM user WHERE username = '$username'";
    $result = query($query);
    
    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        
        // Untuk development: password plain text
        // Untuk production: gunakan password_verify()
        if ($password === $user['password']) {
            return $user;
        }
        
        // Jika menggunakan password hash:
        // if (password_verify($password, $user['password'])) {
        //     return $user;
        // }
    }
    
    return false;
}

// Function to get user by username
function getUserByUsername($username) {
    $username = escape($username);
    return getSingle("SELECT * FROM user WHERE username = '$username'");
}

// Function to check if record exists
function recordExists($table, $field, $value) {
    $value = escape($value);
    $query = "SELECT COUNT(*) as total FROM $table WHERE $field = '$value'";
    $result = getSingle($query);
    return $result['total'] > 0;
}

// Function to get paginated data
function getPaginatedData($sql, $page = 1, $per_page = 10) {
    $offset = ($page - 1) * $per_page;
    $sql .= " LIMIT $offset, $per_page";
    return getAll($sql);
}

// Function to get total pages for pagination
function getTotalPages($sql, $per_page = 10) {
    $result = getSingle("SELECT COUNT(*) as total FROM ($sql) as count_table");
    $total_records = $result['total'];
    return ceil($total_records / $per_page);
}

// Function to begin transaction
function beginTransaction() {
    global $conn;
    mysqli_begin_transaction($conn);
}

// Function to commit transaction
function commitTransaction() {
    global $conn;
    mysqli_commit($conn);
}

// Function to rollback transaction
function rollbackTransaction() {
    global $conn;
    mysqli_rollback($conn);
}

// Function to get last error
function getLastError() {
    global $conn;
    return mysqli_error($conn);
}

// Function to get affected rows
function getAffectedRows() {
    global $conn;
    return mysqli_affected_rows($conn);
}

// Function to close connection (optional, as PHP auto closes)
function closeConnection() {
    global $conn;
    if ($conn) {
        mysqli_close($conn);
    }
}

// Function to sanitize input data
function sanitize($data) {
    global $conn;
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return mysqli_real_escape_string($conn, trim($data));
}

// Function to generate WHERE clause from array
function buildWhereClause($conditions) {
    if (empty($conditions)) {
        return '';
    }
    
    $where_parts = [];
    foreach ($conditions as $field => $value) {
        if (is_array($value)) {
            // Untuk kondisi IN
            $in_values = array_map('escape', $value);
            $where_parts[] = "$field IN ('" . implode("','", $in_values) . "')";
        } else {
            $where_parts[] = "$field = '" . escape($value) . "'";
        }
    }
    
    return "WHERE " . implode(' AND ', $where_parts);
}

// Function untuk backup database (sederhana)
function backupDatabase($backup_path = 'backups/') {
    global $host, $username, $password, $database;
    
    if (!is_dir($backup_path)) {
        mkdir($backup_path, 0755, true);
    }
    
    $backup_file = $backup_path . 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    $command = "mysqldump --host=$host --user=$username --password=$password $database > $backup_file";
    
    system($command, $output);
    
    if ($output === 0 && file_exists($backup_file)) {
        return $backup_file;
    }
    
    return false;
}

// Function untuk mendapatkan statistik database
function getDatabaseStats() {
    $stats = [];
    
    // Total mahasiswa
    $stats['total_mahasiswa'] = getSingle("SELECT COUNT(*) as total FROM mahasiswa")['total'];
    
    // Total user
    $stats['total_user'] = getSingle("SELECT COUNT(*) as total FROM user")['total'];
    
    // Total biaya
    $stats['total_biaya'] = getSingle("SELECT COUNT(*) as total FROM biaya")['total'];
    
    // Total pembayaran
    $stats['total_pembayaran'] = getSingle("SELECT COUNT(*) as total FROM pembayaran")['total'];
    
    // Total nominal pembayaran
    $stats['total_nominal'] = getSingle("SELECT SUM(nominal_bayar) as total FROM pembayaran")['total'] ?: 0;
    
    return $stats;
}

// Auto close connection ketika script selesai
register_shutdown_function('closeConnection');

// Set timezone
date_default_timezone_set('Asia/Jakarta');

?>
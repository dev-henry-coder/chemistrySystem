<?php
// =========================================================
// 🚨 CONFIGURATION: REPLACE THESE WITH YOUR ACTUAL DETAILS 
// =========================================================
$host     = '127.0.0.1';
$user     = 'root';               // Your database username
$password = '';                   // Your database password
$database = 'medicine_management'; // The database name
// =========================================================

// File setup
$filename = $database . '_export_' . date('Y-m-d_H-i-s') . '.sql';

// Connect to the database
$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    // Stop execution and show error if connection fails
    die("Database Connection failed: " . $conn->connect_error);
}

// Function to dump the database structure and data
function exportDatabase($conn, $databaseName)
{
    $tables = array();

    // 1. Get all table names
    $result = $conn->query("SHOW TABLES");
    while ($row = $result->fetch_row()) {
        $tables[] = $row[0];
    }

    // 2. Add SQL headers
    $final_sql = "-- phpMyAdmin SQL Dump\n"
        . "-- Database: `" . $databaseName . "`\n"
        . "-- Generation Time: " . date('M d, Y at h:i A') . "\n\n"
        . "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n"
        . "START TRANSACTION;\n"
        . "SET time_zone = \"+00:00\";\n\n"
        . "/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;\n"
        . "/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;\n"
        . "/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;\n"
        . "/*!40101 SET NAMES utf8mb4 */;\n\n";

    // 3. Loop through tables to get structure and data
    foreach ($tables as $table) {
        $result = $conn->query("SELECT * FROM `" . $table . "`");
        $num_fields = $result->field_count;

        // Table Structure (DROP, CREATE TABLE)
        $final_sql .= 'DROP TABLE IF EXISTS `' . $table . '`;';
        $row2 = $conn->query("SHOW CREATE TABLE `" . $table . "`")->fetch_row();
        $final_sql .= "\n\n" . $row2[1] . ";\n\n";

        // Table Data (INSERT INTO)
        while ($row = $result->fetch_row()) {
            $final_sql .= 'INSERT INTO `' . $table . '` VALUES(';
            $data_row = array();
            for ($j = 0; $j < $num_fields; $j++) {
                $value = isset($row[$j]) ? $row[$j] : '';

                // Escape special characters and handle NULL
                $value = $conn->real_escape_string($value);
                $value = str_replace("\n", "\\n", $value);

                if (isset($row[$j]) && $row[$j] !== NULL) {
                    $data_row[] = '"' . $value . '"';
                } else {
                    $data_row[] = 'NULL'; // Use NULL for empty values in SQL
                }
            }
            $final_sql .= implode(',', $data_row) . ");\n";
        }
        $final_sql .= "\n\n\n";
    }

    // 4. Add SQL footer
    $final_sql .= "COMMIT;\n\n"
        . "/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;\n"
        . "/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;\n"
        . "/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;\n";

    return $final_sql;
}

// Generate the SQL content
$sql_dump = exportDatabase($conn, $database);
$conn->close();

// =========================================================
// 5. FORCE BROWSER DOWNLOAD using HTTP HEADERS
// =========================================================
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Transfer-Encoding: binary');
header('Content-Length: ' . strlen($sql_dump));
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Expires: 0');

// Output the SQL dump to the browser
echo $sql_dump;
exit;

<?php
$envFile = __DIR__ . '/../env.php';
if (!file_exists($envFile)) $envFile = '/home/statrinth/domains/statrinth.minecraftr.us/private_html/env.branch.php';
require_once $envFile;

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$table = "projects";
$sql = "SELECT * FROM $table";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "project_id: " . $row["project_id"] . " - project_name: " . $row["project_name"] . " - summary: " . $row["summary"] . "<br>";
    }
} else {
    echo "0 results";
}
$conn->close();

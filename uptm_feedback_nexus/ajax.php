<?php
require_once "config.php";

header('Content-Type: application/json');

if (isset($_GET['program_id']) && !empty($_GET['program_id'])) {
    $program_id = (int)$_GET['program_id'];
    $subjects = [];

    $sql = "SELECT subject_id, subject_name FROM subjects WHERE program_id = ?";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $program_id);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $subjects[] = [
                'id' => $row['subject_id'],
                'name' => htmlspecialchars($row['subject_name'])
            ];
        }
        $stmt->close();
    }
    echo json_encode(['success' => true, 'subjects' => $subjects]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid program ID provided.']);
}

$conn->close();
?>
<?php
session_start();
require_once 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    if (empty($_POST['selected_subject_id']) || empty($_POST['overall_rating'])) {
        $_SESSION['error'] = "Error: Subject selection and rating are required to submit feedback.";
        header("Location: index.php");
        exit;
    }

    $subject_id = filter_var($_POST['selected_subject_id'], FILTER_VALIDATE_INT);
    $rating_score = filter_var($_POST['overall_rating'], FILTER_VALIDATE_INT);
    $feedback_comment = trim($_POST['feedback_comment'] ?? '');

    $is_anonymous = isset($_POST['is_anonymous']) && $_POST['is_anonymous'] == '1' ? 1 : 0;
    
    $student_id = null;
    $student_email = null;

    if ($is_anonymous == 0) {
        $student_id = trim($_POST['student_id'] ?? '');
        $student_email = trim($_POST['student_email'] ?? '');
        
        if (empty($student_id) || empty($student_email)) {
             $_SESSION['error'] = "Error: Student ID and Email are required for non-anonymous submission. Please go back and fill them.";
             header("Location: index.php");
             exit;
        }
    }

    $sql = "INSERT INTO feedback (subject_id, student_id_number, student_email, is_anonymous, rating_score, feedback_comment) 
            VALUES (?, ?, ?, ?, ?, ?)";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ississ", 
            $subject_id, 
            $student_id, 
            $student_email, 
            $is_anonymous, 
            $rating_score, 
            $feedback_comment
        );

        if ($stmt->execute()) {
            $_SESSION['message'] = "✅ Thank you! Your feedback has been successfully submitted to the UPTM Feedback Nexus.";
        } else {
            $_SESSION['error'] = "Database Error: Could not submit feedback. " . $stmt->error;
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "Database Error: Prepared statement failed. " . $conn->error;
    }

    $conn->close();
    
    header("Location: index.php");
    exit;

} else {
    header("Location: index.php");
    exit;
}
?>
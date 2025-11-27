<?php
session_start();

// Ensure admin is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: admin_login.php");
    exit;
}

require_once "config.php";

$feedback_id = $_GET['id'] ?? null;
$feedback = null;
$error_message = "";
$success_message = "";

// --- 1. Fetch the specific feedback entry ---
if (empty($feedback_id) || !is_numeric($feedback_id)) {
    header("location: admin_dashboard.php");
    exit;
}

$sql = "
    SELECT 
        f.feedback_id, f.student_id_number, f.student_email, f.is_anonymous, 
        f.rating_score, f.feedback_comment, f.submission_date, f.admin_response,
        s.subject_name, p.program_name, p.program_level
    FROM 
        feedback f
    INNER JOIN 
        subjects s ON f.subject_id = s.subject_id
    INNER JOIN
        programs p ON s.program_id = p.program_id
    WHERE f.feedback_id = ?
";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $feedback_id);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($result->num_rows == 1) {
            $feedback = $result->fetch_assoc();
        } else {
            $error_message = "Error: Feedback ID not found.";
        }
        $result->free();
    } else {
        $error_message = "Database Error: Could not execute query.";
    }
    $stmt->close();
} else {
    $error_message = "Database Error: Could not prepare query.";
}

// --- 2. Handle Admin Response Submission ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && $feedback) {
    $response_text = trim($_POST['admin_response'] ?? '');
    
    if (empty($response_text)) {
        $error_message = "Admin response cannot be empty.";
    } else {
        $update_sql = "UPDATE feedback SET admin_response = ? WHERE feedback_id = ?";
        
        if ($update_stmt = $conn->prepare($update_sql)) {
            $update_stmt->bind_param("si", $response_text, $feedback_id);
            
            if ($update_stmt->execute()) {
                // Set success message in session for redirect
                $_SESSION['success_message'] = "✅ Response for Feedback ID {$feedback_id} has been successfully submitted.";
                // Redirect back to dashboard to clear POST data and show the success message
                header("location: admin_dashboard.php");
                exit;
            } else {
                $error_message = "Database Update Error: " . $update_stmt->error;
            }
            $update_stmt->close();
        } else {
            $error_message = "Database Update Error: Could not prepare update statement.";
        }
    }
}

$conn->close();

function renderStars($score) {
    $stars = str_repeat('<span style="color: gold; font-size: 1.2em;">★</span>', $score);
    return $stars . " (" . $score . "/5)";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Respond to Feedback #<?php echo htmlspecialchars($feedback_id); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="styles.css?v=4">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .response-card {
            background: var(--card-bg);
            padding: 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow-medium);
            margin-top: 20px;
        }
        .feedback-details {
            border: 1px solid var(--border-color);
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            background-color: #f8f9fa;
        }
        .feedback-details p strong {
            display: inline-block;
            width: 120px;
            color: var(--secondary-color);
        }
        textarea#admin_response {
            width: 100%;
            min-height: 200px;
            padding: 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
            resize: vertical;
            font-size: 1em;
            box-sizing: border-box;
        }
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        .form-actions button, .form-actions a {
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
        }
        .btn-submit {
            background-color: var(--success-color);
            color: white;
            flex-grow: 1;
        }
        .btn-submit:hover {
            background-color: #1e7e34;
        }
        .btn-cancel {
            background-color: var(--medium-text);
            color: white;
            flex-grow: 0;
        }
        .btn-cancel:hover {
            background-color: #5a6268;
        }
    </style>
</head>
<body>

<header>
    <div class="header-wrapper">
        <div class="header-brand">
            <img src="pageHeaderTitleImage_en_US.jpg" width="2560" height="1009" alt="UPTM Logo"/>
            <h1>Admin Dashboard</h1>
        </div>
        <nav>
            <a href="index.php">👤 Student Form</a>
            <a href="admin_dashboard.php" class="active-nav">📊 Dashboard</a>
            <a href="logout.php" style="color: #ED1C24;">🚪 Logout</a>
        </nav>
    </div>
</header>

<main class="container">
    <h2><i class="fas fa-reply"></i> Respond to Feedback #<?php echo htmlspecialchars($feedback_id); ?></h2>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert success"><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></div>
    <?php endif; ?>
    <?php if ($error_message): ?>
        <div class="alert error"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <?php if ($feedback): ?>
    <div class="response-card">
        <h3>Original Feedback Details</h3>
        <div class="feedback-details">
            <p><strong>Date:</strong> <?php echo date("Y-m-d H:i", strtotime($feedback['submission_date'])); ?></p>
            <p><strong>Program:</strong> <?php echo htmlspecialchars($feedback['program_level'] . " / " . $feedback['program_name']); ?></p>
            <p><strong>Subject:</strong> <?php echo htmlspecialchars($feedback['subject_name']); ?></p>
            <p><strong>Rating:</strong> <?php echo renderStars($feedback['rating_score']); ?></p>
            <p><strong>Student:</strong> 
                <?php if ($feedback['is_anonymous']): ?>
                    Anonymous
                <?php else: ?>
                    <?php echo htmlspecialchars($feedback['student_id_number']); ?> (<?php echo htmlspecialchars($feedback['student_email']); ?>)
                <?php endif; ?>
            </p>
            <p style="margin-top: 15px;"><strong>Comment:</strong><br><?php echo nl2br(htmlspecialchars($feedback['feedback_comment'] ?: '— No Comment —')); ?></p>
        </div>

        <form method="POST" action="admin_respond.php?id=<?php echo htmlspecialchars($feedback_id); ?>">
            <label for="admin_response"><h3>Your Official Response:</h3></label>
            <textarea name="admin_response" id="admin_response" required placeholder="Type your official administrative reply here..."><?php echo htmlspecialchars($feedback['admin_response'] ?? ''); ?></textarea>
            <div class="form-actions">
                <a href="admin_dashboard.php" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                <button type="submit" class="btn-submit"><i class="fas fa-paper-plane"></i> Submit Response</button>
            </div>
            <p style="color: var(--medium-text); font-size: 0.9em; margin-top: 10px;">Submitting a response will make it visible to the student via the "Check Admin Reply" portal.</p>
        </form>
    </div>
    <?php endif; ?>
</main>

<footer>
    </footer>

</body>
</html>
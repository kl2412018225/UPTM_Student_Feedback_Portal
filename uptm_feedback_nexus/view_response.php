<?php
session_start();
require_once "config.php";

$search_term = '';
$results = [];
$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $search_term = trim($_POST['search_id'] ?? '');

    if (empty($search_term)) {
        $message = '<div class="alert error">Please enter a Student ID or Email to search.</div>';
    } else {
        // SQL to find feedback that has an admin response AND matches the student ID or email
        $sql = "
            SELECT 
                f.feedback_id, f.feedback_comment, f.submission_date, f.admin_response,
                s.subject_name
            FROM 
                feedback f
            INNER JOIN 
                subjects s ON f.subject_id = s.subject_id
            WHERE 
                (f.student_id_number = ? OR f.student_email = ?) 
                AND f.is_anonymous = 0 
                AND f.admin_response IS NOT NULL 
            ORDER BY 
                f.submission_date DESC
        ";

        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ss", $search_term, $search_term);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                $results = $result->fetch_all(MYSQLI_ASSOC);
                $result->free();
                
                if (empty($results)) {
                    $message = '<div class="alert info">No official administrative replies were found for the provided Student ID or Email.</div>';
                }
            } else {
                $message = '<div class="alert error">Database Query Error: Could not execute search.</div>';
            }
            $stmt->close();
        } else {
            $message = '<div class="alert error">Database Connection Error: Could not prepare query.</div>';
        }
    }
}
$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Admin Response - UPTM Feedback Portal</title>
    <link rel="stylesheet" href="styles.css?v=4">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .response-check-box {
            max-width: 800px;
            margin: 40px auto;
            padding: 30px;
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow-medium);
            text-align: center;
        }
        .form-control { width: 100%; padding: 12px 15px; margin-bottom: 20px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; font-size: 1em; }
        .btn-primary { width: 100%; background-color: var(--primary-color); color: #fff; padding: 12px; border: none; border-radius: 6px; cursor: pointer; font-size: 1.05em; font-weight: bold; transition: background-color 0.3s; }
        .btn-primary:hover { background-color: #d8181e; }
        
        .reply-card {
            margin-top: 25px;
            text-align: left;
            border: 2px solid var(--secondary-color);
            border-radius: 8px;
            padding: 20px;
            background-color: #e6eff7; /* Light blue background */
        }
        .reply-card h4 {
            color: var(--secondary-color);
            border-bottom: 1px solid var(--secondary-color);
            padding-bottom: 10px;
            margin-bottom: 15px;
            font-size: 1.3em;
        }
        .original-comment {
            border-left: 3px solid var(--medium-text);
            padding-left: 15px;
            margin: 15px 0;
            font-style: italic;
            color: var(--medium-text);
        }
        .admin-response-text {
            background-color: var(--card-bg);
            padding: 15px;
            border-radius: 5px;
            white-space: pre-wrap;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .alert { text-align: left; margin-top: 20px; }
    </style>
</head>
<body>

<header>
    <div class="header-wrapper">
        <div class="header-brand">
            <img src="pageHeaderTitleImage_en_US.jpg" width="2560" height="1009" alt="UPTM Logo"/>
            <h1>UPTM Student Feedback Portal</h1>
        </div>
        <nav>
            <a href="index.php">👤 Student Form</a>
            <a href="about.htm">ⓘ About Us</a>
            <a href="contact.htm">☏ Contact Us</a>
            <a href="view_response.php" class="active-nav">📧 Check Admin Reply</a>
            <a href="admin_login.php">🛡️ Admin Login</a>
        </nav>
    </div>
</header>

<main class="container">
    <div class="response-check-box">
        <h2><i class="fas fa-reply"></i> Check Your Feedback Status</h2>
        <p>Enter the Student ID or Email you used when submitting non-anonymous feedback to check for an official reply.</p>
        
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <label for="search_id" style="display: block; text-align: left; font-weight: bold; margin-bottom: 5px;">Search ID/Email:</label>
            <input type="text" name="search_id" id="search_id" 
                   class="form-control" 
                   placeholder="Your Student ID or Email" 
                   value="<?php echo htmlspecialchars($search_term); ?>"
                   required>
            
            <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Search for Reply</button>
        </form>

        <?php echo $message; ?>

        <?php if (!empty($results)): ?>
            <h3 style="margin-top: 30px; text-align: left;">Found <?php echo count($results); ?> Admin Replies:</h3>
            <?php foreach ($results as $reply): ?>
                <div class="reply-card">
                    <h4>Reply for Subject: <?php echo htmlspecialchars($reply['subject_name']); ?></h4>
                    <p>Submitted on: <?php echo date("Y-m-d", strtotime($reply['submission_date'])); ?></p>
                    
                    <div class="original-comment">
                        <strong>Your Feedback Comment:</strong><br>
                        <?php echo nl2br(htmlspecialchars($reply['feedback_comment'] ?: '— No Comment Provided —')); ?>
                    </div>
                    
                    <p style="font-weight: bold; margin-top: 20px;">Official UPTM Response:</p>
                    <div class="admin-response-text">
                        <?php echo nl2br(htmlspecialchars($reply['admin_response'])); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </div>
</main>

<footer>
    <div class="footer-content">
        <div class="footer-contact">
            <h3>Contact Information</h3>
            <p>
                UNIVERSITI POLY-TECH MALAYSIA<br>
                Kuala Lumpur Campus<br>
                Jalan 7/91, Taman Shamelin Perkasa, 56100 Cheras, Kuala Lumpur<br>
                General Line: +603 9206 9700<br>
                General Enquiry : <a href="mailto:enquiry@uptm.edu.my">enquiry@uptm.edu.my</a>
            </p>
        </div>

        <div class="footer-social">
            <h3>Follow Us</h3>
            <p>
                <a href="https://www.instagram.com/uptm_official/" target="_blank"><img src="https://upload.wikimedia.org/wikipedia/commons/thumb/9/95/Instagram_logo_2022.svg/1000px-Instagram_logo_2022.svg.png" alt="Instagram" class="social-icon"></a>
                <a href="https://www.facebook.com/uptm.official/" target="_blank"><img src="https://static.vecteezy.com/system/resources/thumbnails/053/986/346/small/facebook-icon-logo-symbol-free-png.png" alt="Facebook" class="social-icon"></a>
                <a href="https://www.youtube.com/@uptm_official" target="_blank"><img src="https://upload.wikimedia.org/wikipedia/commons/thumb/0/09/YouTube_full-color_icon_%282017%29.svg/1024px-YouTube_full-color_icon_%282017%29.svg.png" alt="YouTube" class="social-icon"></a>
            </p>
        </div>
    </div>
    <div class="footer-bottom">
        &copy; <?php echo date("Y"); ?> UPTM Student Feedback Portal. All rights reserved.
    </div>
</footer>

</body>
</html>
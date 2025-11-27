<?php
session_start();

if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: admin_login.php");
    exit;
}

require_once "config.php";

$feedback_data = [];
$error_message = "";
$success_message = "";
$filter_level = $_GET['program_level'] ?? 'all'; // Get filter from URL

// --- 1. HANDLE DELETE ACTION (UPDATED: Preserves filter level) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_feedback_id'])) {
    $delete_id = filter_var($_POST['delete_feedback_id'], FILTER_SANITIZE_NUMBER_INT);
    $delete_sql = "DELETE FROM feedback WHERE feedback_id = ?";
    
    if ($stmt = $conn->prepare($delete_sql)) {
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            $success_message = "Feedback ID $delete_id successfully deleted.";
            // Re-direct to the same page/filter to clear POST data and show updated list
            header("location: admin_dashboard.php?program_level=" . urlencode($filter_level));
            exit;
        } else {
            $error_message = "ERROR: Could not delete feedback. " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_message = "ERROR: Could not prepare delete statement. " . $conn->error;
    }
}

// --- 2. BASE SQL QUERY with FILTERING ---
$sql_filter = "";
if ($filter_level !== 'all') {
    $sql_filter = "WHERE p.program_level = ?";
}

$sql = "
    SELECT 
        f.feedback_id, 
        f.student_id_number,
        f.student_email,
        f.is_anonymous,
        f.rating_score, 
        f.feedback_comment, 
        f.submission_date,
		f.admin_response,
        s.subject_name,
        p.program_name,
        p.program_level,
        p.program_code
    FROM 
        feedback f
    INNER JOIN 
        subjects s ON f.subject_id = s.subject_id
    INNER JOIN
        programs p ON s.program_id = p.program_id
    $sql_filter
    ORDER BY 
        f.submission_date DESC
";

// Execute SQL Query
if ($stmt = $conn->prepare($sql)) {
    if ($filter_level !== 'all') {
        $stmt->bind_param("s", $filter_level);
    }
    
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $feedback_data = $result->fetch_all(MYSQLI_ASSOC);
        }
        $result->free();
    } else {
        $error_message = "ERROR: Could not execute query. " . $stmt->error;
    }
    $stmt->close();
} else {
    $error_message = "ERROR: Could not prepare query. " . $conn->error;
}

// --- 3. KPI CALCULATIONS (Separate query/logic for non-filtered data) ---
$total_feedback = 0;
$avg_rating = 0;
$unique_programs = [];

$kpi_sql = "SELECT COUNT(*) as total, AVG(rating_score) as avg_rating FROM feedback";
if ($kpi_result = $conn->query($kpi_sql)) {
    $kpi_row = $kpi_result->fetch_assoc();
    $total_feedback = $kpi_row['total'];
    $avg_rating = round($kpi_row['avg_rating'], 2);
    $kpi_result->free();
}

$program_sql = "SELECT DISTINCT program_level FROM programs ORDER BY program_level";
if ($program_result = $conn->query($program_sql)) {
    while ($row = $program_result->fetch_assoc()) {
        $unique_programs[] = $row['program_level'];
    }
    $program_result->free();
}

$conn->close();

// Helper function for rendering stars
function renderStars($score) {
    $stars = str_repeat('<span class="rating-star">★</span>', $score);
    return $stars . "<br>(" . $score . "/5)";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - UPTM Feedback Portal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="styles.css?v=3">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <style>
        /* ADDED STYLES for KPI Cards and Filter Form */
        .kpi-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .kpi-card {
            background: var(--card-bg);
            padding: 20px;
            border-radius: var(--border-radius);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            border-left: 5px solid var(--primary-color);
        }
        .kpi-card h3 {
            font-size: 1em;
            color: var(--medium-text);
            margin-bottom: 5px;
        }
        .kpi-value {
            font-size: 2.2em;
            font-weight: 700;
            color: var(--dark-text);
        }
        .kpi-value.rating {
            color: var(--success-color);
        }
        
        .filter-group {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px 0;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }
        .filter-group select, .filter-group button {
            padding: 8px 12px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        
        /* Table Action Column */
        .action-column {
            width: 150px;
            text-align: center;
        }
        /* Adjusted to style both button and new link */
        .action-column button, .action-column a {
            padding: 5px 10px;
            margin: 2px;
            font-size: 0.8em;
            cursor: pointer;
            border-radius: 5px; /* Added for consistency */
            display: inline-block; /* Added for link to look like a button */
        }
        .btn-delete {
            background-color: var(--error-color);
            color: white;
            border: none;
        }
        .btn-delete:hover {
            background-color: #c82333;
        }
        /* Changed btn-respond to a link, styles are now inline, but keeping this for future use */
        .btn-respond-link:hover {
             opacity: 0.9;
        }

        /* Responsive Table adjustments for new column */
        @media screen and (max-width: 768px) {
            .feedback-table td[data-label="Actions"] {
                text-align: right;
            }
            .feedback-table td[data-label="Actions"]:before {
                content: "Actions";
            }
        }
        /* Your original specific dashboard styles remain here for table formatting */
        .admin-nav-group {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #ddd;
            margin-bottom: 20px;
        }
        /* ... rest of your original table styles ... */
        .feedback-table { width: 100%; border-collapse: collapse; margin-top: 20px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08); background-color: #fff; }
        .feedback-table th, .feedback-table td { border: 1px solid #f0f0f0; padding: 12px 15px; text-align: left; vertical-align: top; font-size: 0.9em; }
        .feedback-table th { background-color: var(--secondary-color); color: #fff; font-weight: 700; text-transform: uppercase; }
        .feedback-table tr:nth-child(even) { background-color: #f9f9f9; }
        .feedback-table tr:hover { background-color: #f1f1f1; }
        .rating-star { color: gold; font-size: 1.2em; }
        .comment-column { max-width: 300px; overflow: auto; }
        .rating-column { text-align: center; width: 80px; }
        
        /* NEW: Style for Admin Response Column */
        .response-text {
            border-left: 3px solid #16519e; /* Using secondary color for emphasis */
            padding-left: 8px;
            margin-top: 5px;
            white-space: pre-wrap; /* Preserve line breaks from nl2br */
            font-style: italic;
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
    <h2>Welcome, UPTM Administrator!</h2>

    <?php if ($success_message): ?>
        <div class="alert success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    <?php if ($error_message): ?>
        <div class="alert error"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <div class="kpi-cards">
        <div class="kpi-card">
            <h3>Total Feedback Submissions</h3>
            <p class="kpi-value"><?php echo $total_feedback; ?></p>
        </div>
        <div class="kpi-card">
            <h3>Average Rating Score</h3>
            <p class="kpi-value rating"><?php echo $avg_rating ?: 'N/A'; ?> <i class="fas fa-star" style="color: gold;"></i></p>
        </div>
        <div class="kpi-card">
            <h3>Programs Available</h3>
            <p class="kpi-value"><?php echo count($unique_programs); ?></p>
        </div>
    </div>
    
    <div class="filter-group">
        <p style="margin: 0; font-weight: 600;">Filter by Program Level:</p>
        <form action="admin_dashboard.php" method="GET" style="display: flex; gap: 10px;">
            <select name="program_level" id="program_level">
                <option value="all" <?php echo $filter_level == 'all' ? 'selected' : ''; ?>>All Levels (<?php echo $total_feedback; ?>)</option>
                <?php foreach ($unique_programs as $level): ?>
                    <option value="<?php echo htmlspecialchars($level); ?>" <?php echo $filter_level == $level ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($level); ?> 
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-primary">Apply Filter</button>
        </form>
        <?php if ($filter_level !== 'all'): ?>
            <a href="admin_dashboard.php" style="text-decoration: none; color: var(--error-color);">Clear Filter</a>
        <?php endif; ?>
    </div>


    <h3><?php echo $filter_level == 'all' ? 'All Submitted Feedback' : 'Feedback for ' . htmlspecialchars($filter_level); ?> (<?php echo count($feedback_data); ?> entries)</h3>
    

    <?php if (empty($feedback_data)): ?>
        <div class="alert-info">
            <p>No feedback matching the criteria has been submitted yet.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="feedback-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Program Level/Name</th>
                        <th>Subject</th>
                        <th class="rating-column">Rating</th>
                        <th>Comment</th>
                        <th>Admin Response</th> <th>Student Details</th>
                        <th class="action-column">Actions</th> </tr>
                </thead>
                <tbody>
                    <?php foreach ($feedback_data as $feedback): ?>
                        <tr>
                            <td data-label="Date"><?php echo date("Y-m-d H:i", strtotime($feedback['submission_date'])); ?></td>
                            <td data-label="Program"><?php echo htmlspecialchars($feedback['program_level']) . "<br>(" . htmlspecialchars($feedback['program_name']) . ")"; ?></td>
                            <td data-label="Subject"><?php echo htmlspecialchars($feedback['subject_name']); ?></td>
                            <td data-label="Rating" class="rating-column">
                                <?php echo renderStars($feedback['rating_score']); ?>
                            </td>
                            <td data-label="Comment" class="comment-column"><?php echo nl2br(htmlspecialchars($feedback['feedback_comment'] ?: '— No Comment —')); ?></td>
                            
                            <td data-label="Admin Response" class="comment-column"> 
                                <?php if (!empty($feedback['admin_response'])): ?>
                                    <div class="response-text"><?php echo nl2br(htmlspecialchars($feedback['admin_response'])); ?></div>
                                    <p style="font-size: 0.8em; color: gray; margin-top: 5px;">*Responded*</p>
                                <?php else: ?>
                                    — Pending —
                                <?php endif; ?>
                            </td>
                            
                            <td data-label="Student">
                                <?php if ($feedback['is_anonymous']): ?>
                                    Anonymous
                                <?php else: ?>
                                    ID: <?php echo htmlspecialchars($feedback['student_id_number']); ?><br>
                                    Email: <?php echo htmlspecialchars($feedback['student_email']); ?>
                                <?php endif; ?>
                            </td>
                            <td data-label="Actions" class="action-column">
                                <form method="POST" action="admin_dashboard.php?program_level=<?php echo htmlspecialchars($filter_level); ?>" onsubmit="return confirm('Are you sure you want to permanently delete this feedback?');">
                                    <input type="hidden" name="delete_feedback_id" value="<?php echo $feedback['feedback_id']; ?>">
                                    <button type="submit" class="btn-delete" title="Delete Feedback">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                                <?php 
                                    $is_responded = !empty($feedback['admin_response']);
                                    $link_color = $is_responded ? '#007bff' : 'var(--secondary-color)'; 
                                    $link_text = $is_responded ? 'Edit' : 'Respond';
                                ?>
                                <a href="admin_respond.php?id=<?php echo $feedback['feedback_id']; ?>" 
                                   class="btn-respond-link" 
                                   style="text-decoration: none; display: inline-block; padding: 5px 10px; margin: 2px; font-size: 0.8em; border-radius: 5px; color: white; background-color: <?php echo $link_color; ?>;" 
                                   title="<?php echo $is_responded ? 'Edit Admin Response' : 'Respond to Feedback'; ?>">
                                    <i class="fas fa-reply"></i> <?php echo $link_text; ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

<?php $current_year = date("Y"); ?>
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
                <a href="https://www.youtube.com/@uptm_official" target="_blank"><img src="https://upload.wikimedia.org/wikipedia/commons/thumb/0/09/YouTube_full-color_icon_%282017%29.svg/2560px-YouTube_full-color_icon_%282017%29.svg.png" alt="YouTube" class="social-icon"></a>
            </p>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; <?php echo $current_year; ?> UPTM Student Feedback Portal. All rights reserved.</p>
    </div>
</footer>

</body>
</html>
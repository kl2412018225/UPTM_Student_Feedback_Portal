<?php
session_start();

if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: admin_dashboard.php");
    exit;
}

require_once "config.php";

$username = $password = "";
$username_err = $password_err = $login_err = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (empty(trim($_POST["username"]))) {
        $username_err = "Please enter username.";
    } else {
        $username = trim($_POST["username"]);
    }
    
    if (empty(trim($_POST["password"]))) {
        $password_err = "Please enter your password.";
    } else {
        $password = trim($_POST["password"]);
    }

    if (empty($username_err) && empty($password_err)) {
        
        if ($username === ADMIN_USER && $password === ADMIN_PASS) {
            
            $_SESSION["loggedin"] = true;
            $_SESSION["username"] = $username;                   
            
            header("location: admin_dashboard.php");
        } else {
            $login_err = "Invalid username or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login - UPTM Feedback Portal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="styles.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <style>
        .container {
            padding: 40px 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 60vh; 
        }
        
        .login-box {
            max-width: 380px; 
            width: 100%;
            padding: 35px;
            background: #ffffff; 
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1); 
            border: 1px solid #e0e0e0; 
        }
        
        .login-box h2 {
            text-align: center;
            color: #004d99; 
            margin-bottom: 5px;
            font-size: 1.8em;
            font-weight: 600;
        }
        .login-box p {
            text-align: center;
            margin-bottom: 25px;
            color: #6c757d; 
            font-size: 0.95em;
        }
        
        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            color: #343a40;
            font-size: 0.9em;
        }
        .form-control {
            width: 100%;
            padding: 10px 12px;
            margin-bottom: 20px; 
            border: 1px solid #ced4da;
            border-radius: 6px;
            box-sizing: border-box; 
            transition: border-color 0.3s, box-shadow 0.3s;
            font-size: 1em;
        }
        .form-control:focus {
            border-color: #ffc107; 
            box-shadow: 0 0 0 0.2rem rgba(255, 193, 7, 0.25);
            outline: none;
        }
        .form-control.is-invalid {
            border-color: #dc3545; 
        }
        
        .btn-primary {
            width: 100%;
            background-color: #004d99; 
            color: #ffffff;
            padding: 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1.05em;
            font-weight: bold;
            transition: background-color 0.3s, transform 0.1s;
        }
        .btn-primary:hover {
            background-color: #003366;
        }
        .btn-primary:active {
            transform: scale(0.99);
        }

        .alert-error {
            color: #721c24;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            font-size: 0.9em;
            text-align: center;
        }
        .error-message {
            color: #dc3545;
            font-size: 0.85em;
            margin-top: -15px; 
            margin-bottom: 20px;
            display: block;
        }
        
        ::placeholder {
            color: #adb5bd;
            font-style: italic;
        }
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
            <a href="view_response.php">📧 Check Admin Reply</a> <a href="admin_login.php" class="active-nav">🛡️ Admin Login</a>
        </nav>
    </div>
</header>

<main class="container">
    <div class="login-box">
        <h2><i class="fas fa-user-shield"></i> Admin Login</h2>
        <p>Please enter your administrative credentials to access the feedback dashboard.</p>

        <?php 
        if(!empty($login_err)){
            echo '<div class="alert-error" role="alert"><i class="fas fa-exclamation-triangle"></i> ' . $login_err . '</div>';
        }
        ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            
            <label for="username">Username:</label>
            <input type="text" name="username" id="username" 
                   class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" 
                   value="<?php echo htmlspecialchars($username); ?>" 
                   placeholder="e.g., admin_uptm" 
                   required>
            <?php if (!empty($username_err)): ?>
                <div class="error-message"><?php echo $username_err; ?></div>
            <?php endif; ?>

            <label for="password" style="margin-top: 15px;">Password:</label>
            <input type="password" name="password" id="password" 
                   class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" 
                   placeholder="••••••••" 
                   required>
            <?php if (!empty($password_err)): ?>
                <div class="error-message"><?php echo $password_err; ?></div>
            <?php endif; ?>

            <div class="form-actions" style="justify-content: center; margin-top: 30px;">
                <button type="submit" class="btn-primary">Login</button>
            </div>
            
        </form>
    </div>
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
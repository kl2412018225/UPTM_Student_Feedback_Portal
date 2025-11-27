<?php

session_start();

require_once 'config.php';

$message = isset($_SESSION['message']) ? $_SESSION['message'] : '';
$error = isset($_SESSION['error']) ? isset($_SESSION['error']) : '';
unset($_SESSION['message']);
unset($_SESSION['error']);

$all_programs = [];
$levels = [];
$sql_programs = "SELECT program_id, program_level, program_name, program_code FROM programs ORDER BY FIELD(program_level, 'Foundation', 'Diploma', 'Bachelor', 'Master', 'PhD'), program_name ASC";

if ($result = $conn->query($sql_programs)) {
    while ($row = $result->fetch_assoc()) {
        $level = $row['program_level'];
        if (!in_array($level, $levels)) {
            $levels[] = $level;
        }
        
        $display_name = htmlspecialchars($row['program_name']);
        if ($row['program_code']) {
            $display_name .= " (" . htmlspecialchars($row['program_code'] ) . ")";
        }

        $all_programs[$level][] = [
            'id' => $row['program_id'],
            'name' => $display_name
        ];
    }
    $result->free();
} else {
    $error = "Database Error: Could not load programs.";
}
$conn->close();

$programs_json = json_encode($all_programs);

$level_icons = [
    'Foundation' => 'fas fa-graduation-cap',
    'Diploma' => 'fas fa-laptop-code', 
    'Bachelor' => 'fas fa-user-graduate',
    'Master' => 'fas fa-flask', 
    'PhD' => 'fas fa-microscope',
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>UPTM Student Feedback Portal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="styles.css?v=8">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #ED1C24;
            --secondary-color: #004085;
            --success-color: #4CAF50;
            --dark-text: #333;
            --light-text: #666;
            --border-color: #ddd;
            --focus-glow: rgba(237, 28, 36, 0.3);
        }

        .container {
            max-width: 850px; 
            margin: 40px auto;
            padding: 20px;
        }

        h2 {
            text-align: center;
            color: var(--secondary-color);
            margin-bottom: 30px; 
            font-size: 2.5rem; 
            font-weight: 700; 
            letter-spacing: 0.5px; 
            font-family: Arial, Helvetica, sans-serif; 
            text-transform: uppercase;
            line-height: 1.0;
            border-bottom: 1px solid #f0f0f0; 
            padding-bottom: 20px;
        }
        
        .subtitle-text {
            display: block; 
            color: var(--dark-text); 
            font-size: 0.4em; 
            font-weight: 500; 
            margin-top: 10px;
            text-transform: none; 
        }

        .feedback-form-card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1); 
            padding: 40px;
            margin-top: 20px;
            transition: box-shadow 0.3s ease;
        }
        
        .form-step h3 {
            font-size: 1.6rem;
            color: var(--dark-text);
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
            margin-top: 0;
            margin-bottom: 25px;
            font-weight: 700;
        }

        .form-step p {
            color: var(--light-text);
            font-size: 1em;
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-text);
            font-size: 0.95em;
            margin-top: 15px;
        }

        input[type="text"],
        input[type="email"],
        select,
        textarea {
            width: 100%;
            padding: 12px 15px;
            margin-bottom: 20px;
            border: 1px solid #ccc; 
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 1em;
            color: var(--dark-text);
            transition: all 0.3s ease;
            background-color: #fcfcfc;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px var(--focus-glow); 
            outline: none;
            background-color: #fff;
        }

        .info-display {
            background-color: #f7f7f7;
            padding: 15px;
            border-left: 4px solid var(--primary-color);
            margin-bottom: 30px;
            border-radius: 4px;
        }
        
        .info-display p {
            margin: 0;
            font-size: 0.95em;
            color: var(--dark-text);
        }
        
        #student_details_fieldset {
            border: 1px solid #ccc; 
            padding: 20px;
            border-radius: 8px;
            margin-top: 25px;
            transition: opacity 0.3s ease;
            background-color: #fcfcfc; 
        }

        #student_details_fieldset legend {
            font-size: 1.1em;
            font-weight: 700;
            color: var(--primary-color); 
            padding: 0 10px;
            margin-left: 10px;
            background-color: #fcfcfc;
        }

        .input-group {
            display: flex;
            gap: 20px;
            margin-bottom: -15px; 
        }
        
        .input-group > div {
            flex: 1;
        }
        
        .step-indicator {
            display: flex; 
            justify-content: space-around;
            margin-bottom: 40px;
            padding: 0;
        }

        .step-indicator > div {
            flex: 1; 
            text-align: center;
            padding: 10px 5px;
            color: #999;
            border-bottom: 3px solid #eee;
            font-size: 0.9em;
            font-weight: 600;
            cursor: pointer;
            transition: color 0.3s, border-bottom-color 0.3s;
        }
        
        .step-indicator > div.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }
        
        .step-indicator > div.completed {
            color: var(--success-color);
            border-bottom-color: var(--success-color);
        }
        
        .program-level-grid {
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
            text-align: center; 
        }

        .program-level-card {
            border: 1px solid var(--border-color);
            padding: 20px 10px;
            border-radius: 8px;
            background-color: #fdfdfd;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            cursor: pointer; 
            text-align: center;
            transition: all 0.2s ease;
        }

        .program-level-card i {
            font-size: 2.2rem;
            color: var(--light-text); 
            margin-bottom: 8px;
        }
        
        .program-level-card h4 {
            font-weight: 700;
            font-size: 0.95em;
            color: var(--dark-text);
            margin: 0;
        }

        .program-level-card:hover {
            border-color: #aaa;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.08);
            transform: translateY(-2px);
        }

        .program-level-card.selected {
            border: 2px solid var(--primary-color); 
            background-color: #fff5f5; 
            box-shadow: 0 0 10px rgba(237, 28, 36, 0.2);
        }
        
        .program-level-card.selected i {
            color: var(--primary-color);
        }


        .form-actions {
            display: flex;
            justify-content: space-between; 
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #f0f0f0;
        }

        .btn-primary, .btn-secondary {
            padding: 12px 25px;
            border-radius: 6px;
            font-size: 1em;
            cursor: pointer;
            transition: background-color 0.3s, opacity 0.3s, transform 0.1s;
            font-weight: 700;
            border: 1px solid transparent;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: #fff;
        }

        .btn-primary:hover:not(:disabled) {
            background-color: #d8181e;
        }

        .btn-secondary {
            background-color: #fff;
            color: var(--dark-text);
            border-color: #ccc;
        }

        .btn-secondary:hover {
            background-color: #f0f0f0;
        }

        .btn-primary:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .rating-area {
            flex-direction: column;
            align-items: center; 
            margin-bottom: 25px;
            padding: 15px;
            border: 1px solid #f0f0f0;
            border-radius: 6px;
            background-color: #fff;
        }
        
        .rating-area > label {
            margin-bottom: 10px;
            font-size: 1.1em;
            color: var(--dark-text);
            align-self: flex-start; 
        }
        
        .rating-group {
            display: flex; 
            flex-direction: row-reverse; 
            justify-content: center;
            width: 100%;
        }
        
        .rating-group > label {
            font-size: 2.5rem;
            color: #ddd;
            padding: 0 5px; 
            line-height: 1;
            margin: 0;
            cursor: pointer;
            transition: color 0.2s ease;
        }

        .rating-group > input {
            display: none; 
        }
        
        .rating-group > input:checked ~ label,
        .rating-group > label:hover,
        .rating-group > label:hover ~ label {
            color: gold;
        }
        
        .rating-group > label.fas {
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
        }

        #rating-message {
            font-size: 0.9em;
            font-weight: 500;
            min-height: 20px;
            margin-top: 10px;
            color: var(--light-text);
            text-align: center;
        }
        
        .checkbox-container {
            display: flex;
            align-items: center;
            margin-top: 30px;
            margin-bottom: 15px;
            padding: 5px;
            cursor: pointer;
        }
        .checkbox-container input[type="checkbox"] {
            margin-right: 12px;
            margin-bottom: 0;
            height: 20px;
            width: 20px;
            min-width: 20px;
        }
        
        .checkbox-container label {
            margin: 0;
            font-weight: 600;
            color: var(--dark-text);
            user-select: none;
        }

        @media (max-width: 860px) {
            .container {
                max-width: 95%;
            }
        }
        @media (max-width: 600px) {
            .feedback-form-card {
                padding: 20px 15px;
            }
            h2 {
                font-size: 1.8rem;
            }
            .step-indicator > div {
                font-size: 0.75em;
            }
            .program-level-card {
                padding: 15px 5px;
            }
            .input-group {
                flex-direction: column;
            }
            .rating-group > label {
                font-size: 2rem;
            }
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
            <a href="index.php" class="active-nav">👤 Student Form</a>
            <a href="about.htm">ⓘ About Us</a>
            <a href="contact.htm">☏ Contact Us</a>
            <a href="view_response.php">📧 Check Admin Reply</a> <a href="admin_login.php">🛡️ Admin Login</a>
        </nav>
    </div>
</header>

<main class="container">
    <h2>
        Student Feedback Submission
        <small class="subtitle-text">Welcome! Your valuable input helps us improve academic quality and services across UPTM.</small>
    </h2>
    
    <?php if ($message): ?>
        <div class="alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <div class="feedback-form-card">
        <div class="step-indicator">
            <div data-step="1" class="active">1. Program Level</div>
            <div data-step="2">2. Specific Program</div>
            <div data-step="3">3. Subject</div>
            <div data-step="4">4. Details & Submit</div>
        </div>

        <form action="feedback_form.php" method="POST" class="feedback-form">
            <input type="hidden" name="selected_subject_id" id="selected_subject_id" required>
            <input type="hidden" name="program_level_select" id="program_level_select" required>
            <input type="hidden" name="program_select" id="program_select" required>

            <div id="step1" class="form-step">
                <h3>Step 1: Select Your Program Level</h3>
                <p>Please choose the level of study for the subject you wish to give feedback on.</p>
                
                <div class="program-level-grid">
                    <?php foreach ($levels as $level): ?>
                        <div class="program-level-card" data-level="<?php echo htmlspecialchars($level); ?>">
                            <i class="<?php echo $level_icons[$level] ?? 'fas fa-book'; ?>"></i>
                            <h4><?php echo htmlspecialchars($level); ?></h4>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="form-actions" style="justify-content: flex-end;">
                    <button type="button" id="nextButtonStep1" class="btn-primary" disabled>Next</button>
                </div>
            </div>

            <div id="step2" class="form-step" style="display: none;">
                <h3>Step 2: Select Your Specific Program</h3>
                
                <div class="info-display">
                    <p><strong>Level Selected:</strong> <span id="selected_level_display"></span></p>
                </div>
                
                <label for="program_select_dropdown">Specific Program Name:</label>
                <select id="program_select_dropdown" required disabled>
                    <option value="">-- Select Specific Program (Will load automatically) --</option>
                </select>
                
                <div class="form-actions">
                    <button type="button" class="back-button btn-secondary" data-target-step="1">Back</button>
                    <button type="button" id="nextButtonStep2" class="btn-primary" disabled>Next</button>
                </div>
            </div>

            <div id="step3" class="form-step" style="display: none;">
                <h3>Step 3: Select the Subject</h3>
                
                <div class="info-display">
                    <p><strong>Program Selected:</strong> <span id="selected_program_display"></span></p>
                </div>

                <label for="subject_select">Subject Name:</label>
                <select name="subject_select" id="subject_select" required disabled>
                    <option value="">-- Select Subject (Will load automatically) --</option>
                </select>
                
                <div class="form-actions">
                    <button type="button" class="back-button btn-secondary" data-target-step="2">Back</button>
                    <button type="button" id="nextButtonStep3" class="btn-primary" disabled>Next</button>
                </div>
            </div>

            <div id="step4" class="form-step" style="display: none;">
                <h3>Step 4: Submit Your Feedback</h3>
                <div class="info-display">
                    <p><strong>Giving feedback for:</strong> <span id="selected_subject_display"></span></p>
                </div>

                <div class="rating-area">
                    <label>Overall Subject Rating:</label>
                    <div class="rating-group">
                        <input type="radio" id="star5" name="overall_rating" value="5" required />
                        <label for="star5" title="Excellent" class="fas fa-star"></label>
                        <input type="radio" id="star4" name="overall_rating" value="4" />
                        <label for="star4" title="Good" class="fas fa-star"></label>
                        <input type="radio" id="star3" name="overall_rating" value="3" />
                        <label for="star3" title="Average" class="fas fa-star"></label>
                        <input type="radio" id="star2" name="overall_rating" value="2" />
                        <label for="star2" title="Poor" class="fas fa-star"></label>
                        <input type="radio" id="star1" name="overall_rating" value="1" />
                        <label for="star1" title="Very Poor" class="fas fa-star"></label>
                    </div>
                    <div id="rating-message">Click a star to rate.</div>
                </div>

                <label for="feedback_comment">Detailed Comments (Optional):</label>
                <textarea name="feedback_comment" id="feedback_comment" rows="6" maxlength="500" placeholder="Provide constructive comments on the teaching quality, course material, or environment (Max 500 characters)."></textarea>
                
                <div class="checkbox-container">
                    <input type="checkbox" id="is_anonymous" name="is_anonymous" value="1" checked>
                    <label for="is_anonymous">Submit Anonymously</label>
                </div>

                <fieldset id="student_details_fieldset" disabled>
                    <legend>Your Details (Required for non-anonymous submission)</legend>
                    
                    <div class="input-group">
                        <div>
                            <label for="student_id">Student ID Number:</label>
                            <input type="text" name="student_id" id="student_id" placeholder="e.g., 0123456789">
                        </div>
                        <div>
                            <label for="student_email">Student Email:</label>
                            <input type="email" name="student_email" id="student_email" placeholder="e.g., student@uptm.edu.my">
                        </div>
                    </div>
                </fieldset>

                <div class="form-actions">
                    <button type="button" class="back-button btn-secondary" data-target-step="3">Back</button>
                    <button type="submit" id="submitButton" class="btn-primary" disabled>Submit Feedback</button>
                </div>
            </div>
        </form>
    </div>
</main>

<script>
    const allPrograms = <?php echo $programs_json; ?>;
    let currentStep = 1;
    
    const anonymousCheckbox = document.getElementById('is_anonymous');
    const studentDetailsFieldset = document.getElementById('student_details_fieldset');
    const studentIdInput = document.getElementById('student_id');
    const studentEmailInput = document.getElementById('student_email');
    const submitButton = document.getElementById('submitButton');
    const ratingMessage = document.getElementById('rating-message');

    const ratingTextMap = {
        '1': '★ Very Poor: Major dissatisfaction.',
        '2': '★★ Poor: Significant problems encountered.',
        '3': '★★★ Average: Satisfactory, but improvement needed.',
        '4': '★★★★ Good: Positive experience overall.',
        '5': '★★★★★ Excellent: Highly satisfied.'
    };
    
    function showStep(stepNum) {
        currentStep = stepNum;

        for (let i = 1; i <= 4; i++) {
            const stepElement = document.getElementById(`step${i}`);
            if (stepElement) {
                stepElement.style.display = (i === stepNum) ? 'block' : 'none';
            }
        }

        document.querySelectorAll('.step-indicator > div').forEach(nav => {
            const step = parseInt(nav.getAttribute('data-step'));
            nav.classList.remove('active', 'completed');
            if (step === stepNum) {
                nav.classList.add('active');
            } else if (step < stepNum) {
                nav.classList.add('completed');
            }
        });

        const cardElement = document.querySelector('.feedback-form-card');
        if (cardElement) {
             cardElement.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else {
             document.querySelector('.container').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function loadSpecificPrograms(selectedLevel) {
        const programsForLevel = allPrograms[selectedLevel] || [];
        const programSelectDropdown = document.getElementById('program_select_dropdown');
        const nextButtonStep2 = document.getElementById('nextButtonStep2');

        programSelectDropdown.innerHTML = '<option value="">-- Select Specific Program --</option>';
        document.getElementById('program_select').value = '';

        if (programsForLevel.length > 0) {
            programsForLevel.forEach(program => {
                const option = document.createElement('option');
                option.value = program.id;
                option.textContent = program.name;
                programSelectDropdown.appendChild(option);
            });
            programSelectDropdown.disabled = false;
        } else {
            const option = document.createElement('option');
            option.value = '';
            option.textContent = '-- No programs found for this level --';
            programSelectDropdown.appendChild(option);
            programSelectDropdown.disabled = true;
        }

        document.getElementById('selected_level_display').textContent = selectedLevel;
        document.getElementById('selected_program_display').textContent = 'N/A';
        document.getElementById('selected_subject_display').textContent = 'N/A';
        nextButtonStep2.disabled = true;
        
        document.getElementById('subject_select').innerHTML = '<option value="">-- Select Subject --</option>';
        document.getElementById('subject_select').disabled = true;
        document.getElementById('nextButtonStep3').disabled = true;

    }

    function loadSubjects(programId, programName) {
        const subjectSelect = document.getElementById('subject_select');
        const nextButtonStep3 = document.getElementById('nextButtonStep3');

        subjectSelect.innerHTML = '<option value="">-- Loading Subjects... --</option>';
        subjectSelect.disabled = true;
        nextButtonStep3.disabled = true;
        document.getElementById('selected_subject_id').value = '';
        document.getElementById('selected_subject_display').textContent = 'N/A';
        
        document.getElementById('selected_program_display').textContent = programName;

        fetch(`ajax.php?program_id=${programId}`)
            .then(response => response.json())
            .then(data => {
                subjectSelect.innerHTML = '<option value="">-- Select Subject --</option>';
                if (data.success && data.subjects.length > 0) {
                    data.subjects.forEach(subject => {
                        const option = document.createElement('option');
                        option.value = subject.id;
                        option.textContent = subject.name;
                        subjectSelect.appendChild(option);
                    });
                    subjectSelect.disabled = false;
                } else {
                    const option = document.createElement('option');
                    option.value = '';
                    option.textContent = '-- No subjects available for this program --';
                    subjectSelect.appendChild(option);
                }
            })
            .catch(error => {
                console.error('Error fetching subjects:', error);
                subjectSelect.innerHTML = '<option value="">-- Error loading subjects --</option>';
            });
    }

    function handleAnonymousToggle() {
        const isAnonymous = anonymousCheckbox.checked;
        studentDetailsFieldset.disabled = isAnonymous;
        
        studentDetailsFieldset.style.opacity = isAnonymous ? '0.5' : '1';
        
        if (isAnonymous) {
            studentIdInput.removeAttribute('required');
            studentEmailInput.removeAttribute('required');
        } else {
            studentIdInput.setAttribute('required', 'required');
            studentEmailInput.setAttribute('required', 'required');
        }
        checkSubmitButtonEligibility();
    }

    function updateRatingDisplay(e) {
        if (e.target.tagName === 'LABEL' && e.target.htmlFor.startsWith('star')) {
            const ratingInput = document.getElementById(e.target.htmlFor);
            if (ratingInput) {
                ratingMessage.textContent = ratingTextMap[ratingInput.value];
            }
        }
    }

    function resetRatingDisplay() {
        const checked = document.querySelector('input[name="overall_rating"]:checked');
        if (checked) {
            ratingMessage.textContent = ratingTextMap[checked.value];
        } else {
            ratingMessage.textContent = 'Click a star to rate.';
        }
    }

    function updateRating() {
        resetRatingDisplay();
        checkSubmitButtonEligibility();
    }

    function checkSubmitButtonEligibility() {
        const ratingChecked = document.querySelector('input[name="overall_rating"]:checked');
        let detailsValid = true;

        if (!anonymousCheckbox.checked) {
            detailsValid = studentIdInput.value.trim() !== '' && studentEmailInput.value.trim() !== '';
        }

        submitButton.disabled = !(ratingChecked && detailsValid);
    }

    const programLevelCards = document.querySelectorAll('.program-level-card');
    const levelSelectInput = document.getElementById('program_level_select');
    const nextButtonStep1 = document.getElementById('nextButtonStep1');

    programLevelCards.forEach(card => {
        card.addEventListener('click', () => {
            programLevelCards.forEach(c => c.classList.remove('selected'));
            card.classList.add('selected');
            
            const selectedLevel = card.getAttribute('data-level');
            levelSelectInput.value = selectedLevel;
            
            loadSpecificPrograms(selectedLevel); 
            nextButtonStep1.disabled = false;
        });
    });

    nextButtonStep1.addEventListener('click', () => showStep(2));

    const programSelectDropdown = document.getElementById('program_select_dropdown');
    const programSelectInput = document.getElementById('program_select');
    const nextButtonStep2 = document.getElementById('nextButtonStep2');

    programSelectDropdown.addEventListener('change', (e) => {
        const selectedId = e.target.value;
        const selectedName = e.target.options[e.target.selectedIndex].text;
        
        programSelectInput.value = selectedId;
        
        if (selectedId) {
            loadSubjects(selectedId, selectedName); 
            nextButtonStep2.disabled = false;
        } else {
            nextButtonStep2.disabled = true;
            document.getElementById('subject_select').innerHTML = '<option value="">-- Select Subject --</option>';
            document.getElementById('subject_select').disabled = true;
            document.getElementById('selected_program_display').textContent = 'N/A';
            document.getElementById('selected_subject_display').textContent = 'N/A';
            document.getElementById('nextButtonStep3').disabled = true;
        }
    });

    nextButtonStep2.addEventListener('click', () => showStep(3));

    const subjectSelect = document.getElementById('subject_select');
    const selectedSubjectIdInput = document.getElementById('selected_subject_id');
    const nextButtonStep3 = document.getElementById('nextButtonStep3');

    subjectSelect.addEventListener('change', (e) => {
        const selectedId = e.target.value;
        const selectedName = e.target.options[e.target.selectedIndex].text;
        
        selectedSubjectIdInput.value = selectedId;

        if (selectedId) {
            document.getElementById('selected_subject_display').textContent = selectedName;
            nextButtonStep3.disabled = false;
        } else {
            document.getElementById('selected_subject_display').textContent = 'N/A';
            nextButtonStep3.disabled = true;
        }
    });

    nextButtonStep3.addEventListener('click', () => showStep(4));
    
    document.querySelectorAll('.back-button').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetStep = parseInt(btn.getAttribute('data-target-step'));
            showStep(targetStep);
        });
    });

    document.querySelectorAll('.step-indicator > div').forEach(nav => {
        nav.addEventListener('click', () => {
            const targetStep = parseInt(nav.getAttribute('data-step'));
            if (targetStep <= currentStep) {
                showStep(targetStep);
            }
        });
    });


    anonymousCheckbox.addEventListener('change', handleAnonymousToggle);
    studentIdInput.addEventListener('input', checkSubmitButtonEligibility);
    studentEmailInput.addEventListener('input', checkSubmitButtonEligibility);
    document.querySelector('.rating-group').addEventListener('change', updateRating);
    document.querySelector('.rating-group').addEventListener('mouseover', updateRatingDisplay);
    document.querySelector('.rating-group').addEventListener('mouseout', resetRatingDisplay);
    
    showStep(1);
    handleAnonymousToggle(); 
    resetRatingDisplay();
</script>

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
                <a href="https://www.youtube.com/@UPTMOfficial" target="_blank"><img src="https://upload.wikimedia.org/wikipedia/commons/thumb/0/09/YouTube_full-color_icon_%282017%29.svg/2560px-YouTube_full-color_icon_%282017%29.svg.png" alt="YouTube" class="social-icon"></a>
            </p>
        </div>
    </div>
  <div class="footer-bottom">
        <p>&copy; <?php echo $current_year; ?> UPTM Student Feedback Portal. All rights reserved.</p>
    </div>
</footer>

</body>
</html>
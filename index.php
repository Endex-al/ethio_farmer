<?php
// 1. ሴሽኑን አስጀምር
session_start();

// 2. ተጠቃሚው ቀድሞውኑ ገብቶ ከሆነ ወደ ዳሽቦርዱ ላከው (በስህተት ሎጊን ገጽ እንዳይቀመጥ)
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'farmer') {
        header("Location: farmer/dashboard.php");
    } elseif ($_SESSION['role'] === 'trader') {
        header("Location: trader/dashboard.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ግባ - Ethio-Farmer System</title>
    <link rel="stylesheet" href="css/login_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* ለስህተት መልዕክት ማሳያ */
        .error-banner {
            background-color: #ffebee;
            color: #c62828;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 13px;
            display: none; /* መጀመሪያ አይታይም */
            border: 1px solid #ef9a9a;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="lang-switcher">
            <span id="lang-am" class="active" onclick="switchLang('am')">አማ</span> | 
            <span id="lang-en" onclick="switchLang('en')">EN</span>
        </div>

        <div class="header-section">
            <img src="https://img.icons8.com/color/96/000000/wheat.png" alt="Logo">
            <h2 id="title">የግብርና ገበያ መድረክ</h2>
            <p class="sub-text" id="subtitle">ወደ መለያዎ ይግቡ</p>
        </div>

        <div id="login-error" class="error-banner"></div>

        <form id="loginForm" action="login_handler.php" method="POST">
            <div class="input-group">
                <label id="phone_label" class="outside-label">ስልክ ቁጥር</label>
                <input type="tel" name="phone" id="phone_input" placeholder="09..." required maxlength="10">
            </div>

            <div class="input-group">
                <label id="pass_label" class="outside-label">የይለፍ ቃል</label>
                <input type="password" name="password" id="pass_input" placeholder="......" required>
            </div>

            <button type="submit" name="login_btn" class="login-btn" id="login_btn_text">ግባ</button>
        </form>

        <p style="text-align: center; margin-top: 15px;">
            <a href="forgot_password.php" style="color: #10b981; text-decoration: none; font-weight: 600; font-size: 0.9rem;" id="forgot_link">ይለፍ ቃል ረስተዋል?</a>
        </p>

        <p class="divider-text" id="or_text">ወይም</p>

        <div class="social-login">
            <button type="button" class="social-btn" onclick="googleAuth()">
                <img src="https://img.icons8.com/color/16/000000/google-logo.png" alt="Google">
                <span id="google_text">በGoogle ግባ</span>
            </button>
        </div>

        <p class="footer-text" id="no_account">
            መለያ የለህም? <a href="role_selection.php">ተመዝገብ</a>
        </p>
    </div>

    

    <script>
        const contents = {
            'en': {
                'title': 'Ethio-Farmer Market',
                'subtitle': 'Login to your account',
                'phone_label': 'Phone Number',
                'pass_label': 'Password',
                'login_btn_text': 'Login',
                'or_text': 'OR',
                'google_text': 'Sign in with Google',
                'no_account': 'Don\'t have an account? <a href="role_selection.php">Register</a>',
                'err_pending': 'Your account is pending admin approval. Please wait.',
                'err_invalid': 'Invalid phone number or password.',
                'err_blocked': 'Your account has been blocked. Please contact support.',
                'err_maintenance': 'System is under maintenance. Please try again later.',
                'phone_ph': '09...',
                'pass_ph': '......',
                'forgot_link': 'Forgot Password?'
            },
            'am': {
                'title': 'የግብርና ገበያ መድረክ',
                'subtitle': 'ወደ መለያዎ ይግቡ',
                'phone_label': 'ስልክ ቁጥር',
                'pass_label': 'የይለፍ ቃል',
                'login_btn_text': 'ግባ',
                'or_text': 'ወይም',
                'google_text': 'በGoogle ግባ',
                'no_account': 'መለያ የለህም? <a href="role_selection.php">ተመዝገብ</a>',
                'err_pending': 'መለያዎ ገና በአድሚን አልጸደቀም። እባክዎ በትዕግስት ይጠብቁ!',
                'err_invalid': 'የስልክ ቁጥር ወይም የይለፍ ቃል ስህተት!',
                'err_blocked': 'መለያዎ ታግዷል። እባክዎ ድጋፍ ያነጋግሩ።',
                'err_maintenance': 'ስርዓቱ ጥገና ላይ ነው። እባክዎ ቆይተው ዳግም ሞክሩ።',
                'phone_ph': '09...',
                'pass_ph': '......',
                'forgot_link': 'ይለፍ ቃል ረስተዋል?'
            }
        };

        // 1. የቋንቋ ምርጫን ማመሳሰል
        document.addEventListener('DOMContentLoaded', () => {
            const savedLang = localStorage.getItem('selectedLang') || 'am';
            switchLang(savedLang);
            checkErrors();
        });

        function switchLang(lang) {
            localStorage.setItem('selectedLang', lang);
            document.getElementById('lang-am').classList.toggle('active', lang === 'am');
            document.getElementById('lang-en').classList.toggle('active', lang === 'en');

            const t = contents[lang];
            document.getElementById('title').innerText = t.title;
            document.getElementById('subtitle').innerText = t.subtitle;
            document.getElementById('phone_label').innerText = t.phone_label;
            document.getElementById('pass_label').innerText = t.pass_label;
            document.getElementById('login_btn_text').innerText = t.login_btn_text;
            document.getElementById('or_text').innerText = t.or_text;
            document.getElementById('google_text').innerText = t.google_text;
            document.getElementById('no_account').innerHTML = t.no_account;
            document.getElementById('forgot_link').innerText = t.forgot_link;
            document.getElementById('phone_input').placeholder = t.phone_ph;
            document.getElementById('pass_input').placeholder = t.pass_ph;
        }

        // 2. ከባክኤንድ የሚመጡ ስህተቶችን ማሳያ
        function checkErrors() {
            const urlParams = new URLSearchParams(window.location.search);
            const errorBox = document.getElementById('login-error');
            const lang = localStorage.getItem('selectedLang') || 'am';

            if (urlParams.has('error')) {
                errorBox.style.display = 'block';
                const errorType = urlParams.get('error');
                
                if (errorType === 'pending') {
                    errorBox.innerText = contents[lang].err_pending;
                } else if (errorType === 'blocked') {
                    errorBox.innerText = contents[lang].err_blocked;
                } else if (errorType === 'maintenance') {
                    errorBox.innerText = contents[lang].err_maintenance;
                } else {
                    errorBox.innerText = contents[lang].err_invalid;
                }
            }
        }

        // 3. Google Login Simulation
        function googleAuth() {
            // ይህ ተጠቃሚው የጉግል አካውንቱን እንዲመርጥ ወደ ጉግል ሰርቨር ይወስደዋል
            window.location.href = "https://accounts.google.com/o/oauth2/auth?client_id=YOUR_ID&response_type=code&scope=email%20profile";
        }
    </script>
</body>
</html>
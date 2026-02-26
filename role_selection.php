<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ethio-Farmer - የስራ ዘርፍ ይምረጡ</title>
    <link rel="stylesheet" href="css/role_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

    <div class="main-wrapper">
        <div class="role-container">
            <div class="lang-row">
                <button id="lang-am" class="lang-btn active" onclick="changeLang('am')">አማ</button>
                <button id="lang-en" class="lang-btn" onclick="changeLang('en')">EN</button>
            </div>

            <h1 class="main-title">Ethio-Farmer Linkage</h1>
            <h2 id="welcome_text" class="welcome-msg">እንኳን ደህና መጡ!</h2>
            <p id="instruction_text" class="sub-msg">ለመቀጠል እባክዎ የስራ ዘርፍዎን ይምረጡ</p>

            <div class="role-grid">
                <div class="role-card" onclick="location.href='register.php?role=farmer'">
                    <i class="fas fa-seedling am-role"></i>
                    <h3 id="role_farmer" class="role-header">አምራች</h3>
                    <p class="role-sub">Farmer</p>
                </div>

                <div class="role-card" onclick="location.href='register.php?role=consumer'">
                    <i class="fas fa-shopping-basket am-role"></i>
                    <h3 id="role_consumer" class="role-header">ሸማች</h3>
                    <p class="role-sub">Consumer</p>
                </div>

                <div class="role-card" onclick="location.href='register.php?role=trader'">
                    <i class="fas fa-store am-role"></i>
                    <h3 id="role_trader" class="role-header">ነጋዴ</h3>
                    <p class="role-sub">Trader</p>
                </div>

                <div class="role-card" onclick="location.href='register.php?role=transporter'">
                    <i class="fas fa-truck am-role"></i>
                    <h3 id="role_transporter" class="role-header">አጓጓዥ</h3>
                    <p class="role-sub">Transporter</p>
                </div>
            </div>

            <button class="expert-btn" id="expert_btn" onclick="location.href='register.php?role=expert'">
                የግብርና ባለሙያ (Agricultural Expert)
            </button>

            <p class="login-redirect" id="already_have">
                መለያ አለዎት? <a href="index.php">ይግቡ</a>
            </p>
        </div>
    </div>

    <script>
        /**
         * Global Language Sync for Role Selection Page
         */
        const translations = {
            'am': {
                'welcome_text': 'እንኳን ደህና መጡ!',
                'instruction_text': 'ለመቀጠል እባክዎ የስራ ዘርፍዎን ይምረጡ',
                'role_farmer': 'አምራች',
                'role_consumer': 'ሸማች',
                'role_trader': 'ነጋዴ',
                'role_transporter': 'አጓጓዥ',
                'expert_btn': 'የግብርና ባለሙያ (Agricultural Expert)',
                'already_have': 'መለያ አለዎት? <a href="index.php">ይግቡ</a>'
            },
            'en': {
                'welcome_text': 'Welcome!',
                'instruction_text': 'Please select your sector to continue',
                'role_farmer': 'Producer/Farmer',
                'role_consumer': 'Consumer',
                'role_trader': 'Trader',
                'role_transporter': 'Transporter',
                'expert_btn': 'Agricultural Expert',
                'already_have': 'Already have an account? <a href="index.php">Login</a>'
            }
        };

        // 1. ገጹ ሲከፈት በፊት የተቀመጠ ቋንቋ ካለ ቼክ ያደርጋል
        document.addEventListener('DOMContentLoaded', () => {
            const savedLang = localStorage.getItem('selectedLang') || 'am';
            changeLang(savedLang);
        });

        // 2. ቋንቋ ሲቀየር የሚሰራ ፈንክሽን
        function changeLang(lang) {
            // ምርጫውን በብሮውዘሩ ሚሞሪ (localStorage) ውስጥ ማስቀመጥ
            localStorage.setItem('selectedLang', lang);

            // Button Highlight ማስተካከል
            document.getElementById('lang-am').classList.toggle('active', lang === 'am');
            document.getElementById('lang-en').classList.toggle('active', lang === 'en');

            const dict = translations[lang];
            
            // ጽሁፎችን መቀየር
            document.getElementById('welcome_text').innerText = dict.welcome_text;
            document.getElementById('instruction_text').innerText = dict.instruction_text;
            document.getElementById('role_farmer').innerText = dict.role_farmer;
            document.getElementById('role_consumer').innerText = dict.role_consumer;
            document.getElementById('role_trader').innerText = dict.role_trader;
            document.getElementById('role_transporter').innerText = dict.role_transporter;
            document.getElementById('expert_btn').innerText = dict.expert_btn;
            document.getElementById('already_have').innerHTML = dict.already_have;

            // የእንግሊዘኛ ንዑስ ጽሁፎችን (farmer, trader...) ማሳየት ወይም መደበቅ
            const subLabels = document.querySelectorAll('.role-sub');
            subLabels.forEach(el => {
                el.style.display = (lang === 'en') ? 'none' : 'block';
            });
        }
    </script>

</body>
</html>
/**
 * login_script.js
 * Handles translations for the Login page only.
 */
function switchLang(lang) {
    const amSpan = document.getElementById('lang-am');
    const enSpan = document.getElementById('lang-en');

    const contents = {
        'en': {
            'title': 'Ethio-Farmer Market',
            'subtitle': 'Login',
            'phone_label': 'Phone Number',
            'pass_label': 'Password',
            'login_btn_text': 'Login',
            'or_text': 'OR',
            'google_text': 'Login with Google',
            'fb_text': 'Login with Facebook',
            'no_account': 'Don\'t have an account? <a href="register.php">Register</a>'
        },
        'am': {
            'title': 'የግብርና ገበያ መድረክ',
            'subtitle': 'ግባ',
            'phone_label': 'ስልክ ቁጥር',
            'pass_label': 'የይለፍ ቃል',
            'login_btn_text': 'ግባ',
            'or_text': 'ወይም',
            'google_text': 'በGoogle ግባ',
            'fb_text': 'በFacebook ግባ',
            'no_account': 'መለያ የለህም? <a href="register.php">ተመዝገብ</a>'
        }
    };

    const placeholders = {
        'en': {
            'phone_input': 'Phone Number',
            'pass_input': 'Password'
        },
        'am': {
            'phone_input': 'ስልክ ቁጥር',
            'pass_input': 'የይለፍ ቃል'
        }
    };

    // Update Text Content
    for (let id in contents[lang]) {
        let el = document.getElementById(id);
        if (el) el.innerHTML = contents[lang][id];
    }

    // Update Placeholders
    for (let id in placeholders[lang]) {
        let el = document.getElementById(id);
        if (el) el.placeholder = placeholders[lang][id];
    }

    // Toggle Active State
    if (lang === 'en') {
        enSpan.classList.add('active');
        amSpan.classList.remove('active');
    } else {
        amSpan.classList.add('active');
        enSpan.classList.remove('active');
    }
}
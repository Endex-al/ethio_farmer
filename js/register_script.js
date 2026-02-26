/**
 * Registration Page Script - Final Year Project
 * Features: Global Language Sync, Role-based Validation, Strong Password, and Image Previews.
 */

const translations = {
    am: {
        back: "ተመለስ", login: "ገባ", title: "የአባልነት ምዝገባ", subtitle: "ሁሉንም መረጃዎች በትክክል ይሙሉ",
        name_lbl: "ሙሉ ስም", name_ph: "ሙሉ ስምዎን ያስገቡ",
        email_lbl: "ኢሜይል", phone_lbl: "ስልክ ቁጥር",
        pass_lbl: "የይለፍ ቃል", cpass_lbl: "የይለፍ ቃል ያረጋግጡ",
        reg_lbl: "ክልል", reg_def: "ክልል ይምረጡ",
        loc_lbl: "ልዩ ቦታ", loc_ph: "ከተማ/ወረዳ (ግዴታ ነው)",
        plate_lbl: "የመኪና ታርጋ", land_txt: "የመሬት ፈቃድ (አማራጭ)", 
        biz_txt: "የንግድ ፈቃድ", id_txt: "ዲጂታል መታወቂያ",
        reg_btn: "ተመዝገብ", terms: "በመመዝገብ በድረ ገፃችን የአጠቃቀም ደንቦች ተስማምተዋል።",
        // Validation Messages
        err_name: "እባክዎ ትክክለኛ ስም ያስገቡ (ፊደላት ብቻ)",
        err_email: "ትክክለኛ የኢሜይል አድራሻ ያስገቡ",
        err_phone: "ስልክ ቁጥር 10 አሃዝ መሆን አለበት",
        err_pass_weak: "የይለፍ ቃሉ ካፒታል፣ ትንሽ ፊደል፣ ቁጥር እና ምልክት መያዝ አለበት (ቢያንስ 8 ቁምፊ)",
        err_match: "የይለፍ ቃሉ አይመሳሰልም",
        err_field: "ይህ ቦታ መሞላት አለበት",
        err_plate: "የመኪና ታርጋ ማስገባት ግዴታ ነው",
        err_id: "ዲጂታል መታወቂያ መጫን ግዴታ ነው",
        err_biz: "የንግድ ፈቃድ መጫን ግዴታ ነው",
        regions: ["አዲስ አበባ", "አፋር", "አማራ", "ቤኒሻንጉል ጉሙዝ", "ማዕከላዊ ኢትዮጵያ", "ጋምቤላ", "ሐረሪ", "ኦሮሚያ", "ሲዳማ", "ሶማሌ", "ደቡብ ኢትዮጵያ", "ደቡብ ምዕራብ ኢትዮጵያ", "ትግራይ"]
    },
    en: {
        back: "Back", login: "Login", title: "Membership Registration", subtitle: "Fill all info correctly",
        name_lbl: "Full Name", name_ph: "Enter full name",
        email_lbl: "Email", phone_lbl: "Phone Number",
        pass_lbl: "Password", cpass_lbl: "Confirm Password",
        reg_lbl: "Region", reg_def: "Select Region",
        loc_lbl: "Location", loc_ph: "City/District (Required)",
        plate_lbl: "Car Plate", land_txt: "Land License (Optional)", 
        biz_txt: "Business License", id_txt: "Digital ID",
        reg_btn: "REGISTER", terms: "By registering, you agree to our Terms.",
        err_name: "Letters only please",
        err_email: "Valid email required",
        err_phone: "Must be 10 digits",
        err_pass_weak: "Must include Upper, Lower, Number and Symbol (8+ chars)",
        err_match: "Passwords don't match",
        err_field: "This field is required",
        err_plate: "Plate number required",
        err_id: "Digital ID is required",
        err_biz: "Business license is required",
        regions: ["Addis Ababa", "Afar", "Amhara", "Benishangul-Gumuz", "Central Ethiopia", "Gambela", "Harari", "Oromia", "Sidama", "Somali", "South Ethiopia", "South West Ethiopia", "Tigray"]
    }
};

let currentLang = 'am';

// --- 1. Global Language Sync Logic ---
document.addEventListener('DOMContentLoaded', () => {
    // ብሮውዘሩ ውስጥ የተቀመጠ ቋንቋ ካለ ፈልግ፣ ከሌለ 'am' ተጠቀም
    const savedLang = localStorage.getItem('selectedLang') || 'am';
    toggleLanguage(savedLang); 
});

function toggleLanguage(lang) {
    currentLang = lang;
    localStorage.setItem('selectedLang', lang); // ቋንቋውን በብሮውዘሩ ሚሞሪ ውስጥ ያስቀምጣል

    const amBtn = document.getElementById('lang-am');
    const enBtn = document.getElementById('lang-en');
    if(amBtn) amBtn.classList.toggle('active', lang === 'am');
    if(enBtn) enBtn.classList.toggle('active', lang === 'en');

    const t = translations[lang];

    // UI Updates
    const elements = {
        'txt-back': t.back, 'txt-login': t.login, 'form-title': t.title,
        'form-subtitle': t.subtitle, 'lbl-fullname': t.name_lbl,
        'lbl-email': t.email_lbl, 'lbl-phone': t.phone_lbl,
        'lbl-pass': t.pass_lbl, 'lbl-cpass': t.cpass_lbl,
        'lbl-region': t.reg_lbl, 'lbl-location': t.loc_lbl,
        'btn-register': t.reg_btn, 'txt-terms': t.terms, 'txt-id': t.id_txt
    };

    for (let id in elements) {
        let el = document.getElementById(id);
        if (el) el.innerText = elements[id];
    }

    // Role-specific labels
    if(document.getElementById('lbl-plate')) document.getElementById('lbl-plate').innerText = t.plate_lbl;
    if(document.getElementById('txt-land')) document.getElementById('txt-land').innerText = t.land_txt;
    if(document.getElementById('txt-biz')) document.getElementById('txt-biz').innerText = t.biz_txt;

    // Placeholders
    if(document.getElementById('fullname')) document.getElementById('fullname').placeholder = t.name_ph;
    if(document.getElementById('location')) document.getElementById('location').placeholder = t.loc_ph;
    if(document.getElementById('opt-def')) document.getElementById('opt-def').innerText = t.reg_def;

    // Regions Dropdown
    const regionSelect = document.getElementById('region');
    if (regionSelect) {
        for (let i = 1; i < regionSelect.options.length; i++) {
            regionSelect.options[i].text = t.regions[i-1];
        }
    }
}

// --- 2. Form Validation Logic ---
document.getElementById('registrationForm').addEventListener('submit', function(e) {
    let isValid = true;
    const t = translations[currentLang];

    const name = document.getElementById('fullname');
    const email = document.getElementById('email');
    const phone = document.getElementById('phone');
    const pass = document.getElementById('password');
    const cpass = document.getElementById('c_password');
    const region = document.getElementById('region');
    const loc = document.getElementById('location');
    const plate = document.getElementById('plate_number');
    const bizLic = document.getElementById('biz_license');
    const digiId = document.getElementById('digital_id');
    const idErr = document.getElementById('id-error-msg');

    // Name Validation
    if (!/^[a-zA-Z\sአ-ፓ]+$/.test(name.value.trim())) {
        showError(name, t.err_name); isValid = false;
    } else { clearError(name); }

    // Email Validation
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
        showError(email, t.err_email); isValid = false;
    } else { clearError(email); }

    // Phone Validation
    if (phone.value.length !== 10) {
        showError(phone, t.err_phone); isValid = false;
    } else { clearError(phone); }

    // Strong Password Validation
    const strongRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/;
    if (!strongRegex.test(pass.value)) {
        showError(pass, t.err_pass_weak); isValid = false;
    } else { clearError(pass); }

    // Password Match
    if (cpass.value !== pass.value || cpass.value === "") {
        showError(cpass, t.err_match); isValid = false;
    } else { clearError(cpass); }

    // Dropdowns
    if (region.value === "") { showError(region, t.err_field); isValid = false; } else { clearError(region); }
    if (loc.value.trim() === "") { showError(loc, t.err_field); isValid = false; } else { clearError(loc); }

    // Role-specific check
    if (plate && plate.value.trim() === "") { showError(plate, t.err_plate); isValid = false; } 
    
    let bizError = false;
    if (bizLic && bizLic.files.length === 0) {
        idErr.innerText = t.err_biz; bizError = true; isValid = false;
    }

    if (digiId.files.length === 0) {
        if(!bizError) idErr.innerText = t.err_id;
        isValid = false;
    } else if(!bizError) {
        idErr.innerText = "";
    }

    if (!isValid) e.preventDefault();
});

// Helpers
function showError(input, msg) {
    const group = input.closest('.input-group');
    const err = group.querySelector('.error-msg');
    if(err) err.innerText = msg;
    input.style.border = "1px solid #f44336";
}

function clearError(input) {
    const group = input.closest('.input-group');
    const err = group.querySelector('.error-msg');
    if(err) err.innerText = "";
    input.style.border = "none";
}

// --- 3. Password Toggle & Image Preview ---
document.querySelectorAll('.toggle-password').forEach(icon => {
    icon.onclick = function() {
        const input = this.parentElement.querySelector('input');
        input.type = input.type === 'password' ? 'text' : 'password';
        this.classList.toggle('fa-eye-slash');
    };
});

document.querySelectorAll('input[type="file"]').forEach(input => {
    input.onchange = function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = e => {
                let box = this.parentElement;
                let existing = box.querySelector('.img-preview');
                if(existing) existing.remove();
                const img = document.createElement('img');
                img.src = e.target.result;
                img.className = 'img-preview';
                box.appendChild(img);
            };
            reader.readAsDataURL(file);
        }
    };
});
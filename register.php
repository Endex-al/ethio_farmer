<?php
/**
 * register.php - የመጨረሻው የተሟላ የFrontend ኮድ
 * የተካተቱ ሚናዎች: Farmer, Trader, Transporter, Consumer
 */
$role = isset($_GET['role']) ? $_GET['role'] : 'consumer';
?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration - የአባልነት ምዝገባ</title>
    <link rel="stylesheet" href="css/register_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<div class="registration-container">
    <header class="top-header">
        <a href="role_selection.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> <span id="txt-back">ተመለስ</span>
        </a>
        <div class="header-right">
            <div class="lang-switcher">
                <span id="lang-am" class="active" onclick="toggleLanguage('am')">አማ</span>
                <span class="divider">|</span>
                <span id="lang-en" onclick="toggleLanguage('en')">EN</span>
            </div>
            <a href="index.php" class="login-btn" id="txt-login">ገባ</a>
        </div>
    </header>

    <div class="form-card">
        <h2 id="form-title">የአባልነት ምዝገባ</h2>
        <p class="subtitle" id="form-subtitle">ሁሉንም መረጃዎች በትክክል ይሙሉ</p>

        <form id="registrationForm" action="process_register.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="role" id="userRole" value="<?php echo htmlspecialchars($role); ?>">

            <div class="form-grid">
                
                <div class="column">
                    <div class="input-group">
                        <label id="lbl-fullname">ሙሉ ስም</label>
                        <input type="text" name="fullname" id="fullname" placeholder="ሙሉ ስምዎን ያስገቡ">
                        <small class="error-msg"></small>
                    </div>

                    <div class="input-group">
                        <label id="lbl-email">ኢሜይል</label>
                        <input type="email" name="email" id="email" placeholder="example@gmail.com">
                        <small class="error-msg"></small>
                    </div>

                    <div class="input-group">
                        <label id="lbl-phone">ስልክ ቁጥር</label>
                        <input type="text" name="phone" id="phone" placeholder="09..." maxlength="10" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                        <small class="error-msg"></small>
                    </div>

                    <div class="input-group">
                        <label id="lbl-pass">የይለፍ ቃል</label>
                        <div class="pass-wrapper">
                            <input type="password" name="password" id="password" placeholder="........">
                            <i class="fas fa-eye toggle-password"></i>
                        </div>
                        <small class="error-msg"></small>
                    </div>

                    <div class="input-group">
                        <label id="lbl-cpass">የይለፍ ቃል ያረጋግጡ</label>
                        <div class="pass-wrapper">
                            <input type="password" name="c_password" id="c_password" placeholder="........">
                            <i class="fas fa-eye toggle-password"></i>
                        </div>
                        <small class="error-msg"></small>
                    </div>
                </div>

                <div class="column">
                    <div class="input-group">
                        <label id="lbl-region">ክልል</label>
                        <select name="region" id="region">
                            <option value="" id="opt-def">ክልል ይምረጡ</option>
                            <option value="Addis Ababa">አዲስ አበባ</option>
                            <option value="Afar">አፋር</option>
                            <option value="Amhara">አማራ</option>
                            <option value="Benishangul-Gumuz">ቤኒሻንጉል ጉሙዝ</option>
                            <option value="Central Ethiopia">ማዕከላዊ ኢትዮጵያ</option>
                            <option value="Gambela">ጋምቤላ</option>
                            <option value="Harari">ሐረሪ</option>
                            <option value="Oromia">ኦሮሚያ</option>
                            <option value="Sidama">ሲዳማ</option>
                            <option value="Somali">ሶማሌ</option>
                            <option value="South Ethiopia">ደቡብ ኢትዮጵያ</option>
                            <option value="South West Ethiopia">ደቡብ ምዕራብ ኢትዮጵያ</option>
                            <option value="Tigray">ትግራይ</option>
                        </select>
                        <small class="error-msg"></small>
                    </div>

                    <div class="input-group">
                        <label id="lbl-location">ልዩ ቦታ</label>
                        <input type="text" name="location" id="location" placeholder="ከተማ/ወረዳ">
                        <small class="error-msg"></small>
                    </div>

                    <?php if($role === 'transporter'): ?>
                    <div class="input-group">
                        <label id="lbl-plate">የመኪና ታርጋ</label>
                        <input type="text" name="plate_number" id="plate_number" placeholder="B12345">
                        <small class="error-msg"></small>
                    </div>
                    <?php endif; ?>

                    <div class="upload-section">
                        <?php if($role === 'farmer'): ?>
                        <div class="upload-box" onclick="document.getElementById('land_license').click()">
                            <i class="fas fa-leaf"></i>
                            <span class="upload-text" id="txt-land">የመሬት ፈቃድ (አማራጭ)</span>
                            <input type="file" name="land_license" id="land_license" hidden accept="image/*">
                        </div>
                        <?php endif; ?>

                        <?php if($role === 'trader'): ?>
                        <div class="upload-box" onclick="document.getElementById('biz_license').click()">
                            <i class="fas fa-certificate"></i>
                            <span class="upload-text" id="txt-biz">የንግድ ፈቃድ</span>
                            <input type="file" name="biz_license" id="biz_license" hidden accept="image/*">
                        </div>
                        <?php endif; ?>

                        <div class="upload-box" onclick="document.getElementById('digital_id').click()">
                            <i class="fas fa-id-card"></i>
                            <span class="upload-text" id="txt-id">ዲጂታል መታወቂያ</span>
                            <input type="file" name="digital_id" id="digital_id" hidden accept="image/*">
                        </div>
                    </div>
                    <small class="error-msg" id="id-error-msg" style="text-align: center; display: block;"></small>

                    <button type="submit" name="register_btn" class="register-btn" id="btn-register">ተመዝገብ</button>
                    <p class="terms" id="txt-terms">በመመዝገብ በድረ ገፃችን የአጠቃቀም ደንቦች ተስማምተዋል።</p>
                </div>

            </div>
        </form>
    </div>
</div>

<script src="js/register_script.js"></script>

</body>
</html>
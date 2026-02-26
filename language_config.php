<?php
/**
 * Unified Language Configuration
 * This file handles translations for Admin, Farmer, and Trader dashboards.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if language is changed via URL (?lang=en or ?lang=am)
if (isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'];
}

// Default language is Amharic ('am')
$lang = isset($_SESSION['lang']) ? $_SESSION['lang'] : 'am';

// Centralized Translation Array
$text = [
    'am' => [
        // Common Keys
        'logout' => 'ውጣ',
        'profile' => 'መገለጫ',
        'home' => 'ዋና ገጽ',
        'search' => 'ፈልግ...',

        // Admin Dashboard Keys
        'panel' => 'የአድሚን መቆጣጠሪያ',
        'pending' => 'ፈቃድ የሚጠብቁ ተጠቃሚዎች',
        'total' => 'ጠቅላላ ተጠቃሚዎች',
        'stats_pending' => 'ማረጋገጫ የሚጠብቁ',
        'health' => 'የሲስተም ጤንነት',
        'verify' => 'አረጋግጥ',
        'name' => 'ሙሉ ስም',
        'role' => 'ዘርፍ',
        'doc' => 'ሰነድ',

        // Farmer Dashboard Keys
        'my_products' => 'የእኔ ምርቶች',
        'market_price' => 'የገበያ ዋጋ',
        'messages' => 'መልእክቶች',
        'overview' => 'የገበያ አጠቃላይ መረጃ',
        'welcome' => 'እንኳን ደህና መጡ! ወቅታዊ የሰብል ዋጋዎችን እዚህ ያገኛሉ::',
        'trends' => 'የዋጋ ለውጥ (ባለፉት 6 ወራት)',
        'trader_link' => 'ከነጋዴዎች ጋር መገናኛ',
        'announcements' => 'ማስታወቂያዎች',
        
        // Trader Dashboard Keys (Ready for later)
        'buy_crops' => 'ምርት ግዛ',
        'my_orders' => 'ትዕዛዞቼ',
        'supplier_list' => 'የአቅራቢዎች ዝርዝር'
    ],

    'en' => [
        // Common Keys
        'logout' => 'Logout',
        'profile' => 'My Profile',
        'home' => 'Dashboard',
        'search' => 'Search...',

        // Admin Dashboard Keys
        'panel' => 'Admin Control Panel',
        'pending' => 'Pending User Verifications',
        'total' => 'TOTAL USERS',
        'stats_pending' => 'PENDING APPROVAL',
        'health' => 'SYSTEM HEALTH',
        'verify' => 'Verify',
        'name' => 'FULL NAME',
        'role' => 'ROLE',
        'doc' => 'DOCUMENT TYPE',

        // Farmer Dashboard Keys
        'my_products' => 'My Products',
        'market_price' => 'Market Trends',
        'messages' => 'Messages',
        'overview' => 'Market Overview',
        'welcome' => 'Welcome back! Check the latest crop prices and link with traders.',
        'trends' => 'Price Analysis (Last 6 Months)',
        'trader_link' => 'Trader Linkage',
        'announcements' => 'Announcements',

        // Trader Dashboard Keys
        'buy_crops' => 'Buy Crops',
        'my_orders' => 'My Orders',
        'supplier_list' => 'Suppliers List'
    ]
];
?>
/**
 * Trader Dashboard Functionality - Ethio-Farmer System
 * Focus: Real-time Price Calculation, Sidebar Toggle, and High-Contrast Language Switcher
 */

// Object containing all UI text translations
const translations = {
    'am': {
        'brand': 'ገበያ',
        'home': 'መነሻ',
        'products': 'ምርቶች',
        'orders': 'የእኔ ትዕዛዞች',
        'profile': 'ፕሮፋይል',
        'messages': 'መልዕክቶች',
        'search_placeholder': 'ምርቶችን ይፈልጉ...',
        'order_btn': 'ትዕዛዝ (ORDER)',
        'confirm_btn': 'ትዕዛዝ አረጋግጥ',
        'cancel_btn': 'ተው',
        'alert_success': 'ትዕዛዝዎ በተሳካ ሁኔታ ተልኳል!',
        'alert_error': 'እባክዎ ትክክለኛ መጠን ያስገቡ!'
    },
    'en': {
        'brand': 'Marketplace',
        'home': 'Home',
        'products': 'Products',
        'orders': 'My Orders',
        'profile': 'Profile',
        'messages': 'Messages',
        'search_placeholder': 'Search crops...',
        'order_btn': 'ORDER',
        'confirm_btn': 'Confirm Order',
        'cancel_btn': 'Cancel',
        'alert_success': 'Order placed successfully!',
        'alert_error': 'Please enter a valid quantity!'
    }
};

let currentLang = 'am';

// Wait for the HTML document to be fully loaded
document.addEventListener('DOMContentLoaded', () => {
    
    // 1. Sidebar Toggle: Expands or collapses the side menu
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    if (sidebarToggle && sidebar) {
        sidebarToggle.onclick = () => sidebar.classList.toggle('active');
    }

    // 2. Live Search: Filters product cards based on user input
    const searchInput = document.getElementById('productSearch');
    if (searchInput) {
        searchInput.oninput = (e) => {
            const term = e.target.value.toLowerCase();
            document.querySelectorAll('.product-card').forEach(card => {
                const name = card.getAttribute('data-name');
                card.style.display = name.includes(term) ? 'block' : 'none';
            });
        };
    }

    // 3. Price Calculation: Triggered when user enters quantity in the modal
    const qtyInput = document.getElementById('orderQuantity');
    if (qtyInput) {
        qtyInput.oninput = calculateTotal;
    }
});

/**
 * --- GLOBAL FUNCTIONS ---
 * These are attached to 'window' so they can be called by 'onclick' in dashboard.php
 */

// Switch UI language between Amharic and English
window.toggleLanguage = function() {
    currentLang = (currentLang === 'am') ? 'en' : 'am';
    
    const langStatus = document.getElementById('langStatus');
    const langContainer = langStatus.parentElement;

    // Force the text color to white to fix the "blur/faded" issue
    langStatus.style.color = "#ffffff";

    // Update Language Button appearance and text
    if (currentLang === 'en') {
        langStatus.innerText = 'Eng';
        langContainer.style.background = '#2980b9'; // Blue for English
    } else {
        langStatus.innerText = 'አማ';
        langContainer.style.background = '#27ae60'; // Green for Amharic
    }

    // Update static UI elements
    document.querySelector('.brand-name').innerText = translations[currentLang].brand;
    document.getElementById('productSearch').placeholder = translations[currentLang].search_placeholder;
    
    // Update sidebar menu items
    const navLinks = document.querySelectorAll('.sidebar nav ul li');
    navLinks[0].innerHTML = `<i class="fas fa-home"></i> ${translations[currentLang].home}`;
    navLinks[1].innerHTML = `<i class="fas fa-shopping-basket"></i> ${translations[currentLang].products}`;
    navLinks[2].innerHTML = `<i class="fas fa-box"></i> ${translations[currentLang].orders}`;
    navLinks[4].innerHTML = `<i class="fas fa-comment"></i> ${translations[currentLang].messages}`;

    // Update all product card action buttons
    document.querySelectorAll('.order-btn').forEach(btn => {
        btn.innerText = translations[currentLang].order_btn;
    });

    // Update Modal action buttons
    document.querySelector('#orderModal button[onclick="submitOrder()"]').innerText = translations[currentLang].confirm_btn;
    document.querySelector('#orderModal button[onclick="closeModal()"]').innerText = translations[currentLang].cancel_btn;
};

// Calculate: User Quantity * Farmer's Unit Price
window.calculateTotal = function() {
    const qty = parseFloat(document.getElementById('orderQuantity').value) || 0;
    const unitPrice = parseFloat(document.getElementById('modalItemPrice').value) || 0;
    const totalDisplay = document.getElementById('totalPriceDisplay');
    
    if (totalDisplay) {
        const total = qty * unitPrice;
        // Format the number to show 2 decimal places (e.g., 500.00)
        totalDisplay.innerText = total.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }
};

// Open the order popup and set specific product details
window.placeOrder = function(id, name, price) {
    const modal = document.getElementById('orderModal');
    document.getElementById('modalItemName').innerText = name;
    document.getElementById('modalItemId').value = id;
    document.getElementById('modalItemPrice').value = price; // Hidden price storage
    document.getElementById('orderQuantity').value = '';     // Reset input field
    document.getElementById('totalPriceDisplay').innerText = '0.00'; // Reset display
    
    if (modal) modal.style.display = 'block';
};

// Close the order popup
window.closeModal = function() {
    const modal = document.getElementById('orderModal');
    if (modal) modal.style.display = 'none';
};

// Send order data to the server using AJAX
window.submitOrder = function() {
    const productId = document.getElementById('modalItemId').value;
    const quantity = document.getElementById('orderQuantity').value;

    // Check if the quantity is valid before sending
    if (quantity <= 0 || !quantity) {
        alert(translations[currentLang].alert_error);
        return;
    }

    // Post request to process_order.php
    fetch('process_order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `product_id=${productId}&quantity=${quantity}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            alert(translations[currentLang].alert_success);
            location.reload(); // Refresh the page to update available stock
        } else {
            alert("Error: " + data.message);
        }
    })
    .catch(err => console.error("Order processing error:", err));
};

// Redirect to message/chat page
// Redirects to the messaging system for a specific farmer
window.openChat = function(farmerId) {
    if (farmerId) {
        window.location.href = `messages.php?receiver_id=${farmerId}`;
    } else {
        alert("Farmer information not found!");
    }
};

// Close modal if user clicks anywhere outside the white box
window.onclick = function(event) {
    const modal = document.getElementById('orderModal');
    if (event.target == modal) closeModal();
};
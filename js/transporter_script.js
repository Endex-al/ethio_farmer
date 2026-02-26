document.addEventListener('DOMContentLoaded', function() {
    // 1. Sidebar Navigation Toggle
    const navItems = document.querySelectorAll('.nav-menu li');
    navItems.forEach(item => {
        item.addEventListener('click', function() {
            // Remove active class from all
            navItems.forEach(i => i.classList.remove('active'));
            // Add to clicked
            this.classList.add('active');
            
            const section = this.innerText.trim();
            console.log("Navigating to:", section);
            // እዚህ ጋር የገጽ መቀያየር logic ማከል ይቻላል
        });
    });

    // 2. Simple Search Logic (ለጭነቶች መፈለጊያ)
    const searchInput = document.querySelector('.search-box');
    if(searchInput) {
        searchInput.addEventListener('keyup', function() {
            let filter = this.value.toLowerCase();
            let rows = document.querySelectorAll('table tbody tr');
            
            rows.forEach(row => {
                let text = row.innerText.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });
    }
});

// 3. View Details Function
function viewLoadDetails(loadId) {
    alert("ጭነት ቁጥር " + loadId + " ዝርዝር መረጃ በማምጣት ላይ...");
    // ወደ ዝርዝር ገጽ የሚወስድ logic እዚህ ይገባል
}
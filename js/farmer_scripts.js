/**
 * farmer_script.js
 * * Functions:
 * 1. Initialize Market Price Trend Chart (Chart.js)
 * 2. Real-time Search Filtering for Crop Cards
 * * Note: Requires 'currentLang' variable to be defined in the PHP file.
 */

document.addEventListener('DOMContentLoaded', function () {

    // --- 1. MARKET PRICE CHART SETUP ---
    const ctx = document.getElementById('marketChart');

    if (ctx) {
        // Define labels based on the language selected in PHP
        const monthLabels = (currentLang === 'am') 
            ? ['መስከረም', 'ጥቅምት', 'ህዳር', 'ታህሳስ', 'ጥር', 'የካቲት'] 
            : ['Sep', 'Oct', 'Nov', 'Dec', 'Jan', 'Feb'];

        const teffLabel = (currentLang === 'am') ? 'ጤፍ (ማግና)' : 'Teff (Magna)';
        const wheatLabel = (currentLang === 'am') ? 'ስንዴ' : 'Wheat (Sinde)';

        new Chart(ctx.getContext('2d'), {
            type: 'line',
            data: {
                labels: monthLabels,
                datasets: [{
                    label: teffLabel,
                    data: [9800, 10500, 11200, 11000, 11500, 11800],
                    borderColor: '#2e7d32', // Ethiopian Green
                    backgroundColor: 'rgba(46, 125, 50, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4 
                },
                {
                    label: wheatLabel,
                    data: [4800, 4900, 5100, 5050, 5200, 5400],
                    borderColor: '#fbc02d', // Ethiopian Gold
                    backgroundColor: 'rgba(251, 192, 45, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: { family: 'Segoe UI', size: 12 },
                            usePointStyle: true
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        grid: { color: '#f0f0f0' },
                        ticks: {
                            callback: function(value) { return value + ' ETB'; }
                        }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }

    // --- 2. REAL-TIME SEARCH FILTERING ---
    const searchInput = document.getElementById('cropSearch');
    
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            // Get value from search box and convert to lowercase
            const filter = this.value.toLowerCase();
            
            // Select all crop cards inside the cards grid
            const cards = document.querySelectorAll('.price-cards .card');

            cards.forEach(card => {
                // Get the crop name from the <h3> tag inside the card
                const cropName = card.querySelector('h3').textContent.toLowerCase();

                // Check if the search term exists in the crop name
                if (cropName.indexOf(filter) > -1) {
                    card.style.display = ""; // Show card
                    card.style.opacity = "1";
                } else {
                    card.style.display = "none"; // Hide card
                    card.style.opacity = "0";
                }
            });
        });
    }

});
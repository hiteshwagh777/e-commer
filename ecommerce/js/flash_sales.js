// Flash Sales Countdown Timer JavaScript

class FlashSaleCountdown {
    constructor(saleId, endTime, elementId) {
        this.saleId = saleId;
        this.endTime = new Date(endTime).getTime();
        this.elementId = elementId;
        this.interval = null;
        this.init();
    }

    init() {
        this.updateCountdown();
        this.interval = setInterval(() => this.updateCountdown(), 1000);
    }

    updateCountdown() {
        const now = new Date().getTime();
        const distance = this.endTime - now;

        if (distance < 0) {
            this.handleExpired();
            return;
        }

        const days = Math.floor(distance / (1000 * 60 * 60 * 24));
        const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((distance % (1000 * 60)) / 1000);

        this.render(days, hours, minutes, seconds);
    }

    render(days, hours, minutes, seconds) {
        const element = document.getElementById(this.elementId);
        if (!element) return;

        let html = '<div class="countdown-timer">';

        if (days > 0) {
            html += `<div class="countdown-item">
                <div class="countdown-value">${this.pad(days)}</div>
                <div class="countdown-label">Days</div>
            </div>`;
        }

        html += `
            <div class="countdown-item">
                <div class="countdown-value">${this.pad(hours)}</div>
                <div class="countdown-label">Hours</div>
            </div>
            <div class="countdown-separator">:</div>
            <div class="countdown-item">
                <div class="countdown-value">${this.pad(minutes)}</div>
                <div class="countdown-label">Minutes</div>
            </div>
            <div class="countdown-separator">:</div>
            <div class="countdown-item">
                <div class="countdown-value">${this.pad(seconds)}</div>
                <div class="countdown-label">Seconds</div>
            </div>
        `;

        html += '</div>';
        element.innerHTML = html;
    }

    handleExpired() {
        clearInterval(this.interval);
        const element = document.getElementById(this.elementId);
        if (element) {
            element.innerHTML = '<div class="countdown-expired"><i class="fas fa-clock"></i> Sale Ended</div>';

            // Optionally reload page or hide sale
            setTimeout(() => {
                location.reload();
            }, 3000);
        }
    }

    pad(num) {
        return num.toString().padStart(2, '0');
    }

    destroy() {
        if (this.interval) {
            clearInterval(this.interval);
        }
    }
}

// Initialize all countdowns on page
function initFlashSaleCountdowns() {
    document.querySelectorAll('[data-countdown]').forEach(element => {
        const endTime = element.dataset.endTime;
        const saleId = element.dataset.saleId;
        const elementId = element.id;

        if (endTime && elementId) {
            new FlashSaleCountdown(saleId, endTime, elementId);
        }
    });
}

// Auto-initialize on page load
document.addEventListener('DOMContentLoaded', initFlashSaleCountdowns);

// Refresh flash sales section periodically (every 60 seconds)
function refreshFlashSales() {
    const flashSalesSection = document.getElementById('flash-sales-section');
    if (!flashSalesSection) return;

    fetch('ajax/get_flash_sales.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.html) {
                flashSalesSection.innerHTML = data.html;
                initFlashSaleCountdowns();
            }
        })
        .catch(error => console.error('Error refreshing flash sales:', error));
}

// Refresh every 60 seconds
setInterval(refreshFlashSales, 60000);

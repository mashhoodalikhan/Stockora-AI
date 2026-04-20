// =====================================================
// Stockora POS Pro - Main JavaScript
// =====================================================

// Sidebar Toggle
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.toggle('open');
    overlay.classList.toggle('open');
}

function closeSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.remove('open');
    overlay.classList.remove('open');
}

// Close sidebar on escape key
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeSidebar();
});

// Auto-dismiss alerts
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => {
        document.querySelectorAll('.alert-dismissible').forEach(alert => {
            const bsAlert = new bootstrap.Alert(alert);
            if (bsAlert) bsAlert.close();
        });
    }, 5000);
});

// Toast notification
function showToast(message, type = 'success', duration = 3000) {
    const existing = document.getElementById('globalToast');
    if (existing) existing.remove();

    const icons = { success: 'check-circle-fill', danger: 'x-circle-fill', warning: 'exclamation-triangle-fill', info: 'info-circle-fill' };
    const toast = document.createElement('div');
    toast.id = 'globalToast';
    toast.style.cssText = `
        position: fixed; top: 1rem; right: 1rem; z-index: 9999;
        background: white; border-radius: 12px; padding: 1rem 1.25rem;
        box-shadow: 0 8px 30px rgba(0,0,0,0.2); min-width: 280px;
        display: flex; align-items: center; gap: 0.75rem;
        border-left: 4px solid var(--${type === 'success' ? 'success' : type === 'danger' ? 'danger' : 'warning'});
        animation: slideIn 0.3s ease;
        max-width: calc(100vw - 2rem);
    `;

    const colors = { success: '#28c76f', danger: '#ea5455', warning: '#ff9f43', info: '#00cfe8' };
    toast.innerHTML = `
        <i class="bi bi-${icons[type] || icons.success}" style="color:${colors[type] || colors.success}; font-size:1.3rem; flex-shrink:0;"></i>
        <span style="flex:1; font-size:0.9rem; font-weight:500;">${message}</span>
        <button onclick="this.parentElement.remove()" style="background:none;border:none;color:#999;cursor:pointer;font-size:1.1rem;padding:0;line-height:1;">&times;</button>
    `;

    const style = document.createElement('style');
    style.textContent = `@keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }`;
    document.head.appendChild(style);

    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), duration);
}

// Confirm dialog
function confirmAction(message, callback) {
    const modal = document.createElement('div');
    modal.innerHTML = `
        <div class="modal fade" id="confirmModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content">
                    <div class="modal-body text-center p-4">
                        <i class="bi bi-question-circle-fill text-warning" style="font-size:3rem;"></i>
                        <h5 class="mt-3 mb-2">Confirm Action</h5>
                        <p class="text-muted mb-4">${message}</p>
                        <div class="d-flex gap-2 justify-content-center">
                            <button class="btn btn-outline-secondary" onclick="document.getElementById('confirmModal').remove()">Cancel</button>
                            <button class="btn btn-danger" id="confirmYes">Yes, Proceed</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    document.body.appendChild(modal.firstElementChild);
    const m = new bootstrap.Modal(document.getElementById('confirmModal'));
    m.show();
    document.getElementById('confirmYes').onclick = () => {
        m.hide();
        document.getElementById('confirmModal').addEventListener('hidden.bs.modal', () => {
            document.getElementById('confirmModal').remove();
            callback();
        });
    };
}

// Format number — no trailing .00 (2200 → "2,200", 2200.50 → "2,200.50")
function fmtNum(amount) {
    const n = parseFloat(amount || 0);
    const rounded = Math.round(n * 100) / 100;
    const int = Math.floor(rounded);
    if (rounded === int) {
        return int.toLocaleString('en-PK');
    }
    return rounded.toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// Format currency — Rs. prefix, no trailing .00
function formatCurrency(amount) {
    return 'Rs. ' + fmtNum(amount);
}

// Format number
function formatNumber(num) {
    return parseFloat(num || 0).toLocaleString('en-PK');
}

// API helper
async function apiCall(url, method = 'GET', data = null) {
    const options = {
        method,
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    };
    if (data && method !== 'GET') {
        options.body = JSON.stringify(data);
    }
    try {
        const response = await fetch(url, options);
        return await response.json();
    } catch (error) {
        console.error('API Error:', error);
        return { success: false, error: error.message };
    }
}

// Search/filter table rows
function filterTable(inputId, tableId) {
    const input = document.getElementById(inputId);
    const filter = input.value.toLowerCase();
    const table = document.getElementById(tableId);
    const rows = table.getElementsByTagName('tr');
    for (let i = 1; i < rows.length; i++) {
        const text = rows[i].textContent.toLowerCase();
        rows[i].style.display = text.includes(filter) ? '' : 'none';
    }
}

// Debounce
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        clearTimeout(timeout);
        timeout = setTimeout(() => func(...args), wait);
    };
}

// Print invoice
function printInvoice() {
    window.print();
}

// Barcode scanner input detection
let barcodeBuffer = '';
let barcodeTimeout = null;
function enableBarcodeScanner(callback) {
    document.addEventListener('keypress', (e) => {
        if (barcodeTimeout) clearTimeout(barcodeTimeout);
        if (e.key === 'Enter') {
            if (barcodeBuffer.length > 3) {
                callback(barcodeBuffer);
            }
            barcodeBuffer = '';
        } else {
            barcodeBuffer += e.key;
            barcodeTimeout = setTimeout(() => { barcodeBuffer = ''; }, 100);
        }
    });
}

// Copy to clipboard
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => showToast('Copied to clipboard!', 'info'));
}

// Loading state for buttons
function setLoading(btn, loading) {
    if (loading) {
        btn.disabled = true;
        btn.dataset.originalHtml = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Loading...';
    } else {
        btn.disabled = false;
        btn.innerHTML = btn.dataset.originalHtml || btn.innerHTML;
    }
}

// Initialize all tooltips
document.addEventListener('DOMContentLoaded', () => {
    const tooltipEls = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipEls.forEach(el => new bootstrap.Tooltip(el, { trigger: 'hover' }));
});

// Number input prevention for negative
document.addEventListener('input', (e) => {
    if (e.target.type === 'number' && e.target.min === '0') {
        if (parseFloat(e.target.value) < 0) e.target.value = 0;
    }
});

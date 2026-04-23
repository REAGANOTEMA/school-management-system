// Bursar Dashboard JavaScript

// Initialize Charts
function initializeCharts() {
    // Monthly Collections Chart
    const monthlyCtx = document.getElementById('monthlyCollectionsChart');
    if (monthlyCtx) {
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Collections (UGX)',
                    data: [12000000, 15000000, 13500000, 18000000, 16500000, 19000000],
                    borderColor: '#8B0000',
                    backgroundColor: 'rgba(139, 0, 0, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'UGX ' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }

    // Payment Methods Chart
    const methodsCtx = document.getElementById('paymentMethodsChart');
    if (methodsCtx) {
        new Chart(methodsCtx, {
            type: 'doughnut',
            data: {
                labels: ['Mobile Money', 'Cash', 'Bank Transfer', 'Cheque'],
                datasets: [{
                    data: [45, 30, 20, 5],
                    backgroundColor: [
                        '#8B0000',
                        '#3B2F2F',
                        '#FFD700',
                        '#FFF8DC'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
}

// Print Receipt
function printReceipt(receiptNumber) {
    // Fetch receipt details from server
    fetch(`api/get-receipt.php?receipt=${receiptNumber}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayReceipt(data.receipt);
                document.getElementById('receiptModal').style.display = 'block';
            } else {
                showNotification('Error loading receipt', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error loading receipt', 'error');
        });
}

// Display Receipt Content
function displayReceipt(receipt) {
    const receiptContent = `
        <div class="receipt-content">
            <div class="receipt-header">
                <img src="../images/school-logo.png" alt="School Logo" class="receipt-logo">
                <h2 class="receipt-title">Iganga School of Nursing and Midwifery</h2>
                <p class="receipt-subtitle">Official Payment Receipt</p>
            </div>
            
            <div class="receipt-details">
                <div class="receipt-row">
                    <span>Receipt Number:</span>
                    <span>${receipt.receipt_number}</span>
                </div>
                <div class="receipt-row">
                    <span>Date:</span>
                    <span>${new Date(receipt.payment_date).toLocaleDateString()}</span>
                </div>
                <div class="receipt-row">
                    <span>Student Name:</span>
                    <span>${receipt.student_name}</span>
                </div>
                <div class="receipt-row">
                    <span>Student Number:</span>
                    <span>${receipt.student_number}</span>
                </div>
                <div class="receipt-row">
                    <span>Program:</span>
                    <span>${receipt.program}</span>
                </div>
                <div class="receipt-row">
                    <span>Payment Method:</span>
                    <span>${receipt.payment_method.toUpperCase()}</span>
                </div>
                <div class="receipt-row">
                    <span>Transaction ID:</span>
                    <span>${receipt.transaction_id || 'N/A'}</span>
                </div>
                <div class="receipt-row">
                    <span>Amount Paid:</span>
                    <span>UGX ${receipt.amount.toLocaleString()}</span>
                </div>
                <div class="receipt-row">
                    <span>Previous Balance:</span>
                    <span>UGX ${receipt.previous_balance.toLocaleString()}</span>
                </div>
                <div class="receipt-row">
                    <span>New Balance:</span>
                    <span>UGX ${receipt.new_balance.toLocaleString()}</span>
                </div>
            </div>
            
            <div class="receipt-footer">
                <p><strong>Thank you for your payment!</strong></p>
                <p>This receipt serves as proof of payment</p>
                <p>For inquiries, contact the Bursar's Office</p>
                <p>Generated on: ${new Date().toLocaleString()}</p>
            </div>
        </div>
    `;
    
    document.getElementById('receiptContent').innerHTML = receiptContent;
}

// Print Receipt Content
function printReceiptContent() {
    const receiptContent = document.getElementById('receiptContent').innerHTML;
    const printWindow = window.open('', '_blank');
    
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Payment Receipt</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    margin: 0;
                    padding: 20px;
                    background: white;
                }
                .receipt-content {
                    max-width: 600px;
                    margin: 0 auto;
                    text-align: center;
                }
                .receipt-logo {
                    max-width: 120px;
                    margin-bottom: 15px;
                }
                .receipt-title {
                    font-size: 1.5rem;
                    font-weight: 700;
                    color: #8B0000;
                    margin-bottom: 5px;
                }
                .receipt-subtitle {
                    color: #3B2F2F;
                    opacity: 0.8;
                    margin-bottom: 30px;
                }
                .receipt-details {
                    margin: 30px 0;
                    text-align: left;
                }
                .receipt-row {
                    display: flex;
                    justify-content: space-between;
                    padding: 8px 0;
                    border-bottom: 1px solid #eee;
                }
                .receipt-row:last-child {
                    border-bottom: none;
                    font-weight: 700;
                    font-size: 1.1rem;
                    color: #8B0000;
                }
                .receipt-footer {
                    margin-top: 30px;
                    padding-top: 20px;
                    border-top: 2px solid #3B2F2F;
                    color: #3B2F2F;
                    font-size: 0.9rem;
                }
            </style>
        </head>
        <body>
            ${receiptContent}
        </body>
        </html>
    `);
    
    printWindow.document.close();
    printWindow.print();
}

// View Transaction Details
function viewDetails(transactionId) {
    fetch(`api/get-transaction-details.php?id=${transactionId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayTransactionDetails(data.transaction);
            } else {
                showNotification('Error loading transaction details', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error loading transaction details', 'error');
        });
}

// Display Transaction Details
function displayTransactionDetails(transaction) {
    // Implementation for displaying detailed transaction information
    console.log('Transaction Details:', transaction);
}

// Close Modal
function closeModal() {
    document.getElementById('receiptModal').style.display = 'none';
}

// Show Notification
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification alert-${type} stripe-horizontal`;
    notification.innerHTML = `
        <i class="fa-solid fa-${type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        <span>${message}</span>
        <button class="notification-close">&times;</button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        notification.remove();
    }, 5000);
    
    // Manual close
    notification.querySelector('.notification-close').addEventListener('click', () => {
        notification.remove();
    });
}

// Alert Close Functionality
document.addEventListener('DOMContentLoaded', function() {
    // Initialize charts
    initializeCharts();
    
    // Alert close buttons
    document.querySelectorAll('.alert-close').forEach(button => {
        button.addEventListener('click', function() {
            this.parentElement.remove();
        });
    });
    
    // Modal close functionality
    document.querySelector('.modal-close')?.addEventListener('click', closeModal);
    
    // Close modal on outside click
    document.getElementById('receiptModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });
    
    // Auto-refresh dashboard data every 30 seconds
    setInterval(() => {
        refreshDashboardData();
    }, 30000);
});

// Refresh Dashboard Data
function refreshDashboardData() {
    fetch('api/dashboard-data.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateDashboardMetrics(data.metrics);
            }
        })
        .catch(error => {
            console.error('Error refreshing dashboard:', error);
        });
}

// Update Dashboard Metrics
function updateDashboardMetrics(metrics) {
    // Update metric values with animation
    document.querySelectorAll('.metric-value').forEach((element, index) => {
        const newValue = Object.values(metrics)[index];
        animateValue(element, parseInt(element.textContent.replace(/[^0-9]/g, '')), newValue, 1000);
    });
}

// Animate Value Changes
function animateValue(element, start, end, duration) {
    const range = end - start;
    const startTime = performance.now();
    
    function updateValue(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        
        const currentValue = Math.floor(start + (range * progress));
        element.textContent = 'UGX ' + currentValue.toLocaleString();
        
        if (progress < 1) {
            requestAnimationFrame(updateValue);
        }
    }
    
    requestAnimationFrame(updateValue);
}

// Export Dashboard Data
function exportDashboardData(format = 'excel') {
    const url = `api/export-dashboard.php?format=${format}`;
    window.open(url, '_blank');
}

// Quick Search Functionality
function setupQuickSearch() {
    const searchInput = document.createElement('input');
    searchInput.type = 'text';
    searchInput.placeholder = 'Quick search students...';
    searchInput.className = 'quick-search';
    
    // Add search functionality
    searchInput.addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase();
        filterTransactions(searchTerm);
    });
    
    // Insert search bar in appropriate location
    const sectionHeader = document.querySelector('.section-header');
    if (sectionHeader) {
        sectionHeader.appendChild(searchInput);
    }
}

// Filter Transactions
function filterTransactions(searchTerm) {
    const rows = document.querySelectorAll('.transactions-table tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
}

// Keyboard Shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + P for print
    if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
        e.preventDefault();
        // Print current view or selected receipt
        const modal = document.getElementById('receiptModal');
        if (modal.style.display === 'block') {
            printReceiptContent();
        }
    }
    
    // Ctrl/Cmd + R for refresh
    if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
        e.preventDefault();
        refreshDashboardData();
    }
    
    // Escape to close modal
    if (e.key === 'Escape') {
        closeModal();
    }
});

// Initialize Quick Search
document.addEventListener('DOMContentLoaded', setupQuickSearch);

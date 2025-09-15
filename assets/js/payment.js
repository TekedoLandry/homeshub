// Orange Money Payment Integration
class OrangeMoneyPayment {
    constructor() {
        this.apiKey = 'your_orange_money_api_key'; // Replace with your actual API key
        this.merchantId = 'your_merchant_id'; // Replace with your merchant ID
        this.baseUrl = 'https://api.orange.com/money'; // Orange Money API base URL
        this.callbackUrl = window.location.origin + '/payment-callback.html';
    }

    // Initialize payment
    async initializePayment(amount, currency, description, customerPhone) {
        try {
            const paymentData = {
                merchant_id: this.merchantId,
                amount: amount,
                currency: currency || 'XOF',
                description: description,
                customer_phone: customerPhone,
                callback_url: this.callbackUrl,
                return_url: window.location.origin + '/payment-success.html',
                cancel_url: window.location.origin + '/payment-cancel.html'
            };

            const response = await fetch(`${this.baseUrl}/payment/init`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${this.apiKey}`
                },
                body: JSON.stringify(paymentData)
            });

            const result = await response.json();
            
            if (result.success) {
                // Redirect to Orange Money payment page
                window.location.href = result.payment_url;
                return result;
            } else {
                throw new Error(result.message || 'Payment initialization failed');
            }
        } catch (error) {
            console.error('Payment initialization error:', error);
            throw error;
        }
    }

    // Verify payment status
    async verifyPayment(paymentId) {
        try {
            const response = await fetch(`${this.baseUrl}/payment/status/${paymentId}`, {
                method: 'GET',
                headers: {
                    'Authorization': `Bearer ${this.apiKey}`
                }
            });

            const result = await response.json();
            return result;
        } catch (error) {
            console.error('Payment verification error:', error);
            throw error;
        }
    }

    // Process payment callback
    async processCallback(callbackData) {
        try {
            const { payment_id, status, amount, currency } = callbackData;
            
            // Verify the payment with Orange Money
            const verification = await this.verifyPayment(payment_id);
            
            if (verification.status === 'SUCCESS') {
                // Update local payment record
                this.updatePaymentRecord(payment_id, 'completed', amount, currency);
                return { success: true, message: 'Payment completed successfully' };
            } else {
                this.updatePaymentRecord(payment_id, 'failed', amount, currency);
                return { success: false, message: 'Payment verification failed' };
            }
        } catch (error) {
            console.error('Callback processing error:', error);
            throw error;
        }
    }

    // Update payment record in localStorage
    updatePaymentRecord(paymentId, status, amount, currency) {
        const payments = JSON.parse(localStorage.getItem('payments') || '[]');
        const paymentIndex = payments.findIndex(p => p.payment_id === paymentId);
        
        const paymentRecord = {
            payment_id: paymentId,
            status: status,
            amount: amount,
            currency: currency,
            timestamp: new Date().toISOString(),
            user_id: this.getCurrentUserId()
        };

        if (paymentIndex !== -1) {
            payments[paymentIndex] = { ...payments[paymentIndex], ...paymentRecord };
        } else {
            payments.push(paymentRecord);
        }

        localStorage.setItem('payments', JSON.stringify(payments));
    }

    // Get current user ID
    getCurrentUserId() {
        const currentUser = JSON.parse(localStorage.getItem('currentUser') || '{}');
        return currentUser.id || null;
    }

    // Get payment history
    getPaymentHistory() {
        const payments = JSON.parse(localStorage.getItem('payments') || '[]');
        const currentUserId = this.getCurrentUserId();
        
        if (currentUserId) {
            return payments.filter(payment => payment.user_id === currentUserId);
        }
        return payments;
    }

    // Calculate listing fees
    calculateListingFee(propertyType) {
        const fees = {
            'house': 5000, // 5000 XOF
            'apartment': 3000, // 3000 XOF
            'villa': 10000 // 10000 XOF
        };
        return fees[propertyType] || 5000;
    }

    // Calculate premium listing fee
    calculatePremiumFee() {
        return 15000; // 15000 XOF for premium listing
    }
}

// Payment UI Components
class PaymentUI {
    constructor() {
        this.payment = new OrangeMoneyPayment();
    }

    // Show payment modal
    showPaymentModal(type, data = {}) {
        const modal = document.createElement('div');
        modal.className = 'payment-modal modal';
        modal.innerHTML = this.createPaymentModalHTML(type, data);
        document.body.appendChild(modal);
        
        // Add event listeners
        this.addPaymentModalListeners(modal, type, data);
    }

    // Create payment modal HTML
    createPaymentModalHTML(type, data) {
        const amount = this.calculateAmount(type, data);
        const description = this.getDescription(type, data);
        
        return `
            <div class="modal-content payment-modal-content">
                <span class="close" onclick="this.parentElement.parentElement.remove()">&times;</span>
                <h2><i class="fas fa-credit-card"></i> Payment</h2>
                
                <div class="payment-details">
                    <div class="payment-item">
                        <span>Service:</span>
                        <strong>${this.getServiceName(type)}</strong>
                    </div>
                    <div class="payment-item">
                        <span>Amount:</span>
                        <strong>${amount.toLocaleString()} XOF</strong>
                    </div>
                    <div class="payment-item">
                        <span>Description:</span>
                        <span>${description}</span>
                    </div>
                </div>

                <form id="paymentForm" class="payment-form">
                    <div class="form-group">
                        <label for="phoneNumber">Orange Money Phone Number:</label>
                        <input type="tel" id="phoneNumber" placeholder="+225 0700000000" required>
                    </div>
                    
                    <div class="payment-actions">
                        <button type="submit" class="btn-pay">
                            <i class="fas fa-mobile-alt"></i>
                            Pay with Orange Money
                        </button>
                        <button type="button" class="btn-cancel" onclick="this.closest('.payment-modal').remove()">
                            Cancel
                        </button>
                    </div>
                </form>

                <div class="payment-info">
                    <p><i class="fas fa-info-circle"></i> You will be redirected to Orange Money to complete your payment.</p>
                </div>
            </div>
        `;
    }

    // Calculate payment amount
    calculateAmount(type, data) {
        switch (type) {
            case 'listing_fee':
                return this.payment.calculateListingFee(data.propertyType);
            case 'premium_listing':
                return this.payment.calculatePremiumFee();
            case 'deposit':
                return data.amount || 10000;
            default:
                return 5000;
        }
    }

    // Get service name
    getServiceName(type) {
        const services = {
            'listing_fee': 'Property Listing Fee',
            'premium_listing': 'Premium Listing',
            'deposit': 'Property Deposit'
        };
        return services[type] || 'Payment';
    }

    // Get description
    getDescription(type, data) {
        switch (type) {
            case 'listing_fee':
                return `Listing fee for ${data.propertyType} property`;
            case 'premium_listing':
                return 'Premium listing with enhanced visibility';
            case 'deposit':
                return `Deposit for ${data.propertyTitle}`;
            default:
                return 'Payment for real estate services';
        }
    }

    // Add payment modal listeners
    addPaymentModalListeners(modal, type, data) {
        const form = modal.querySelector('#paymentForm');
        const phoneInput = modal.querySelector('#phoneNumber');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const phoneNumber = phoneInput.value.trim();
            if (!phoneNumber) {
                alert('Please enter your Orange Money phone number');
                return;
            }

            try {
                const amount = this.calculateAmount(type, data);
                const description = this.getDescription(type, data);
                
                // Show loading state
                const submitBtn = form.querySelector('.btn-pay');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                submitBtn.disabled = true;

                // Initialize payment
                await this.payment.initializePayment(amount, 'XOF', description, phoneNumber);
                
            } catch (error) {
                alert('Payment initialization failed: ' + error.message);
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
    }

    // Show payment history
    showPaymentHistory() {
        const payments = this.payment.getPaymentHistory();
        
        if (payments.length === 0) {
            alert('No payment history found.');
            return;
        }

        let historyHTML = '<h3>Payment History</h3><div class="payment-history">';
        
        payments.forEach(payment => {
            const statusClass = payment.status === 'completed' ? 'success' : 'failed';
            const date = new Date(payment.timestamp).toLocaleDateString();
            
            historyHTML += `
                <div class="payment-record ${statusClass}">
                    <div class="payment-id">ID: ${payment.payment_id}</div>
                    <div class="payment-amount">${payment.amount.toLocaleString()} ${payment.currency}</div>
                    <div class="payment-status">${payment.status}</div>
                    <div class="payment-date">${date}</div>
                </div>
            `;
        });
        
        historyHTML += '</div>';
        
        // Show in modal
        this.showModal('Payment History', historyHTML);
    }

    // Show modal helper
    showModal(title, content) {
        const modal = document.createElement('div');
        modal.className = 'modal';
        modal.innerHTML = `
            <div class="modal-content">
                <span class="close" onclick="this.parentElement.parentElement.remove()">&times;</span>
                <h2>${title}</h2>
                ${content}
            </div>
        `;
        document.body.appendChild(modal);
    }
}

// Global payment UI instance
window.paymentUI = new PaymentUI();

// Payment functions for use in other parts of the application
function showListingPayment(propertyType) {
    window.paymentUI.showPaymentModal('listing_fee', { propertyType });
}

function showPremiumPayment() {
    window.paymentUI.showPaymentModal('premium_listing');
}

function showDepositPayment(propertyTitle, amount) {
    window.paymentUI.showPaymentModal('deposit', { propertyTitle, amount });
}

function showPaymentHistory() {
    window.paymentUI.showPaymentHistory();
}

// Initialize payment system
document.addEventListener('DOMContentLoaded', () => {
    console.log('💳 Payment system initialized');
}); 
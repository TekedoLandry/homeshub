// HomesHub Main JavaScript

let currentUser = null;

// Initialize the application
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
    setupEventListeners();
    loadInitialData();
});

function initializeApp() {
    // Check if user is logged in
    checkUserSession();
    
    // Initialize hamburger menu
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
    
    if (hamburger && navMenu) {
        hamburger.addEventListener('click', function() {
            hamburger.classList.toggle('active');
            navMenu.classList.toggle('active');
        });
    }
}

function setupEventListeners() {
    // Auth forms
    document.getElementById('loginForm')?.addEventListener('submit', handleLogin);
    document.getElementById('registerForm')?.addEventListener('submit', handleRegister);
    
    // Search form
    document.getElementById('searchForm')?.addEventListener('submit', handleSearch);
    
    // Payment form
    document.getElementById('paymentForm')?.addEventListener('submit', handlePayment);
    
    // Close modals when clicking outside
    window.addEventListener('click', function(event) {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });
    });
}

function loadInitialData() {
    // Load property types and locations for search filters
    loadPropertyTypes();
    loadLocations();
}

// User Authentication
function checkUserSession() {
    fetch('api/auth.php?action=current_user')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                currentUser = data.user;
                initializeUserSession(currentUser);
            }
        })
        .catch(error => {
            console.error('Error checking user session:', error);
        });
}

function initializeUserSession(user) {
    const authButtons = document.getElementById('authButtons');
    const userMenu = document.getElementById('userMenu');
    const adminMenu = document.getElementById('adminMenu');
    const userName = document.getElementById('userName');
    
    if (authButtons) authButtons.style.display = 'none';
    if (userMenu) userMenu.style.display = 'block';
    if (userName) userName.textContent = user.name;
    
    if (user.role === 'admin' && adminMenu) {
        adminMenu.style.display = 'block';
    }
}

function handleLogin(e) {
    e.preventDefault();
    
    const email = document.getElementById('loginEmail').value;
    const password = document.getElementById('loginPassword').value;
    
    fetch('api/auth.php?action=login', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ email, password })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            currentUser = data.user;
            initializeUserSession(currentUser);
            closeModal('loginModal');
            showMessage('Login successful!', 'success');
            location.reload(); // Refresh to update the page
        } else {
            showMessage(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('Login failed. Please try again.', 'error');
    });
}

function handleRegister(e) {
    e.preventDefault();
    
    const formData = {
        name: document.getElementById('registerName').value,
        email: document.getElementById('registerEmail').value,
        password: document.getElementById('registerPassword').value,
        confirmPassword: document.getElementById('registerConfirmPassword').value,
        phone: document.getElementById('registerPhone').value,
        address: document.getElementById('registerAddress').value,
        role: document.getElementById('registerRole').value
    };
    
    if (formData.password !== formData.confirmPassword) {
        showMessage('Passwords do not match', 'error');
        return;
    }
    
    fetch('api/auth.php?action=register', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage('Registration successful! Please login.', 'success');
            switchToLogin();
        } else {
            showMessage(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('Registration failed. Please try again.', 'error');
    });
}

function logout() {
    fetch('api/auth.php?action=logout', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            currentUser = null;
            location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        location.reload();
    });
}

// Property Management
function handleSearch(e) {
    e.preventDefault();
    
    const formData = {
        keyword: document.getElementById('searchKeyword').value,
        property_type_id: document.getElementById('searchType').value,
        location_id: document.getElementById('searchLocation').value,
        price_range: document.getElementById('searchPrice').value
    };
    
    // Parse price range
    if (formData.price_range) {
        const [min, max] = formData.price_range.split('-');
        if (min) formData.min_price = min;
        if (max && max !== '+') formData.max_price = max;
    }
    
    searchProperties(formData);
}

function searchProperties(filters) {
    const params = new URLSearchParams();
    Object.keys(filters).forEach(key => {
        if (filters[key]) {
            params.append(key, filters[key]);
        }
    });
    
    fetch(`api/properties.php?action=list&${params.toString()}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displaySearchResults(data.properties);
            } else {
                showMessage('Error searching properties', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Search failed. Please try again.', 'error');
        });
}

function displaySearchResults(properties) {
    const container = document.getElementById('recentProperties');
    if (!container) return;
    
    container.innerHTML = '';
    
    if (properties.length === 0) {
        container.innerHTML = '<div class="no-results"><p>No properties found matching your criteria.</p></div>';
        return;
    }
    
    properties.forEach(property => {
        const propertyCard = createPropertyCard(property);
        container.appendChild(propertyCard);
    });
}

function createPropertyCard(property) {
    const card = document.createElement('div');
    card.className = 'property-card';
    if (property.is_premium) card.classList.add('featured');
    
    card.innerHTML = `
        <div class="property-image">
            <img src="${property.image_url || 'assets/images/default-property.jpg'}" alt="${property.title}">
            ${property.is_premium ? '<div class="property-badge">Featured</div>' : ''}
            ${property.badge ? `<div class="property-status">${property.badge}</div>` : ''}
        </div>
        <div class="property-content">
            <h3>${property.title}</h3>
            <p class="property-location">
                <i class="fas fa-map-marker-alt"></i> ${property.location}
            </p>
            <p class="property-type">
                <i class="fas fa-home"></i> ${property.property_type}
            </p>
            <div class="property-details">
                ${property.bedrooms ? `<span><i class="fas fa-bed"></i> ${property.bedrooms} beds</span>` : ''}
                ${property.bathrooms ? `<span><i class="fas fa-bath"></i> ${property.bathrooms} baths</span>` : ''}
                ${property.area_sqft ? `<span><i class="fas fa-ruler-combined"></i> ${property.area_sqft} sqft</span>` : ''}
            </div>
            <div class="property-price">
                <strong>${numberFormat(property.price)} XAF</strong>
            </div>
            <div class="property-actions">
                <button class="btn-view" onclick="viewProperty(${property.id})">View Details</button>
                <button class="btn-favorite" onclick="toggleFavorite(${property.id})" data-property-id="${property.id}">
                    <i class="${property.is_favorite ? 'fas' : 'far'} fa-heart"></i>
                </button>
            </div>
        </div>
    `;
    
    return card;
}

function viewProperty(propertyId) {
    fetch(`api/properties.php?action=get&id=${propertyId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showPropertyModal(data.property);
            } else {
                showMessage('Error loading property details', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Error loading property details', 'error');
        });
}

function showPropertyModal(property) {
    const modal = document.getElementById('propertyModal');
    const content = document.getElementById('propertyDetails');
    
    if (!modal || !content) return;
    
    content.innerHTML = `
        <div class="property-modal-content">
            <div class="property-modal-images">
                <img src="${property.image_url || 'assets/images/default-property.jpg'}" alt="${property.title}">
            </div>
            <div class="property-modal-info">
                <h2>${property.title}</h2>
                <p class="property-location">
                    <i class="fas fa-map-marker-alt"></i> ${property.location}
                </p>
                <p class="property-type">
                    <i class="fas fa-home"></i> ${property.property_type}
                </p>
                <div class="property-details">
                    ${property.bedrooms ? `<span><i class="fas fa-bed"></i> ${property.bedrooms} beds</span>` : ''}
                    ${property.bathrooms ? `<span><i class="fas fa-bath"></i> ${property.bathrooms} baths</span>` : ''}
                    ${property.area_sqft ? `<span><i class="fas fa-ruler-combined"></i> ${property.area_sqft} sqft</span>` : ''}
                </div>
                <div class="property-price">
                    <strong>${numberFormat(property.price)} XAF</strong>
                </div>
                <div class="property-description">
                    <h3>Description</h3>
                    <p>${property.description}</p>
                </div>
                ${property.amenities && property.amenities.length > 0 ? `
                    <div class="property-amenities">
                        <h3>Amenities</h3>
                        <div class="amenities-list">
                            ${property.amenities.map(amenity => `
                                <span class="amenity-item">
                                    <i class="${amenity.icon}"></i> ${amenity.name}
                                </span>
                            `).join('')}
                        </div>
                    </div>
                ` : ''}
                <div class="property-actions">
                    <button class="btn-primary" onclick="contactOwner(${property.id})">Contact Owner</button>
                    <button class="btn-secondary" onclick="toggleFavorite(${property.id})">
                        <i class="${property.is_favorite ? 'fas' : 'far'} fa-heart"></i> 
                        ${property.is_favorite ? 'Remove from Favorites' : 'Add to Favorites'}
                    </button>
                </div>
            </div>
        </div>
    `;
    
    modal.style.display = 'block';
}

function toggleFavorite(propertyId) {
    if (!currentUser) {
        showMessage('Please login to add favorites', 'error');
        return;
    }
    
    fetch('api/properties.php?action=toggle_favorite', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ property_id: propertyId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message, 'success');
            // Update favorite button
            const button = document.querySelector(`[data-property-id="${propertyId}"]`);
            if (button) {
                const icon = button.querySelector('i');
                if (data.is_favorite) {
                    icon.className = 'fas fa-heart';
                } else {
                    icon.className = 'far fa-heart';
                }
            }
        } else {
            showMessage(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('Error updating favorite', 'error');
    });
}

function contactOwner(propertyId) {
    if (!currentUser) {
        showMessage('Please login to contact the owner', 'error');
        return;
    }
    
    const message = prompt('Enter your message to the property owner:');
    if (!message) return;
    
    fetch('api/properties.php?action=request_contact', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            property_id: propertyId,
            message: message,
            contact_phone: currentUser.phone,
            contact_email: currentUser.email
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message, 'success');
            // Show payment modal for contact cost
            showContactPaymentModal(propertyId);
        } else {
            showMessage(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('Error sending contact request', 'error');
    });
}

// Payment Management
function showPaymentModal(type, amount) {
    if (!currentUser) {
        showMessage('Please login to make payments', 'error');
        return;
    }
    
    const modal = document.getElementById('paymentModal');
    const details = document.getElementById('paymentDetails');
    const amountInput = document.getElementById('paymentAmount');
    const planInput = document.getElementById('paymentPlan');
    
    if (!modal || !details || !amountInput || !planInput) return;
    
    const planNames = {
        'standard': 'Standard Listing',
        'featured': 'Featured Listing',
        'bronze': 'Bronze Professional',
        'gold': 'Gold Professional'
    };
    
    details.innerHTML = `
        <h3>${planNames[type]}</h3>
        <p>Amount: ${numberFormat(amount)} XAF</p>
        <p>Payment Method: Orange Money</p>
    `;
    
    amountInput.value = numberFormat(amount) + ' XAF';
    planInput.value = planNames[type];
    
    modal.style.display = 'block';
}

function showContactPaymentModal(propertyId) {
    const modal = document.getElementById('paymentModal');
    const details = document.getElementById('paymentDetails');
    const amountInput = document.getElementById('paymentAmount');
    const planInput = document.getElementById('paymentPlan');
    
    if (!modal || !details || !amountInput || !planInput) return;
    
    details.innerHTML = `
        <h3>Contact Payment</h3>
        <p>Amount: 500 XAF</p>
        <p>Payment Method: Orange Money</p>
        <p>This will unlock the property owner's contact information.</p>
    `;
    
    amountInput.value = '500 XAF';
    planInput.value = 'Contact Information';
    
    modal.style.display = 'block';
}

function handlePayment(e) {
    e.preventDefault();
    
    const phone = document.getElementById('paymentPhone').value;
    const amount = document.getElementById('paymentAmount').value;
    const plan = document.getElementById('paymentPlan').value;
    
    // Extract amount from string
    const amountValue = parseInt(amount.replace(/[^\d]/g, ''));
    
    const paymentData = {
        amount: amountValue,
        payment_type: plan.toLowerCase().includes('contact') ? 'contact' : 'subscription',
        plan_type: plan.toLowerCase().includes('contact') ? null : plan.toLowerCase().split(' ')[0],
        orange_money_phone: phone
    };
    
    fetch('api/payments.php?action=create', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(paymentData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage('Payment initiated successfully', 'success');
            closeModal('paymentModal');
            // Redirect to Orange Money payment
            window.open(data.payment_url, '_blank');
        } else {
            showMessage(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('Payment failed. Please try again.', 'error');
    });
}

// User Profile Functions
function showProfile() {
    if (!currentUser) return;
    
    // Implement profile modal
    showMessage('Profile feature coming soon!', 'info');
}

function showMyProperties() {
    if (!currentUser) return;
    
    fetch('api/properties.php?action=user_properties')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayMyProperties(data.properties);
            } else {
                showMessage('Error loading your properties', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Error loading your properties', 'error');
        });
}

function displayMyProperties(properties) {
    // Create a modal to display user's properties
    const modal = document.createElement('div');
    modal.className = 'modal';
    modal.innerHTML = `
        <div class="modal-content large">
            <span class="close" onclick="this.parentElement.parentElement.remove()">&times;</span>
            <h2>My Properties</h2>
            <div class="properties-grid">
                ${properties.map(property => `
                    <div class="property-card">
                        <div class="property-image">
                            <img src="${property.image_url || 'assets/images/default-property.jpg'}" alt="${property.title}">
                            <div class="property-status">${property.status}</div>
                        </div>
                        <div class="property-content">
                            <h3>${property.title}</h3>
                            <p class="property-location">${property.location}</p>
                            <div class="property-price">${numberFormat(property.price)} XAF</div>
                            <div class="property-actions">
                                <button class="btn-small" onclick="editProperty(${property.id})">Edit</button>
                                <button class="btn-small btn-reject" onclick="deleteProperty(${property.id})">Delete</button>
                            </div>
                        </div>
                    </div>
                `).join('')}
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    modal.style.display = 'block';
}

function showAddProperty() {
    if (!currentUser) return;
    
    // Implement add property modal
    showMessage('Add property feature coming soon!', 'info');
}

function showFavorites() {
    if (!currentUser) return;
    
    // Implement favorites modal
    showMessage('Favorites feature coming soon!', 'info');
}

function showPaymentHistory() {
    if (!currentUser) return;
    
    fetch('api/payments.php?action=user_payments')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayPaymentHistory(data.payments);
            } else {
                showMessage('Error loading payment history', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Error loading payment history', 'error');
        });
}

function displayPaymentHistory(payments) {
    const modal = document.createElement('div');
    modal.className = 'modal';
    modal.innerHTML = `
        <div class="modal-content large">
            <span class="close" onclick="this.parentElement.parentElement.remove()">&times;</span>
            <h2>Payment History</h2>
            <div class="payment-history">
                ${payments.map(payment => `
                    <div class="payment-item">
                        <div class="payment-info">
                            <h4>${payment.payment_type}</h4>
                            <p>Amount: ${numberFormat(payment.amount)} XAF</p>
                            <p>Status: ${payment.status}</p>
                            <p>Date: ${formatDate(payment.payment_date)}</p>
                        </div>
                    </div>
                `).join('')}
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    modal.style.display = 'block';
}

function showSubscriptions() {
    if (!currentUser) return;
    
    fetch('api/payments.php?action=user_subscription')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displaySubscriptionInfo(data.subscription);
            } else {
                showMessage('Error loading subscription info', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Error loading subscription info', 'error');
        });
}

function displaySubscriptionInfo(subscription) {
    const modal = document.createElement('div');
    modal.className = 'modal';
    
    if (subscription) {
        modal.innerHTML = `
            <div class="modal-content">
                <span class="close" onclick="this.parentElement.parentElement.remove()">&times;</span>
                <h2>Subscription Information</h2>
                <div class="subscription-info">
                    <p><strong>Plan:</strong> ${subscription.subscription_type}</p>
                    <p><strong>Amount:</strong> ${numberFormat(subscription.amount)} XAF</p>
                    <p><strong>Start Date:</strong> ${formatDate(subscription.start_date)}</p>
                    <p><strong>End Date:</strong> ${formatDate(subscription.end_date)}</p>
                    <p><strong>Status:</strong> ${subscription.status}</p>
                </div>
            </div>
        `;
    } else {
        modal.innerHTML = `
            <div class="modal-content">
                <span class="close" onclick="this.parentElement.parentElement.remove()">&times;</span>
                <h2>No Active Subscription</h2>
                <p>You don't have an active subscription. Consider upgrading to unlock more features!</p>
                <button class="btn-primary" onclick="this.parentElement.parentElement.remove(); showPaymentModal('bronze', 15000)">View Plans</button>
            </div>
        `;
    }
    
    document.body.appendChild(modal);
    modal.style.display = 'block';
}

// Utility Functions
function showMessage(message, type = 'info') {
    const messageDiv = document.createElement('div');
    messageDiv.className = `message message-${type}`;
    messageDiv.textContent = message;
    
    document.body.insertBefore(messageDiv, document.body.firstChild);
    
    setTimeout(() => {
        messageDiv.remove();
    }, 5000);
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
    }
}

function numberFormat(number) {
    return new Intl.NumberFormat().format(number);
}

function formatDate(dateString) {
    return new Date(dateString).toLocaleDateString();
}

// Modal Functions
function showLoginModal() {
    document.getElementById('loginModal').style.display = 'block';
}

function showRegisterModal() {
    document.getElementById('registerModal').style.display = 'block';
}

function switchToRegister() {
    closeModal('loginModal');
    showRegisterModal();
}

function switchToLogin() {
    closeModal('registerModal');
    showLoginModal();
}

function toggleUserMenu() {
    const dropdown = document.getElementById('dropdownMenu');
    if (dropdown) {
        dropdown.classList.toggle('show');
    }
}

// Load property types and locations
function loadPropertyTypes() {
    fetch('api/properties.php?action=get_property_types')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Property types are already loaded in PHP
            }
        })
        .catch(error => {
            console.error('Error loading property types:', error);
        });
}

function loadLocations() {
    fetch('api/properties.php?action=get_locations')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Locations are already loaded in PHP
            }
        })
        .catch(error => {
            console.error('Error loading locations:', error);
        });
} 
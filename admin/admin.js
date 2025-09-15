// Admin Dashboard JavaScript

// Navigation
document.addEventListener('DOMContentLoaded', function() {
    // Navigation handling
    const navLinks = document.querySelectorAll('.nav-link');
    const sections = document.querySelectorAll('.management-section, .dashboard-section');
    
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Remove active class from all links
            navLinks.forEach(l => l.classList.remove('active'));
            
            // Add active class to clicked link
            this.classList.add('active');
            
            // Hide all sections
            sections.forEach(section => section.style.display = 'none');
            
            // Show target section
            const targetId = this.getAttribute('href').substring(1);
            const targetSection = document.getElementById(targetId);
            if (targetSection) {
                targetSection.style.display = 'block';
            }
        });
    });
    
    // Load initial data
    loadProperties();
    loadUsers();
    loadPayments();
    loadNotifications();
});

// Properties Management
function loadProperties() {
    const tbody = document.getElementById('propertiesTableBody');
    if (!tbody) return;
    
    tbody.innerHTML = '<tr><td colspan="8" class="loading">Loading properties...</td></tr>';
    
    fetch('../api/properties.php?action=list&limit=50')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayProperties(data.properties);
            } else {
                tbody.innerHTML = '<tr><td colspan="8">Error loading properties</td></tr>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            tbody.innerHTML = '<tr><td colspan="8">Error loading properties</td></tr>';
        });
}

function displayProperties(properties) {
    const tbody = document.getElementById('propertiesTableBody');
    if (!tbody) return;
    
    tbody.innerHTML = '';
    
    properties.forEach(property => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${property.id}</td>
            <td>${property.title}</td>
            <td>${property.owner_name}</td>
            <td>${property.property_type}</td>
            <td>${numberFormat(property.price)} XAF</td>
            <td><span class="status-badge status-${property.status}">${property.status}</span></td>
            <td>${formatDate(property.created_at)}</td>
            <td>
                <button class="btn-small" onclick="viewProperty(${property.id})">View</button>
                ${property.status === 'pending' ? `
                    <button class="btn-small btn-approve" onclick="approveProperty(${property.id})">Approve</button>
                    <button class="btn-small btn-reject" onclick="rejectProperty(${property.id})">Reject</button>
                ` : ''}
                <button class="btn-small btn-reject" onclick="deleteProperty(${property.id})">Delete</button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function approveProperty(propertyId) {
    if (confirm('Are you sure you want to approve this property?')) {
        fetch('../api/properties.php?action=update_status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                property_id: propertyId,
                status: 'approved'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage('Property approved successfully', 'success');
                loadProperties();
            } else {
                showMessage('Error approving property', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Error approving property', 'error');
        });
    }
}

function rejectProperty(propertyId) {
    if (confirm('Are you sure you want to reject this property?')) {
        fetch('../api/properties.php?action=update_status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                property_id: propertyId,
                status: 'rejected'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage('Property rejected successfully', 'success');
                loadProperties();
            } else {
                showMessage('Error rejecting property', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Error rejecting property', 'error');
        });
    }
}

function deleteProperty(propertyId) {
    if (confirm('Are you sure you want to delete this property? This action cannot be undone.')) {
        fetch('../api/properties.php?action=delete', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                property_id: propertyId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage('Property deleted successfully', 'success');
                loadProperties();
            } else {
                showMessage('Error deleting property', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Error deleting property', 'error');
        });
    }
}

// Users Management
function loadUsers() {
    const tbody = document.getElementById('usersTableBody');
    if (!tbody) return;
    
    tbody.innerHTML = '<tr><td colspan="8" class="loading">Loading users...</td></tr>';
    
    fetch('../api/auth.php?action=get_all_users')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayUsers(data.users);
            } else {
                tbody.innerHTML = '<tr><td colspan="8">Error loading users</td></tr>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            tbody.innerHTML = '<tr><td colspan="8">Error loading users</td></tr>';
        });
}

function displayUsers(users) {
    const tbody = document.getElementById('usersTableBody');
    if (!tbody) return;
    
    tbody.innerHTML = '';
    
    users.forEach(user => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${user.id}</td>
            <td>${user.name}</td>
            <td>${user.email}</td>
            <td>${user.role}</td>
            <td>${user.subscription_status || 'none'}</td>
            <td><span class="status-badge status-${user.status}">${user.status}</span></td>
            <td>${formatDate(user.created_at)}</td>
            <td>
                <button class="btn-small" onclick="viewUser(${user.id})">View</button>
                ${user.status === 'suspended' ? `
                    <button class="btn-small btn-approve" onclick="activateUser(${user.id})">Activate</button>
                ` : `
                    <button class="btn-small btn-reject" onclick="suspendUser(${user.id})">Suspend</button>
                `}
                <button class="btn-small btn-reject" onclick="deleteUser(${user.id})">Delete</button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function activateUser(userId) {
    if (confirm('Are you sure you want to activate this user?')) {
        fetch('../api/auth.php?action=update_user_status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                user_id: userId,
                status: 'active'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage('User activated successfully', 'success');
                loadUsers();
            } else {
                showMessage('Error activating user', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Error activating user', 'error');
        });
    }
}

function suspendUser(userId) {
    if (confirm('Are you sure you want to suspend this user?')) {
        fetch('../api/auth.php?action=update_user_status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                user_id: userId,
                status: 'suspended'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage('User suspended successfully', 'success');
                loadUsers();
            } else {
                showMessage('Error suspending user', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Error suspending user', 'error');
        });
    }
}

function deleteUser(userId) {
    if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
        fetch('../api/auth.php?action=delete_user', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                user_id: userId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage('User deleted successfully', 'success');
                loadUsers();
            } else {
                showMessage('Error deleting user', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Error deleting user', 'error');
        });
    }
}

// Payments Management
function loadPayments() {
    const tbody = document.getElementById('paymentsTableBody');
    if (!tbody) return;
    
    tbody.innerHTML = '<tr><td colspan="7" class="loading">Loading payments...</td></tr>';
    
    fetch('../api/payments.php?action=get_all_payments')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayPayments(data.payments);
            } else {
                tbody.innerHTML = '<tr><td colspan="7">Error loading payments</td></tr>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            tbody.innerHTML = '<tr><td colspan="7">Error loading payments</td></tr>';
        });
}

function displayPayments(payments) {
    const tbody = document.getElementById('paymentsTableBody');
    if (!tbody) return;
    
    tbody.innerHTML = '';
    
    payments.forEach(payment => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${payment.payment_id}</td>
            <td>${payment.user_name}</td>
            <td>${payment.payment_type}</td>
            <td>${numberFormat(payment.amount)} XAF</td>
            <td><span class="status-badge status-${payment.status}">${payment.status}</span></td>
            <td>${formatDate(payment.payment_date)}</td>
            <td>
                <button class="btn-small" onclick="viewPayment('${payment.payment_id}')">View</button>
                <button class="btn-small" onclick="verifyPayment('${payment.payment_id}')">Verify</button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

// Notifications Management
function loadNotifications() {
    const tbody = document.getElementById('notificationsTableBody');
    if (!tbody) return;
    
    tbody.innerHTML = '<tr><td colspan="7" class="loading">Loading notifications...</td></tr>';
    
    fetch('../api/notifications.php?action=get_all_notifications')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayNotifications(data.notifications);
            } else {
                tbody.innerHTML = '<tr><td colspan="7">Error loading notifications</td></tr>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            tbody.innerHTML = '<tr><td colspan="7">Error loading notifications</td></tr>';
        });
}

function displayNotifications(notifications) {
    const tbody = document.getElementById('notificationsTableBody');
    if (!tbody) return;
    
    tbody.innerHTML = '';
    
    notifications.forEach(notification => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${notification.id}</td>
            <td>${notification.user_name}</td>
            <td>${notification.title}</td>
            <td><span class="status-badge status-${notification.type}">${notification.type}</span></td>
            <td>${notification.is_read ? 'Yes' : 'No'}</td>
            <td>${formatDate(notification.created_at)}</td>
            <td>
                <button class="btn-small" onclick="viewNotification(${notification.id})">View</button>
                <button class="btn-small btn-reject" onclick="deleteNotification(${notification.id})">Delete</button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

// Send Notification Modal
function showSendNotificationModal() {
    const modal = document.getElementById('notificationModal');
    if (modal) {
        modal.style.display = 'block';
        loadUsersForNotification();
    }
}

function loadUsersForNotification() {
    const select = document.getElementById('notificationUser');
    if (!select) return;
    
    fetch('../api/auth.php?action=get_all_users')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                select.innerHTML = '<option value="">Select User</option><option value="all">All Users</option>';
                data.users.forEach(user => {
                    const option = document.createElement('option');
                    option.value = user.id;
                    option.textContent = user.name + ' (' + user.email + ')';
                    select.appendChild(option);
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

// Notification Form Handler
document.getElementById('notificationForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = {
        user_id: document.getElementById('notificationUser').value,
        title: document.getElementById('notificationTitle').value,
        message: document.getElementById('notificationMessage').value,
        type: document.getElementById('notificationType').value
    };
    
    fetch('../api/notifications.php?action=send_notification', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage('Notification sent successfully', 'success');
            closeModal('notificationModal');
            loadNotifications();
        } else {
            showMessage('Error sending notification', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('Error sending notification', 'error');
    });
});

// Search Functions
function searchProperties() {
    const keyword = document.getElementById('propertySearch').value;
    const status = document.getElementById('statusFilter').value;
    const type = document.getElementById('typeFilter').value;
    
    const params = new URLSearchParams();
    if (keyword) params.append('keyword', keyword);
    if (status) params.append('status', status);
    if (type) params.append('property_type_id', type);
    
    fetch(`../api/properties.php?action=list&${params.toString()}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayProperties(data.properties);
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

function searchUsers() {
    const keyword = document.getElementById('userSearch').value;
    const role = document.getElementById('roleFilter').value;
    const status = document.getElementById('userStatusFilter').value;
    
    const params = new URLSearchParams();
    if (keyword) params.append('keyword', keyword);
    if (role) params.append('role', role);
    if (status) params.append('status', status);
    
    fetch(`../api/auth.php?action=get_all_users&${params.toString()}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayUsers(data.users);
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

function searchPayments() {
    const keyword = document.getElementById('paymentSearch').value;
    const status = document.getElementById('paymentStatusFilter').value;
    const type = document.getElementById('paymentTypeFilter').value;
    
    const params = new URLSearchParams();
    if (keyword) params.append('keyword', keyword);
    if (status) params.append('status', status);
    if (type) params.append('payment_type', type);
    
    fetch(`../api/payments.php?action=get_all_payments&${params.toString()}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayPayments(data.payments);
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

// Utility Functions
function showMessage(message, type = 'info') {
    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${type}`;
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

// Close modal when clicking outside
window.onclick = function(event) {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });
}

// Add event listeners for search inputs
document.addEventListener('DOMContentLoaded', function() {
    // Property search
    document.getElementById('propertySearch')?.addEventListener('input', debounce(searchProperties, 500));
    document.getElementById('statusFilter')?.addEventListener('change', searchProperties);
    document.getElementById('typeFilter')?.addEventListener('change', searchProperties);
    
    // User search
    document.getElementById('userSearch')?.addEventListener('input', debounce(searchUsers, 500));
    document.getElementById('roleFilter')?.addEventListener('change', searchUsers);
    document.getElementById('userStatusFilter')?.addEventListener('change', searchUsers);
    
    // Payment search
    document.getElementById('paymentSearch')?.addEventListener('input', debounce(searchPayments, 500));
    document.getElementById('paymentStatusFilter')?.addEventListener('change', searchPayments);
    document.getElementById('paymentTypeFilter')?.addEventListener('change', searchPayments);
});

// Debounce function for search
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
} 
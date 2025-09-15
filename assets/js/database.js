// Database API Handler
class DatabaseAPI {
    constructor() {
        this.baseUrl = window.location.origin + '/api';
        this.currentUser = JSON.parse(localStorage.getItem('currentUser'));
    }

    // Generic API call method
    async apiCall(endpoint, method = 'GET', data = null) {
        try {
            const url = `${this.baseUrl}/${endpoint}`;
            const options = {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                }
            };

            if (data && (method === 'POST' || method === 'PUT')) {
                options.body = JSON.stringify(data);
            }

            const response = await fetch(url, options);
            const result = await response.json();

            if (!result.success) {
                throw new Error(result.message || 'API call failed');
            }

            return result;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }

    // Authentication methods
    async register(userData) {
        return await this.apiCall('auth.php?action=register', 'POST', userData);
    }

    async login(email, password) {
        return await this.apiCall('auth.php?action=login', 'POST', { email, password });
    }

    async getUserById(userId) {
        return await this.apiCall(`auth.php?action=get_user&user_id=${userId}`, 'GET');
    }

    async updateProfile(userData) {
        return await this.apiCall('auth.php?action=update_profile', 'POST', userData);
    }

    // Properties methods
    async getProperties(filters = {}) {
        const params = new URLSearchParams();
        if (filters.status) params.append('status', filters.status);
        if (filters.type) params.append('type', filters.type);
        if (filters.owner_id) params.append('owner_id', filters.owner_id);
        if (filters.limit) params.append('limit', filters.limit);

        return await this.apiCall(`properties.php?action=get_properties&${params.toString()}`, 'GET');
    }

    async getPropertyById(id) {
        return await this.apiCall(`properties.php?action=get_property&id=${id}`, 'GET');
    }

    async addProperty(propertyData) {
        return await this.apiCall('properties.php?action=add_property', 'POST', propertyData);
    }

    async updateProperty(id, propertyData) {
        return await this.apiCall(`properties.php?action=update_property&id=${id}`, 'POST', propertyData);
    }

    async updatePropertyStatus(id, status) {
        return await this.apiCall(`properties.php?action=update_status&id=${id}`, 'POST', { status });
    }

    async deleteProperty(id) {
        return await this.apiCall(`properties.php?action=delete_property&id=${id}`, 'DELETE');
    }

    async getPropertyTypes() {
        return await this.apiCall('properties.php?action=get_property_types', 'GET');
    }

    async getLocations() {
        return await this.apiCall('properties.php?action=get_locations', 'GET');
    }

    async getAmenities() {
        return await this.apiCall('properties.php?action=get_amenities', 'GET');
    }

    // Payments methods
    async initializePayment(paymentData) {
        return await this.apiCall('payments.php?action=initialize_payment', 'POST', paymentData);
    }

    async processCallback(paymentId, status, transactionId = null) {
        return await this.apiCall('payments.php?action=process_callback', 'POST', {
            payment_id: paymentId,
            status: status,
            transaction_id: transactionId
        });
    }

    async verifyPayment(paymentId) {
        return await this.apiCall('payments.php?action=verify_payment', 'POST', { payment_id: paymentId });
    }

    async getPaymentById(paymentId) {
        return await this.apiCall(`payments.php?action=get_payment&payment_id=${paymentId}`, 'GET');
    }

    async getUserPayments(userId) {
        return await this.apiCall(`payments.php?action=get_user_payments&user_id=${userId}`, 'GET');
    }

    async getAllPayments(limit = 100) {
        return await this.apiCall(`payments.php?action=get_all_payments&limit=${limit}`, 'GET');
    }

    async getPaymentStats() {
        return await this.apiCall('payments.php?action=get_payment_stats', 'GET');
    }

    async calculateListingFee(propertyTypeId) {
        return await this.apiCall(`payments.php?action=calculate_listing_fee&property_type_id=${propertyTypeId}`, 'GET');
    }

    async calculatePremiumFee() {
        return await this.apiCall('payments.php?action=calculate_premium_fee', 'GET');
    }

    // Utility methods
    setCurrentUser(user) {
        this.currentUser = user;
        localStorage.setItem('currentUser', JSON.stringify(user));
    }

    getCurrentUser() {
        return this.currentUser;
    }

    logout() {
        this.currentUser = null;
        localStorage.removeItem('currentUser');
    }

    isAuthenticated() {
        return this.currentUser !== null;
    }

    isAdmin() {
        return this.currentUser && this.currentUser.role === 'admin';
    }

    isPropertyOwner() {
        return this.currentUser && this.currentUser.role === 'property_owner';
    }
}

// Initialize global database API instance
window.dbAPI = new DatabaseAPI();

// Migration helper - convert localStorage data to database
class DataMigration {
    static async migrateFromLocalStorage() {
        try {
            const users = JSON.parse(localStorage.getItem('users') || '[]');
            const properties = JSON.parse(localStorage.getItem('properties') || '[]');
            const payments = JSON.parse(localStorage.getItem('payments') || '[]');

            console.log('Starting data migration...');

            // Migrate users
            for (const user of users) {
                try {
                    await window.dbAPI.register({
                        name: user.name,
                        email: user.email,
                        password: user.password, // Note: passwords will be re-hashed
                        role: user.role,
                        phone: user.phone || null,
                        address: user.address || null
                    });
                } catch (error) {
                    console.log(`User ${user.email} already exists or migration failed`);
                }
            }

            // Migrate properties
            for (const property of properties) {
                try {
                    await window.dbAPI.addProperty({
                        title: property.title,
                        description: property.description || '',
                        location: property.location,
                        price: parseFloat(property.price.replace(/[^0-9.]/g, '')),
                        property_type_id: this.getPropertyTypeId(property.type),
                        location_id: this.getLocationId(property.location),
                        owner_id: property.ownerId || 1,
                        status: property.status || 'pending',
                        payment_status: property.paymentStatus || 'pending',
                        is_premium: property.premium || false,
                        bedrooms: this.extractBedrooms(property.features),
                        bathrooms: this.extractBathrooms(property.features),
                        area_sqft: this.extractArea(property.features),
                        features: property.features,
                        image_url: property.image,
                        badge: property.badge
                    });
                } catch (error) {
                    console.log(`Property ${property.title} migration failed:`, error);
                }
            }

            // Migrate payments
            for (const payment of payments) {
                try {
                    await window.dbAPI.initializePayment({
                        user_id: payment.user_id,
                        property_id: payment.property_id,
                        amount: payment.amount,
                        currency: payment.currency || 'XOF',
                        payment_type: payment.payment_type || 'listing_fee',
                        customer_phone: payment.customer_phone || null,
                        description: payment.description || ''
                    });
                } catch (error) {
                    console.log(`Payment ${payment.payment_id} migration failed:`, error);
                }
            }

            console.log('Data migration completed');
            return true;
        } catch (error) {
            console.error('Migration failed:', error);
            return false;
        }
    }

    static getPropertyTypeId(type) {
        const typeMap = {
            'house': 1,
            'apartment': 2,
            'villa': 3
        };
        return typeMap[type] || 1;
    }

    static getLocationId(location) {
        // This would need to be implemented based on your location data
        return 1; // Default to first location
    }

    static extractBedrooms(features) {
        const match = features.match(/(\d+)\s*Beds?/i);
        return match ? parseInt(match[1]) : null;
    }

    static extractBathrooms(features) {
        const match = features.match(/(\d+(?:\.\d+)?)\s*Baths?/i);
        return match ? parseFloat(match[1]) : null;
    }

    static extractArea(features) {
        const match = features.match(/(\d+(?:,\d+)?)\s*sqft/i);
        return match ? parseFloat(match[1].replace(',', '')) : null;
    }
}

// Export for use in other files
window.DataMigration = DataMigration; 
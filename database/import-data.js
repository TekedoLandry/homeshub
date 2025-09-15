// Database Import Utility
// This file helps import the initial data into localStorage

class DatabaseImporter {
    constructor() {
        this.data = null;
    }

    // Load data from JSON file
    async loadData() {
        try {
            const response = await fetch('./database/initial-data.json');
            this.data = await response.json();
            return this.data;
        } catch (error) {
            console.error('Error loading database file:', error);
            throw error;
        }
    }

    // Import data into localStorage
    importData() {
        if (!this.data) {
            throw new Error('No data loaded. Call loadData() first.');
        }

        // Import users
        if (this.data.users) {
            localStorage.setItem('users', JSON.stringify(this.data.users));
            console.log(`✅ Imported ${this.data.users.length} users`);
        }

        // Import properties
        if (this.data.properties) {
            localStorage.setItem('properties', JSON.stringify(this.data.properties));
            console.log(`✅ Imported ${this.data.properties.length} properties`);
        }

        // Import system settings
        if (this.data.system_settings) {
            localStorage.setItem('system_settings', JSON.stringify(this.data.system_settings));
            console.log('✅ Imported system settings');
        }

        // Import property types
        if (this.data.property_types) {
            localStorage.setItem('property_types', JSON.stringify(this.data.property_types));
            console.log('✅ Imported property types');
        }

        // Import locations
        if (this.data.locations) {
            localStorage.setItem('locations', JSON.stringify(this.data.locations));
            console.log('✅ Imported locations');
        }

        // Import amenities
        if (this.data.amenities) {
            localStorage.setItem('amenities', JSON.stringify(this.data.amenities));
            console.log('✅ Imported amenities');
        }

        console.log('🎉 Database import completed successfully!');
        return true;
    }

    // Clear all data from localStorage
    clearData() {
        localStorage.removeItem('users');
        localStorage.removeItem('properties');
        localStorage.removeItem('system_settings');
        localStorage.removeItem('property_types');
        localStorage.removeItem('locations');
        localStorage.removeItem('amenities');
        localStorage.removeItem('currentUser');
        console.log('🗑️ All data cleared from localStorage');
    }

    // Check if data exists
    checkData() {
        const users = localStorage.getItem('users');
        const properties = localStorage.getItem('properties');
        
        if (users && properties) {
            const userCount = JSON.parse(users).length;
            const propertyCount = JSON.parse(properties).length;
            console.log(`📊 Current data: ${userCount} users, ${propertyCount} properties`);
            return true;
        } else {
            console.log('❌ No data found in localStorage');
            return false;
        }
    }

    // Reset to initial state
    async resetToInitial() {
        console.log('🔄 Resetting to initial state...');
        this.clearData();
        await this.loadData();
        this.importData();
        console.log('✅ Reset completed!');
    }
}

// Global importer instance
window.databaseImporter = new DatabaseImporter();

// Auto-import function (can be called from console)
async function importDatabase() {
    try {
        await window.databaseImporter.loadData();
        window.databaseImporter.importData();
        alert('Database imported successfully! Please refresh the page.');
    } catch (error) {
        console.error('Import failed:', error);
        alert('Import failed. Please check the console for details.');
    }
}

// Auto-import function with reset
async function resetDatabase() {
    try {
        await window.databaseImporter.resetToInitial();
        alert('Database reset successfully! Please refresh the page.');
    } catch (error) {
        console.error('Reset failed:', error);
        alert('Reset failed. Please check the console for details.');
    }
}

// Check data function
function checkDatabase() {
    window.databaseImporter.checkData();
}

// Console helpers
console.log(`
📋 Database Import Utility Available:

Commands you can run in the console:

• importDatabase()     - Import the database file
• resetDatabase()      - Reset to initial state
• checkDatabase()      - Check current data status
• window.databaseImporter.clearData() - Clear all data

To import the database:
1. Open the browser console (F12)
2. Run: importDatabase()
3. Refresh the page
`);

// Auto-check on load
document.addEventListener('DOMContentLoaded', () => {
    console.log('🔍 Checking database status...');
    checkDatabase();
}); 
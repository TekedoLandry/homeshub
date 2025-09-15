import React from "react";

function App() {
  return (
    <div style={{ fontFamily: "Arial, sans-serif", padding: "20px" }}>
      <header style={{ textAlign: "center", marginBottom: "40px" }}>
        <h1 style={{ color: "#2c3e50" }}>🏠 EzyFind Real Estate</h1>
        <p style={{ color: "#555" }}>
          Find verified property listings across Cameroon
        </p>
      </header>

      {/* Search Section */}
      <section style={{ marginBottom: "30px", textAlign: "center" }}>
        <input
          type="text"
          placeholder="Enter location..."
          style={{
            padding: "10px",
            width: "300px",
            border: "1px solid #ccc",
            borderRadius: "5px",
            marginRight: "10px",
          }}
        />
        <button
          style={{
            padding: "10px 15px",
            backgroundColor: "#3498db",
            color: "white",
            border: "none",
            borderRadius: "5px",
          }}
        >
          Search
        </button>
      </section>

      {/* Example Properties */}
      <section>
        <h2 style={{ color: "#2c3e50" }}>Featured Listings</h2>
        <div
          style={{
            display: "grid",
            gridTemplateColumns: "repeat(3, 1fr)",
            gap: "20px",
            marginTop: "20px",
          }}
        >
          {/* Property Card */}
          <div
            style={{
              border: "1px solid #ddd",
              borderRadius: "10px",
              padding: "15px",
              boxShadow: "0 2px 5px rgba(0,0,0,0.1)",
            }}
          >
            <img
              src="https://via.placeholder.com/300x200"
              alt="Property"
              style={{ width: "100%", borderRadius: "8px" }}
            />
            <h3>2-Bedroom Apartment</h3>
            <p>Location: Yaoundé</p>
            <p>Price: 120,000 FCFA/month</p>
            <button
              style={{
                padding: "8px 12px",
                backgroundColor: "#27ae60",
                color: "white",
                border: "none",
                borderRadius: "5px",
                marginTop: "10px",
              }}
            >
              Contact Owner
            </button>
          </div>

          {/* Repeat for more properties */}
          <div
            style={{
              border: "1px solid #ddd",
              borderRadius: "10px",
              padding: "15px",
              boxShadow: "0 2px 5px rgba(0,0,0,0.1)",
            }}
          >
            <img
              src="https://via.placeholder.com/300x200"
              alt="Property"
              style={{ width: "100%", borderRadius: "8px" }}
            />
            <h3>3-Bedroom Duplex</h3>
            <p>Location: Douala</p>
            <p>Price: 250,000 FCFA/month</p>
            <button
              style={{
                padding: "8px 12px",
                backgroundColor: "#27ae60",
                color: "white",
                border: "none",
                borderRadius: "5px",
                marginTop: "10px",
              }}
            >
              Contact Owner
            </button>
          </div>

          <div
            style={{
              border: "1px solid #ddd",
              borderRadius: "10px",
              padding: "15px",
              boxShadow: "0 2px 5px rgba(0,0,0,0.1)",
            }}
          >
            <img
              src="https://via.placeholder.com/300x200"
              alt="Property"
              style={{ width: "100%", borderRadius: "8px" }}
            />
            <h3>Studio Apartment</h3>
            <p>Location: Buea</p>
            <p>Price: 60,000 FCFA/month</p>
            <button
              style={{
                padding: "8px 12px",
                backgroundColor: "#27ae60",
                color: "white",
                border: "none",
                borderRadius: "5px",
                marginTop: "10px",
              }}
            >
              Contact Owner
            </button>
          </div>
        </div>
      </section>
    </div>
  );
}

export default App;

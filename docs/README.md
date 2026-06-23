# Findoraa CRM - Enterprise Multi-Tenant Real Estate Platform

Findoraa CRM is a premium SaaS solution designed for real estate agencies. It provides a secure, multi-tenant environment for managing property portfolios, sales units, agents, and clients.

## 🌟 Key Features

- **Enterprise Multi-Tenancy**: Complete data isolation between different agencies using a robust `company_id` architecture.
- **Premium UI/UX**: A modern, gold-themed interface that supports both Dark and Light modes globally.
- **Secure Authentication**:
  - Secure Login with SHA-256 password hashing.
  - **Remember Me**: Persistent, token-based login for a seamless user experience.
  - Session hijacking and fixation prevention.
- **Inventory Management**:
  - Detailed Project tracking.
  - Granular Unit management (Apartments, Villas, Shops, etc.).
  - Real-time status tracking (Available, Pending, Sold).
- **Media Management**: Secure file upload system for property images with automated fallback mechanisms.
- **Advanced Dashboard**: High-performance KPI engine that provides real-time insights into agency performance.
- **Security**: Full CSRF protection and Prepared Statements (PDO) to prevent SQL injection.

## 🚀 Quick Start

### Prerequisites
- PHP 8.x
- MySQL 8.x
- Web Server (Apache/Nginx)

### Installation
1. Clone the repository to your web root.
2. Configure your database settings in `.env`.
3. Import the initial schema:
   ```bash
   mysql -u user -p database < db/schema.sql
   ```
4. Ensure the `uploads/` directory is writable:
   ```bash
   chmod -R 775 uploads/
   ```

## 📂 Documentation

For detailed information, please refer to the following documents in the `/docs` directory:

- [**Architecture Diagram**](ARCHITECTURE_DIAGRAM.md): Learn about the multi-tenant isolation and data flow.
- [**API Documentation**](API_DOCUMENTATION.md): Complete reference for all backend endpoints.
- [**Backend Implementation**](BACKEND_IMPLEMENTATION.md): Details on the security logic and core modules.
- [**Verification Report**](file:///d:/xampp/htdocs/Findoraa-crm/VERIFICATION_REPORT.txt): Final QA sign-off for the project features.

## 🛠 Tech Stack

- **Backend**: PHP (PDO), MySQL
- **Frontend**: Vanilla JS, HTML5, CSS3 (Modern Variables)
- **Security**: SHA-256, Bcrypt, CSRF-Tokens
- **Design**: Premium Gold Theme (#D4AF37)

---

Developed as a Final Project - May 2026.
Licensed under Enterprise Commercial License.

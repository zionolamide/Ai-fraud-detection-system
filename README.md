# AI-Powered E-commerce and Fraud Detection System

## Overview

This project is an integrated e-commerce platform with AI-powered fraud detection capabilities. It combines traditional e-commerce functionality with advanced security features to provide a safe and seamless shopping experience. The system uses artificial intelligence to detect and prevent three primary types of fraud:

1. **Credit Card Fraud** - Detecting suspicious payment transactions
2. **Account Takeover Fraud** - Identifying unauthorized account access
3. **Return Fraud** - Analyzing suspicious product return patterns

**Note:** This is a demonstration project where users receive and transact with demo money, not real currency. The banking and e-commerce interfaces simulate real-world scenarios for educational and testing purposes.

## Current Project Status

✅ **Database Schema**: Complete with comprehensive tables for users, products, transactions, banking, and fraud detection
✅ **AI Service**: Python-based fraud detection service structure in place
✅ **Frontend Assets**: CSS, JavaScript, and image assets available
✅ **E-commerce UI**: Basic product browsing interface implemented
✅ **Admin Panel**: Dashboard structure created

## Features

### E-commerce Platform
- User registration and authentication
- Product browsing and searching
- Shopping cart management
- Order processing and history
- Virtual banking system with demo money transactions
- Credit card management (users can add and manage credit cards)

### Fraud Detection System
- Real-time transaction monitoring with AI-powered analysis
- Device fingerprinting and anomaly detection
- Behavioral analysis using machine learning algorithms
- Risk scoring with explainable AI factors
- Automated alerts for suspicious activities

#### AI Fraud Detection Types
- **Credit Card Fraud Detection**: Analyzes transaction patterns, amounts, locations, and user behavior to identify potentially fraudulent payments
- **Account Takeover Prevention**: Monitors login attempts, device changes, and user behavior patterns to detect unauthorized access
- **Return Fraud Analysis**: Evaluates product return requests using NLP on reason texts, user history, and product information to identify suspicious return patterns

## Project Roadmap - To-Do List

### Unified E-commerce and Banking System TODO List

#### Phase 1: Design Integration
- [ ] Modify the banking interface to match the e-commerce design using `unified_design.css`
- [ ] Ensure consistent navigation between e-commerce and banking sections
- [ ] Create a unified header/navbar that works for both modules
- [ ] Implement consistent color schemes and styling elements

#### Phase 2: Functionality Integration
- [ ] Integrate banking features directly into the e-commerce dashboard
- [ ] Create a "Wallet" or "Account Balance" section on the main dashboard
- [ ] Implement a "Fund Account" feature using dummy money
- [ ] Add payment methods management to user profile
- [ ] Ensure checkout process uses the integrated banking system

#### Phase 3: File Cleanup and Organization
- [ ] Remove redundant files that are no longer needed
- [ ] Consolidate CSS files into a single unified design system
- [ ] Merge JavaScript functionality where appropriate
- [ ] Remove duplicate API endpoints

#### Phase 4: Database Integration
- [ ] Verify that all database connections work seamlessly
- [ ] Ensure user data is consistent across both modules
- [ ] Test virtual bank account integration with e-commerce transactions
- [ ] Validate that all financial transactions are properly recorded

#### Phase 5: AI Fraud Detection Integration
- [ ] Ensure AI fraud detection works across both e-commerce and banking transactions
- [ ] Implement consistent risk scoring for all financial activities
- [ ] Add fraud alerts to user dashboard
- [ ] Test behavioral analysis for both shopping and banking activities

#### Phase 6: User Experience Enhancements
- [ ] Create a seamless flow from product selection to payment
- [ ] Implement account funding directly from the checkout process
- [ ] Add transaction history to user profile
- [ ] Ensure all user interactions are intuitive and consistent

#### Phase 7: Testing
- [ ] Conduct thorough testing of the unified system:
  - User authentication and session management
  - E-commerce functionalities (product browsing, cart management, checkout)
  - Banking functionalities (funding account, viewing transactions)
  - AI fraud detection across all modules
  - Responsive design on different devices
  - Edge cases and error handling

#### Phase 8: Documentation Update
- [ ] Update README to reflect the unified system
- [ ] Document the new integrated workflow
- [ ] Update any API documentation if needed

#### Phase 9: Final Deployment Preparation
- [ ] Ensure all features are functional and tested
- [ ] Optimize performance
- [ ] Prepare deployment package

## Quick Start

1. **Database Setup**:
   ```bash
   mysql -u root -p < db/ecommerce_database.sql
   ```

2. **AI Service Setup**:
   ```bash
   cd ai_service
   pip install -r requirements.txt
   uvicorn main:app --host 127.0.0.1 --port 8000
   ```

3. **Start PHP Server**:
   ```bash
   # Using XAMPP or similar
   # Access via http://localhost/index.html
   ```

4. **Access Points**:
   - Main Platform: `http://localhost/index.html`
   - E-commerce UI: `http://localhost/ecommerce/index.html`
   - Admin Dashboard: `http://localhost/admin/dashboard.php`

## Technology Stack

- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Backend**: PHP 7.4+
- **Database**: MySQL 8.0+
- **AI Services**: Python 3.8+, FastAPI, Scikit-learn, TensorFlow/PyTorch
- **Additional**: XAMPP, Composer (if needed)

## Project Structure

```
├── admin/                  # Admin dashboard and management
├── ai_service/             # Python-based AI fraud detection service
├── api/                    # PHP API endpoints
│   ├── db.php              # Database connection and functions
│   ├── login.php           # Authentication endpoints
│   ├── transaction.php     # Transaction processing
│   └── return.php          # Return fraud analysis
├── assets/                 # Static assets
│   ├── css/                # Stylesheets
│   └── js/                 # JavaScript files
├── db/                     # Database schema and migrations
│   └── ecommerce_database.sql # Complete database schema
├── ecommerce/              # E-commerce frontend
│   ├── assets/             # E-commerce specific assets
│   ├── api/                # Product API endpoints
│   └── index.php           # Main e-commerce page
├── js/                     # Application JavaScript
│   ├── api.js              # API communication
│   ├── auth.js             # Authentication
│   ├── banking.js          # Virtual banking
│   ├── cart.js             # Shopping cart
│   └── products.js         # Product management
├── styles/                 # Main stylesheets
│   └── main.css            # Global styles
└── index.php               # Main application entry point
```

## Next Steps

1. **Immediate Priority**: Complete user authentication system
2. **Secondary**: Implement shopping cart and checkout functionality
3. **Tertiary**: Develop virtual banking transaction system
4. **AI Integration**: Start with credit card fraud detection model

## Support

For issues or questions, please check the existing documentation or create an issue in the project repository.
# Ai-fraud-detection-system

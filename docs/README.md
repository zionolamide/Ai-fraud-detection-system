# 📚 FraudGuard AI Documentation

## 🚀 Quick Start

### Prerequisites
- PHP 7.4+
- MySQL 8.0+
- Python 3.8+ (for AI service)
- Composer (PHP dependency manager)
- Node.js & npm (for frontend assets)

### Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd ai-fraud-detection-system
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Environment setup**
   ```bash
   cp .env.example .env
   # Edit .env with your database credentials
   ```

4. **Database setup**
   ```bash
   # Import the database schema
   mysql -u root -p ai_fraud < db/schema.sql

   # Run migrations if any
   php scripts/apply_migration.php
   ```

5. **Start the AI service**
   ```bash
   cd ai_service
   pip install -r requirements.txt
   python flask_app.py
   ```

6. **Start the web server**
   ```bash
   # Using PHP built-in server
   cd public
   php -S localhost:8000
   ```

## 📁 Project Structure

```
Ai-fraud-detection-system/
├── 📁 config/              # Configuration files
│   ├── database.php       # Database connection
│   ├── app.php           # Application settings
│   └── security.php      # Security configuration
├── 📁 scripts/            # Utility scripts
│   ├── populate_fraud_data.php
│   └── apply_migration.php
├── 📁 tests/              # Test files
├── 📁 docs/               # Documentation
├── 📁 api/                # API endpoints
├── 📁 ecommerce/          # Main application
├── 📁 ai_service/         # Python AI service
├── 📁 db/                 # Database files
├── 📁 assets/             # Static assets
├── 📁 public/             # Public web files
├── 📄 composer.json       # PHP dependencies
├── 📄 .env.example        # Environment template
└── 📄 README.md
```

## 🔧 Configuration

### Environment Variables
Copy `.env.example` to `.env` and configure:

```env
# Database
DB_HOST=127.0.0.1
DB_NAME=ai_fraud
DB_USER=root
DB_PASS=your_password

# AI Service
AI_SERVICE_URL=http://localhost:5000

# Security
ENCRYPTION_KEY=your-32-char-key
JWT_SECRET=your-jwt-secret
```

### Database Configuration
Located in `config/database.php`:
- PDO connection settings
- Connection pooling
- Error handling

## 🛡️ Security Features

- **CSRF Protection**: All forms protected with tokens
- **Rate Limiting**: API and login attempt limits
- **Password Hashing**: Argon2ID algorithm
- **Session Security**: Secure session management
- **Input Validation**: Comprehensive sanitization
- **Audit Logging**: Security event tracking

## 🤖 AI Service

The AI service provides fraud detection using machine learning:

### Endpoints
- `POST /score/transaction` - Score transactions
- `POST /score/login` - Score login attempts
- `POST /score/return` - Score return requests

### Features
- Enhanced linear models with sigmoid activation
- Real-time scoring
- Risk factor analysis
- Action recommendations

## 📊 Admin Panel

Access the admin panel at `/ecommerce/admin/dashboard.php`

### Features
- Fraud analytics dashboard
- User management
- Order monitoring
- Alert management
- System status monitoring

## 🧪 Testing

Run tests using PHPUnit:
```bash
composer test
```

### Test Structure
- Unit tests in `tests/`
- API endpoint tests
- Integration tests

## 🚀 Deployment

### Production Setup
1. Set `APP_ENV=production` in `.env`
2. Enable HTTPS
3. Configure proper database credentials
4. Set secure file permissions
5. Enable caching

### Docker Deployment
```bash
docker-compose up -d
```

## 📞 Support

For support and questions:
- Check the documentation in `docs/`
- Review configuration files in `config/`
- Check logs in `logs/` directory

## 📝 License

This project is licensed under the MIT License.

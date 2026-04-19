# Africa Crypto Payment Gateway

A comprehensive crypto payment gateway solution for African businesses, supporting Bitcoin (BTC), Ethereum (ETH), and USDT payments with instant conversion to West African currencies.

## Features

### Core Features
- **Accept Crypto Payments**: Support for Bitcoin, Ethereum, and USDT
- **Payment Link Generation**: Create shareable payment links instantly
- **Merchant Dashboard**: Complete dashboard with analytics and insights
- **Transaction Tracking**: Real-time transaction monitoring and management
- **West African Currency Support**: Convert to 15+ West African currencies
- **Beautiful UI**: Modern, responsive design with Bootstrap 5 and animations

### Advanced Features
- **Exchange Rate Management**: Real-time crypto-to-fiat exchange rates
- **Webhook Integration**: Automated payment notifications
- **API Keys**: RESTful API for developers
- **Multi-currency Support**: NGN, GHS, XOF, and more
- **Mobile Responsive**: Works perfectly on all devices
- **Security Features**: SSL-ready, secure authentication, audit logging

## Installation

### Prerequisites
- PHP 8.0 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- SSL certificate (recommended for production)

### Setup Instructions

1. **Database Setup**
   ```bash
   # Import the database schema
   mysql -u username -p database_name < database.sql
   ```

2. **Configuration**
   ```bash
   # Update database credentials
   cp config/database.php config/database.php
   # Edit the database connection details
   ```

3. **Web Server Configuration**
   ```apache
   # Apache .htaccess example
   <IfModule mod_rewrite.c>
       RewriteEngine On
       RewriteCond %{REQUEST_FILENAME} !-f
       RewriteCond %{REQUEST_FILENAME} !-d
       RewriteRule ^pay/(.*)$ pay.php?id=$1 [L,QSA]
   </IfModule>
   ```

4. **File Permissions**
   ```bash
   chmod 755 -R /path/to/project
   chown www-data:www-data -R /path/to/project
   ```

## Project Structure

```
africa-crypto-payment/
|-- config/
|   |-- database.php          # Database configuration
|-- database.sql             # Database schema
|-- index.php                # Landing page
|-- login.php                # User login
|-- register.php             # User registration
|-- dashboard.php            # Merchant dashboard
|-- create-payment-link.php  # Payment link creation
|-- pay.php                  # Payment processing page
|-- payment-links.php        # Payment links management
|-- transactions.php          # Transaction tracking
|-- currency-exchange.php    # Exchange rate management
|-- logout.php               # User logout
|-- README.md                # This file
```

## Supported Countries & Currencies

### West African Countries
- Nigeria (NGN) - Nigerian Naira
- Ghana (GHS) - Ghanaian Cedi
- Senegal (XOF) - West African CFA Franc
- Ivory Coast (XOF) - West African CFA Franc
- Mali (XOF) - West African CFA Franc
- Burkina Faso (XOF) - West African CFA Franc
- Niger (XOF) - West African CFA Franc
- Togo (XOF) - West African CFA Franc
- Benin (XOF) - West African CFA Franc
- Guinea (GNF) - Guinean Franc
- Sierra Leone (SLL) - Sierra Leonean Leone
- Liberia (LRD) - Liberian Dollar
- Gambia (GMD) - Gambian Dalasi
- Cape Verde (CVE) - Cape Verdean Escudo

### Supported Cryptocurrencies
- **Bitcoin (BTC)** - The original cryptocurrency
- **Ethereum (ETH)** - Smart contract platform
- **USDT (Tether)** - USD-pegged stablecoin

## API Documentation

### Authentication
All API requests require authentication using API keys generated from the dashboard.

### Endpoints

#### Create Payment Link
```http
POST /api/v1/payment-links
Content-Type: application/json
Authorization: Bearer YOUR_API_KEY

{
  "title": "Product Purchase",
  "amount": 100.00,
  "currency": "USD",
  "accepted_cryptos": ["BTC", "ETH", "USDT"],
  "callback_url": "https://your-site.com/webhook"
}
```

#### Get Transaction Status
```http
GET /api/v1/transactions/{transaction_id}
Authorization: Bearer YOUR_API_KEY
```

#### Webhook Format
```json
{
  "event": "payment.completed",
  "transaction_id": "TXN_1234567890",
  "amount": 100.00,
  "currency": "USD",
  "crypto_type": "BTC",
  "crypto_amount": 0.00223456,
  "status": "completed"
}
```

## Security Features

### Authentication & Authorization
- Secure password hashing (bcrypt)
- Session management with "Remember Me" functionality
- API key authentication for developer access
- Role-based access control

### Data Protection
- SQL injection prevention with prepared statements
- XSS protection with output escaping
- CSRF protection on all forms
- Input validation and sanitization

### Audit & Monitoring
- Comprehensive audit logging
- IP address tracking
- User agent logging
- Failed login attempt monitoring

## Payment Flow

1. **Customer Initiates Payment**
   - Customer clicks payment link or visits payment page
   - System displays payment options and QR codes

2. **Crypto Transfer**
   - Customer sends crypto to generated address
   - Blockchain transaction is initiated

3. **Confirmation**
   - System monitors blockchain for confirmations
   - Payment status updates in real-time

4. **Completion**
   - Once required confirmations are reached
   - Funds are converted to local currency
   - Merchant receives notification

## Exchange Rate Management

The system supports real-time exchange rate updates for all supported cryptocurrencies and fiat currencies. Rates can be:

- **Manual Entry**: Set rates directly through the admin panel
- **API Integration**: Import rates from external exchanges
- **Auto-Update**: Scheduled rate updates (cron job recommended)

## Webhook Integration

Configure webhooks to receive real-time payment notifications:

### Supported Events
- `payment.initiated` - Payment link created
- `payment.pending` - Crypto transfer detected
- `payment.completed` - Payment confirmed
- `payment.failed` - Payment failed or expired

### Webhook Security
- HMAC signature verification
- Retry mechanism for failed deliveries
- Event logging and monitoring

## Mobile App Support

The platform is fully responsive and works seamlessly on:
- iOS devices (iPhone, iPad)
- Android devices (phones, tablets)
- Progressive Web App (PWA) capabilities

## Performance Optimization

### Database Optimization
- Indexed tables for fast queries
- Optimized SQL queries
- Connection pooling

### Caching
- Session caching
- Exchange rate caching
- Static asset optimization

### CDN Integration
- Asset delivery acceleration
- Global content distribution
- Reduced latency

## Compliance & Regulations

### AML/KYC Compliance
- Transaction monitoring
- Suspicious activity detection
- Reporting capabilities

### Data Privacy
- GDPR compliance ready
- Data retention policies
- User data protection

## Support & Maintenance

### Monitoring
- System health monitoring
- Performance metrics
- Error tracking

### Backup Strategy
- Automated database backups
- Configuration backups
- Disaster recovery planning

## Future Enhancements

### Planned Features
- Mobile app (iOS/Android)
- Additional cryptocurrencies
- Advanced analytics dashboard
- Multi-language support
- Advanced fraud detection

### Integration Opportunities
- Banking partnerships
- Mobile money integration
- E-commerce platform plugins
- Accounting software integration

## Contributing

We welcome contributions to improve the Africa Crypto Payment Gateway. Please follow our contribution guidelines:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This project is licensed under the MIT License. See the LICENSE file for details.

## Support

For support and inquiries:
- Email: support@africacryptopayment.com
- Documentation: docs.africacryptopayment.com
- Community: community.africacryptopayment.com

## Changelog

### Version 1.0.0
- Initial release
- Core payment processing functionality
- West African currency support
- Merchant dashboard
- API endpoints
- Webhook integration

---

**Africa Crypto Payment Gateway** - Empowering African businesses with seamless crypto payments.

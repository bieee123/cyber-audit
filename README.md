# AI-Assisted Cybersecurity Risk Assessment & Security Audit Platform

A comprehensive web-based platform for conducting cybersecurity risk assessments and security audits following ISO/IEC 27001 standards.

## Project Overview

This platform simulates the work of a junior cybersecurity auditor by integrating:
- **Risk Assessment** - Identify and analyze security risks
- **Security Audit** - Verify control implementation
- **Evidence Collection** - Document audit findings
- **Compliance Measurement** - Calculate compliance percentages
- **AI Consultation** - Get AI-powered insights and recommendations
- **Report Generation** - Export professional audit reports

## Technical Stack

| Component | Technology |
|-----------|------------|
| Frontend | HTML, Tailwind CSS, JavaScript |
| Backend | PHP 8+ |
| Database | MySQL |
| AI Integration | OpenAI API |
| PDF Generation | Browser Print/Export |

## Features by Module

### Module 1: User & Role Management
- Secure login system with password hashing (bcrypt)
- Role-based access control (Admin, Auditor, Auditee)
- Session management with timeout
- CSRF protection

### Module 2: Organization Profile
- Organization registration with business details
- Automatic exposure level calculation based on:
  - System type (Web/Mobile/Internal/Cloud/Hybrid)
  - Number of employees
  - Business sector sensitivity

### Module 3: Asset Inventory
- Asset registration with ownership and location
- CIA triad classification (Confidentiality, Integrity, Availability)
- Automatic criticality score calculation
- Asset-vulnerability mapping

### Module 4: Threat & Vulnerability Identification
- Pre-populated OWASP-based vulnerabilities:
  - Injection attacks (SQL, Command, LDAP)
  - Broken Authentication
  - Sensitive Data Exposure
  - Access Control Failures
  - Security Misconfiguration
  - Cross-Site Attacks (XSS, CSRF)
  - Logging & Monitoring Failures
  - Dependency Issues
- Automatic risk scoring (Likelihood × Impact)

### Module 5: Risk Assessment Engine
- Risk matrix visualization
- Risk level classification (Low/Medium/High/Critical)
- Risk aggregation by category
- Top priority risks dashboard

### Module 6: Control Audit Checklist
- ISO 27001 Annex A controls:
  - A.5: Information Security Policies
  - A.6: Organization of Information Security
  - A.9: Access Control
  - A.12: Operations Security
  - A.16: Incident Management
- Compliance status tracking (Compliant/Partially Compliant/Non-Compliant/Not Applicable)

### Module 7: Audit Evidence Collection
- File upload for screenshots, documents, configurations
- Evidence linking to specific controls
- File type and size validation
- Secure file storage

### Module 8: Compliance Scoring
- Automatic compliance percentage calculation
- Formula: `(Compliant Controls ÷ Applicable Controls) × 100`
- Result interpretation:
  - ≥85%: Compliant
  - 60-84%: Needs Improvement
  - <60%: Non-Compliant

### Module 9: Audit Findings Generator
- Auto-generation from non-compliant controls
- Auto-generation from critical/high risks
- Manual finding creation
- Severity-based prioritization
- Status tracking (Open/In Progress/Resolved/Accepted)

### Module 10: AI Auditor Assistant
- Vulnerability explanation in non-technical language
- Executive summary generation
- Audit conclusion generation
- Mitigation recommendations
- OpenAI API integration

### Module 11: Report Generator
- Comprehensive audit report export
- Includes:
  - Executive Summary
  - Audit Scope & Methodology
  - Compliance Summary
  - Detailed Findings
  - Final Audit Opinion
- Print-friendly format

## Installation

### Prerequisites
- PHP 8.0 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Composer (optional, for dependencies)

### Database Setup

1. Create the database and import the schema:
```bash
mysql -u root -p < config/database.sql
```

2. Update database credentials in `config/database.php`:
```php
return [
    'host' => 'localhost',
    'database' => 'cybersecurity_audit',
    'username' => 'your_username',
    'password' => 'your_password',
    // ...
];
```

### Configuration

1. Set the base URL in `config/app.php`:
```php
'base_url' => 'http://localhost/mini-project',
```

2. (Optional) Configure OpenAI API key for AI features:
```bash
export OPENAI_API_KEY='your-api-key-here'
```

Or set in `config/app.php`:
```php
'ai_api_key' => 'your-api-key-here',
```

### File Permissions

Ensure the uploads directory is writable:
```bash
chmod 755 assets/uploads
```

## Usage

### Default Login
- **Username:** `admin`
- **Password:** `Admin@123`

### Workflow

1. **Create Organization** - Add the organization to audit
2. **Register Assets** - Add information assets to the organization
3. **Identify Vulnerabilities** - Map vulnerabilities to assets
4. **Create Audit Session** - Start a new audit engagement
5. **Assess Controls** - Evaluate ISO 27001 controls
6. **Upload Evidence** - Attach supporting documentation
7. **Review Findings** - Generate and review audit findings
8. **AI Assistance** - Get AI-powered insights (if configured)
9. **Generate Report** - Export the final audit report

## Project Structure

```
mini-project/
├── config/
│   ├── app.php           # Application configuration
│   └── database.php      # Database configuration
├── includes/
│   ├── auth.php          # Authentication helpers
│   ├── db.php            # Database connection
│   ├── helpers.php       # Utility functions
│   ├── header.php        # Common header template
│   └── footer.php        # Common footer template
├── modules/
│   ├── auth/             # Login/logout
│   ├── users/            # User management (Admin)
│   ├── organizations/    # Organization management
│   ├── assets/           # Asset inventory
│   ├── risks/            # Risk assessment
│   ├── audits/           # Audit sessions
│   ├── findings/         # Audit findings
│   ├── reports/          # Report generation
│   └── ai/               # AI assistant
├── assets/
│   ├── css/              # Stylesheets
│   ├── js/               # JavaScript files
│   └── uploads/          # Uploaded evidence files
├── index.php             # Dashboard
└── README.md             # This file
```

## Database Tables

| Table | Description |
|-------|-------------|
| users | User accounts and roles |
| organizations | Organization profiles |
| organization_users | User-organization relationships |
| assets | Information assets |
| vulnerabilities | OWASP vulnerability database |
| asset_vulnerabilities | Asset-vulnerability mappings |
| audit_sessions | Audit engagement records |
| audit_controls | ISO 27001 control definitions |
| audit_results | Control assessment results |
| audit_evidence | Uploaded evidence files |
| findings | Audit findings |
| ai_logs | AI interaction logs |
| audit_reports | Generated reports |

## Security Features

- Password hashing with bcrypt
- CSRF token protection
- SQL injection prevention (prepared statements)
- XSS prevention (output escaping)
- Session timeout
- Role-based access control
- File upload validation

## Compliance Framework

The platform follows **ISO/IEC 27001:2013** Annex A controls:

| Domain | Controls |
|--------|----------|
| A.5 | Information Security Policies |
| A.6 | Organization of Information Security |
| A.9 | Access Control |
| A.12 | Operations Security |
| A.16 | Information Security Incident Management |

## Risk Calculation

**Risk Score = Likelihood × Impact**

| Score | Level |
|-------|-------|
| 1-3 | Low |
| 4-6 | Medium |
| 7-9 | High |
| 10+ | Critical |

## Audit Opinion Logic

| Condition | Opinion |
|-----------|---------|
| Compliance ≥85% AND no Critical/High Risks | **SECURE** |
| Compliance 60-84% | **ACCEPTABLE RISK** |
| Compliance <60% OR Critical/High Risks exist | **NEEDS IMMEDIATE ACTION** |

## License

This project is created for educational purposes (SRM & Audit 2026).

## Author

**Gabrielle Briliant Lintong**  
Course: SRM & Audit 2026

---

*For support or questions, please contact the course instructor.*

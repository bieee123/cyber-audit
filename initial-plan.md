# AI-Assisted Cybersecurity Risk Assessment & Security Audit Platform
## Initial Project Plan
Author: Gabrielle Briliant Lintong  
Course: SRM & Audit 2026  

---

# 1. Project Overview

This project is a web-based AI-Assisted Cybersecurity Risk Assessment & Security Audit Platform that simulates the work of a junior cybersecurity auditor.

The system integrates:

- Risk Assessment (identify and analyze risks)
- Security Audit (verify control implementation)
- Evidence Collection
- Compliance Measurement
- AI Consultation
- Audit Report Generation

The platform follows a structured Governance, Risk, and Compliance (GRC) workflow.

---

# 2. Selected Framework

## Framework Chosen:
ISO/IEC 27001 – Information Security Management System (ISMS)

This system follows the ISO/IEC 27001 audit workflow and uses selected Annex A control domains as audit checklist references.

## Audit Structure Based on ISO 27001 Annex A

The system will implement audit checklist categories based on:

- A.5 – Information Security Policies
- A.6 – Organization of Information Security
- A.9 – Access Control
- A.12 – Operations Security
- A.16 – Information Security Incident Management

Each audit session evaluates compliance against these control areas.

---

# 3. System Architecture Overview

The platform consists of five major components:

1. User & Role Management
2. Risk Assessment Engine
3. Security Audit Module
4. AI Assistant Module
5. Report Generation Module

Architecture Flow:

User → Web Interface → PHP Backend → MySQL Database → AI API → Report Generator

---

# 4. System Modules

--------------------------------------
MODULE 1 — User & Role Management
--------------------------------------

Roles:
- Admin
- Auditor
- Auditee (Organization Staff)

Functions:
- Secure login system
- Role-based access control
- Audit session assignment
- Password hashing

--------------------------------------
MODULE 2 — Organization Profile
--------------------------------------

Input fields:
- Organization Name
- Business Sector
- Number of Employees
- System Type (Web / Mobile / Internal / Cloud)

System automatically determines:
- Exposure Level (Low / Medium / High)

--------------------------------------
MODULE 3 — Asset Inventory
--------------------------------------

Each organization registers assets:

Fields:
- Asset Name
- Owner
- Location
- Asset Type (Application / Server / Data)
- CIA Value (High / Medium / Low)

System calculates:
Asset Criticality Score

Example Logic:
High CIA = 3
Medium CIA = 2
Low CIA = 1

--------------------------------------
MODULE 4 — Threat & Vulnerability Identification (OWASP-Based)
--------------------------------------

Pre-populated OWASP-based vulnerabilities include:

Injection:
- SQL Injection
- Command Injection
- LDAP Injection

Broken Authentication:
- Weak Password Policy
- No Account Lockout
- Session Hijacking

Sensitive Data Exposure:
- No HTTPS/TLS
- Weak Encryption
- Exposed Database Backup

Access Control Failures:
- IDOR
- Privilege Escalation

Security Misconfiguration:
- Default Credentials
- Directory Listing Enabled
- Exposed Admin Panel
- Open Unnecessary Ports

Cross-Site Attacks:
- XSS
- CSRF

Logging & Monitoring Failure:
- No Audit Logs

Dependency Issues:
- Outdated Server Software

--------------------------------------
Automatic Risk Mapping
--------------------------------------

When auditor selects a vulnerability:

Example:
If "Weak Password Policy" selected →

System automatically:
- Assigns Likelihood value
- Assigns Impact value
- Calculates Risk Score

AND

Auto-generates related audit control:
"Verify password policy enforces minimum 8 characters and complexity."

Risk Formula:
Risk = Likelihood × Impact

Risk Levels:
1–3 → Low
4–6 → Medium
7–9 → High
10+ → Critical

--------------------------------------
MODULE 5 — Risk Assessment Engine
--------------------------------------

System calculates:

- Risk Score
- Risk Level
- Risk Matrix Table (Low / Medium / High / Critical)

Output includes:
- Risk per asset
- Total critical risks
- Total high risks

--------------------------------------
SECURITY AUDIT MODULE
--------------------------------------

--------------------------------------
MODULE 6 — Control Audit Checklist
--------------------------------------

Checklist derived from ISO 27001 categories.

Auditor marks:
- Compliant
- Partially Compliant
- Non-Compliant
- Not Applicable

--------------------------------------
MODULE 7 — Audit Evidence Collection
--------------------------------------

System allows upload of:
- Screenshots
- Policy documents (PDF)
- Configuration exports
- Photos

Each evidence linked to:
- Specific control
- Specific audit session

--------------------------------------
MODULE 8 — Compliance Scoring
--------------------------------------

Compliance % formula:

Compliance % = (Number of Compliant Controls ÷ Total Applicable Controls) × 100

Result Interpretation:

≥ 85% → Compliant
60–84% → Needs Improvement
< 60% → Non-Compliant

--------------------------------------
MODULE 9 — Audit Findings Generator
--------------------------------------

System automatically generates findings when:

- Control = Non-Compliant
- Critical risk exists

Each finding contains:
- Issue
- Risk Description
- Affected Asset
- Recommendation
- Severity Level

--------------------------------------
MODULE 10 — AI Auditor Assistant
--------------------------------------

Selected AI Features:

Option B — AI Report Writer  
Option D — AI Vulnerability Explainer

AI Capabilities:

1. Explain vulnerabilities in non-technical language.
2. Generate Executive Summary.
3. Generate Final Audit Conclusion.
4. Provide mitigation recommendations.

AI will be integrated via API-based AI service.

--------------------------------------
MODULE 11 — Report Generator
--------------------------------------

System exports PDF report containing:

1. Executive Summary (AI-assisted)
2. Scope of Audit
3. Methodology (ISO 27001)
4. Asset Inventory
5. Risk Assessment Results
6. Compliance Percentage
7. Audit Findings
8. AI Recommendations
9. Final Audit Opinion

--------------------------------------
Final Audit Opinion Logic
--------------------------------------

IF Compliance ≥ 85% AND no Critical Risk → Secure

IF Compliance 60–84% → Acceptable Risk

IF Compliance < 60% OR Critical Risk exists → Needs Immediate Action

---

# 5. Database Design Overview

Main Tables:

- users
- organizations
- assets
- vulnerabilities
- asset_vulnerabilities
- audit_sessions
- audit_controls
- audit_results
- audit_evidence
- findings
- ai_logs (optional)

All relationships enforced using foreign keys.

---

# 6. Technical Stack

Frontend:
- HTML
- Tailwind CSS
- JavaScript (optional)

Backend:
- PHP 8+

Database:
- MySQL

AI Integration:
- API-based AI service (OpenAI)

PDF Generation:
- dompdf (PHP library)

---

# 7. Deliverables

The final submission will include:

- Working web system
- Sample audit evidence
- User manual documentation
- Generated audit report (PDF)

---

# 8. Project Objective

The objective of this project is to simulate a real-world cybersecurity audit process by integrating risk assessment, control verification, compliance measurement, and AI-assisted reporting within one unified GRC platform.

This system demonstrates understanding of:

- Risk Management
- Security Control Audit
- ISO 27001 Framework
- Governance, Risk & Compliance
- AI-Assisted Decision Support
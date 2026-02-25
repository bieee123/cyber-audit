# User Manual
## AI-Assisted Cybersecurity Risk Assessment & Security Audit Platform

**Version:** 1.0  
**Last Updated:** February 2026  
**Course:** SRM & Audit 2026

---

## Table of Contents

1. [Introduction](#1-introduction)
2. [Getting Started](#2-getting-started)
3. [User Roles and Permissions](#3-user-roles-and-permissions)
4. [Module 1: User Management](#4-module-1-user-management)
5. [Module 2: Organization Profile](#5-module-2-organization-profile)
6. [Module 3: Asset Inventory](#6-module-3-asset-inventory)
7. [Module 4: Vulnerability Management](#7-module-4-vulnerability-management)
8. [Module 5: Risk Assessment](#8-module-5-risk-assessment)
9. [Module 6: Security Audit](#9-module-6-security-audit)
10. [Module 7: Evidence Collection](#10-module-7-evidence-collection)
11. [Module 8: Compliance Scoring](#11-module-8-compliance-scoring)
12. [Module 9: Audit Findings](#12-module-9-audit-findings)
13. [Module 10: AI Assistant](#13-module-10-ai-assistant)
14. [Module 11: Report Generation](#14-module-11-report-generation)
15. [Troubleshooting](#15-troubleshooting)

---

## 1. Introduction

### 1.1 Purpose
This platform simulates the work of a junior cybersecurity auditor by integrating risk assessment, security audit, evidence collection, compliance measurement, and AI-assisted reporting.

### 1.2 Framework
The system follows **ISO/IEC 27001:2013** Annex A controls for security audits.

### 1.3 Key Features
- Risk Assessment (identify and analyze risks)
- Security Audit (verify control implementation)
- Evidence Collection
- Compliance Measurement
- AI Consultation
- Audit Report Generation

---

## 2. Getting Started

### 2.1 Access the System

1. Open your web browser
2. Navigate to: `http://localhost/mini-project`
3. You will be redirected to the login page

### 2.2 Default Login Credentials

| Username | Password | Role |
|----------|----------|------|
| admin | Admin@123 | Administrator |

### 2.3 Dashboard Overview

After login, you will see the dashboard with:
- Quick statistics
- Recent activities
- Navigation sidebar
- Compliance overview

---

## 3. User Roles and Permissions

### 3.1 Administrator (Admin)
- Full system access
- Create and manage users
- Access all organizations and audits
- System configuration

### 3.2 Auditor
- Create and manage audit sessions
- Assess controls and upload evidence
- Generate reports
- View assigned organizations

### 3.3 Auditee
- View-only access to their organization
- View audit findings
- Upload evidence (if permitted)

---

## 4. Module 1: User Management

### 4.1 Creating a New User (Admin Only)

1. Navigate to **Users** in the sidebar
2. Click **Add User** button
3. Fill in the required fields:
   - Username (unique)
   - Email (unique)
   - Full Name
   - Password (minimum 8 characters)
   - Role (Admin/Auditor/Auditee)
4. Click **Save**

### 4.2 Editing a User

1. Find the user in the list
2. Click **Edit** button
3. Modify the information
4. Click **Save**

### 4.3 Deleting a User

1. Find the user in the list
2. Click the **Trash** icon
3. Confirm deletion

> **Note:** Users cannot be deleted if they are associated with audit sessions.

---

## 5. Module 2: Organization Profile

### 5.1 Creating an Organization

1. Navigate to **Organizations** in the sidebar
2. Click **Add Organization** button
3. Fill in the details:
   - **Organization Name**: Full legal name
   - **Business Sector**: e.g., Finance, Healthcare, Education
   - **Number of Employees**: Total employee count
   - **System Type**: Web, Mobile, Internal, Cloud, or Hybrid
4. System automatically calculates **Exposure Level** (Low/Medium/High)
5. Click **Save**

### 5.2 Understanding Exposure Level

The system calculates exposure based on:
- System type (Cloud/Hybrid = Higher risk)
- Employee count (More employees = Higher risk)
- Business sector (Finance/Healthcare = Higher risk)

### 5.3 Viewing Organization Details

1. Click **View** on any organization
2. See complete profile including:
   - Basic information
   - Associated assets
   - Active audit sessions
   - Risk summary

---

## 6. Module 3: Asset Inventory

### 6.1 Adding an Asset

1. Navigate to **Assets** in the sidebar
2. Click **Add Asset** button
3. Fill in the required information:
   - **Organization**: Select from dropdown
   - **Asset Name**: Descriptive name (e.g., "Student Database Server")
   - **Owner**: Department or person responsible
   - **Location**: Physical or cloud location
   - **Asset Type**: Application, Server, Data, Network, Hardware, or Personnel

### 6.2 CIA Triad Classification

For each asset, define the security requirements:

| CIA Element | Description | Values |
|-------------|-------------|--------|
| **Confidentiality** | Level of secrecy required | Low/Medium/High |
| **Integrity** | Accuracy and trustworthiness | Low/Medium/High |
| **Availability** | Uptime requirements | Low/Medium/High |

The system automatically calculates the **Criticality Score** (3-9):
- **3-4**: Low Criticality
- **5-7**: Medium Criticality
- **8-9**: High Criticality

### 6.2 Example Asset Entry

```
Asset Name: Customer Database
Owner: IT Department
Location: AWS Cloud
Asset Type: Data
Confidentiality: High (3)
Integrity: High (3)
Availability: Medium (2)
Criticality Score: 8 (High)
```

---

## 7. Module 4: Vulnerability Management

### 7.1 Prerequisites

Before adding vulnerabilities, ensure you have:
1. Created an **Organization**
2. Added at least one **Asset** to the organization

### 7.2 Adding Vulnerabilities to Assets

1. Navigate to **Vulnerabilities** in the sidebar
2. Click the red **Add Vulnerability** button (top right)
3. Fill in the form:
   - **Select Asset**: Choose the asset to assess
   - **Select Vulnerability**: Choose from the OWASP Top 10 list
   - **Likelihood**: How likely is exploitation? (1-3)
   - **Impact**: Business impact if exploited (1-3)
   - **Status**: Identified, Mitigated, Accepted, or False Positive
   - **Discovered Date**: When was this found?
   - **Notes**: Additional comments

### 7.3 Quick Start Guide

If you don't see any vulnerabilities:

```
Step 1: Create Organization → Organizations → Add Organization
Step 2: Add Asset → Assets → Add Asset
Step 3: Add Vulnerability → Vulnerabilities → Add Vulnerability
```

### 7.4 Module 4.5: Automatic Checklist Generation

**NEW FEATURE:** When you select a vulnerability, the system shows related ISO 27001 controls.

Example:
- Selecting "Weak Password Policy" shows related controls: **A.9.3** (Password Management)
- Selecting "SQL Injection" shows related controls: **A.12.5** (Vulnerability Management)

These controls are automatically suggested for your audit checklist.

### 7.5 OWASP Vulnerability Categories

The system includes 19 pre-defined vulnerabilities across 8 categories:

| Category | Vulnerabilities |
|----------|----------------|
| **Injection** | SQL Injection, Command Injection, LDAP Injection |
| **Broken Authentication** | Weak Password Policy, No Account Lockout, Session Hijacking |
| **Sensitive Data Exposure** | No HTTPS/TLS, Weak Encryption, Exposed Database Backup |
| **Access Control Failures** | IDOR, Privilege Escalation |
| **Security Misconfiguration** | Default Credentials, Directory Listing, Exposed Admin Panel, Open Ports |
| **Cross-Site Attacks** | XSS, CSRF |
| **Logging & Monitoring** | No Audit Logs |
| **Dependency Issues** | Outdated Server Software |

### 7.6 Risk Calculation

For each vulnerability, define:
- **Likelihood** (1-3): How likely is exploitation?
- **Impact** (1-3): Business impact if exploited

**Risk Score = Likelihood × Impact**

| Score | Risk Level |
|-------|------------|
| 1-3 | Low |
| 4-6 | Medium |
| 7-9 | High |
| 10+ | Critical |

### 7.7 Vulnerability Status

Track the remediation progress:
- **Identified**: Vulnerability found, not yet addressed
- **Mitigated**: Controls implemented to reduce risk
- **Accepted**: Risk accepted by management
- **False Positive**: Not actually a vulnerability

---

## 8. Module 5: Risk Assessment

### 8.1 Viewing the Risk Dashboard

1. Navigate to **Risk Assessment** in the sidebar
2. Select an organization from the filter (optional)
3. View the risk overview

### 8.2 Risk Matrix

The risk matrix visualizes risks based on Likelihood × Impact:

```
        Impact
          3  │ Low  │ Med  │ High │
          2  │ Low  │ Med  │ High │
          1  │ Low  │ Low  │ Med  │
             └──────┴──────┴──────┘
              1      2      3
           Likelihood
```

### 8.3 Risk Summary Cards

- **Total Assets**: Number of registered assets
- **Total Vulnerabilities**: Number of identified vulnerabilities
- **Critical Risks**: Risks with score ≥ 9
- **High Risks**: Risks with score 7-8
- **Average Risk Score**: Overall risk level

---

## 9. Module 6: Security Audit

### 9.1 Creating an Audit Session

1. Navigate to **Audit** in the sidebar
2. Click **New Audit Session** button
3. Fill in the details:
   - **Organization**: Select the organization to audit
   - **Session Name**: e.g., "Q1 2026 Security Audit"
   - **Scope Description**: Describe what's in scope
   - **Start/End Date**: Audit timeline
4. Click **Create Session**

### 9.2 Module 4.5: Auto-Generate Checklist from Vulnerabilities

**NEW FEATURE:** Automatically create checklist items based on identified vulnerabilities.

1. Open an audit session
2. Go to the **Control Checklist** tab
3. Click **Generate Checklist** button in the purple box
4. System creates checklist items for all controls related to identified vulnerabilities

Example:
- If "Weak Password Policy" vulnerability exists → A.9.3 control is added
- If "No HTTPS" vulnerability exists → A.12.3 control is added

### 9.3 Assessing Controls

For each control in the checklist:

1. Select **Compliance Status**:
   - **Compliant**: Control fully implemented
   - **Partially Compliant**: Control partially implemented
   - **Non-Compliant**: Control not implemented
   - **Not Applicable**: Control doesn't apply to organization

2. Add **Notes**: Document your assessment findings

3. Upload **Evidence**: Attach supporting documents (see Module 7)

### 9.4 ISO 27001 Control Categories

| Category | Controls |
|----------|----------|
| **A.5** | Information Security Policies |
| **A.6** | Organization of Information Security |
| **A.9** | Access Control |
| **A.12** | Operations Security |
| **A.16** | Incident Management |

---

## 10. Module 7: Evidence Collection

### 10.1 Uploading Evidence

1. In the audit session, go to **Evidence** tab
2. Click **Upload Evidence** button
3. Fill in the details:
   - **Evidence Type**: Screenshot, Document, Configuration, Photo, Log, or Other
   - **Related Control**: Select the control this evidence supports
   - **Description**: Brief description of the evidence
   - **File**: Select the file to upload

### 10.2 Supported File Types

| Type | Extensions | Max Size |
|------|------------|----------|
| Images | JPG, JPEG, PNG, GIF | 10 MB |
| Documents | PDF, DOC, DOCX, TXT | 10 MB |
| Logs | LOG | 10 MB |
| Archives | ZIP | 10 MB |

### 10.3 Sample Evidence Files

The system includes sample evidence files in `assets/uploads/`:
- `sample_password_policy.txt` - Evidence for A.9.3
- `sample_backup_procedure.txt` - Evidence for A.12.3
- `sample_access_control_config.txt` - Evidence for A.9.1
- `sample_incident_log.txt` - Evidence for A.16.1
- `sample_vulnerability_scan_report.txt` - Evidence for A.12.5

### 10.4 Deleting Evidence

1. Find the evidence in the list
2. Click the **Trash** icon
3. Confirm deletion

---

## 11. Module 8: Compliance Scoring

### 11.1 Understanding Compliance Score

The system automatically calculates compliance percentage:

**Compliance % = (Compliant Controls ÷ Applicable Controls) × 100**

### 11.2 Compliance Thresholds

| Percentage | Status | Meaning |
|------------|--------|---------|
| ≥ 85% | **Compliant** | Organization meets security requirements |
| 60-84% | **Needs Improvement** | Some gaps need addressing |
| < 60% | **Non-Compliant** | Significant security gaps exist |

### 11.3 Viewing Compliance Progress

In the audit session view:
- **Progress Bar**: Visual representation of compliance
- **Compliance Percentage**: Numeric score
- **Control Counts**: X / Y controls compliant

---

## 12. Module 9: Audit Findings

### 12.1 What are Audit Findings?

Findings are specific issues identified during the audit that require attention.

### 12.2 Auto-Generating Findings

Findings are automatically created when:
- A control is marked as **Non-Compliant**
- A **Critical** or **High** risk vulnerability exists

### 12.3 Creating a Manual Finding

1. Navigate to **Findings** in the sidebar
2. Click **Add Finding** button
3. Fill in the details:
   - **Audit Session**: Select the relevant audit
   - **Finding Title**: Brief, descriptive title
   - **Severity**: Low, Medium, High, or Critical
   - **Related Asset**: (Optional) Select affected asset
   - **Issue Description**: Describe the problem
   - **Risk Description**: Explain the risk
   - **Recommendation**: Suggest remediation steps
4. Click **Save**

### 12.4 Finding Severity Levels

| Severity | Color | Description |
|----------|-------|-------------|
| **Critical** | Red | Immediate action required |
| **High** | Orange | Action required within 7 days |
| **Medium** | Yellow | Action required within 30 days |
| **Low** | Green | Action required within 90 days |

### 12.5 Tracking Finding Status

| Status | Description |
|--------|-------------|
| **Open** | Finding identified, not yet addressed |
| **In Progress** | Remediation underway |
| **Resolved** | Issue has been fixed |
| **Accepted** | Risk accepted by management |

---

## 13. Module 10: AI Assistant

### 13.1 Configuring AI

The system supports multiple AI providers:

1. Set the AI provider in `config/app.php`:
   - `openai` - OpenAI GPT models
   - `gemini` - Google Gemini
   - `grok` - xAI Grok

2. Set your API key:
   ```bash
   export AI_API_KEY='your-api-key-here'
   ```

### 13.2 AI Features

#### A. Vulnerability Explainer
Get non-technical explanations of vulnerabilities for management.

1. Go to **AI Assistant** in the sidebar
2. Select an audit session
3. Choose a vulnerability
4. Click **Explain Vulnerability**
5. AI provides a business-friendly explanation

#### B. Executive Summary Generator
Automatically generate executive summaries for reports.

1. In AI Assistant, select an audit session
2. Click **Generate Executive Summary**
3. AI analyzes the audit data and creates a summary

#### C. Audit Conclusion Generator
Generate formal audit conclusions and opinions.

1. In AI Assistant, select an audit session
2. Click **Generate Audit Conclusion**
3. AI provides a conclusion based on compliance score and risks

#### D. Mitigation Recommendations
Get detailed remediation recommendations for findings.

1. In the Findings view, click **Get AI Recommendations**
2. AI provides specific remediation steps

### 13.3 AI Chat

Use the chat feature to ask questions about the audit:

1. Select an audit session
2. Type your question in the chat box
3. AI responds with context-aware answers

Example questions:
- "What are the critical risks in this audit?"
- "Explain the compliance gaps"
- "What should be the priority for remediation?"

---

## 14. Module 11: Report Generation

### 14.1 Generating an Audit Report

1. Navigate to **Reports** in the sidebar
2. Find the audit session you want to report on
3. Click **Generate Report**
4. The system creates a comprehensive PDF report

### 14.2 Report Contents

The generated report includes:

1. **Executive Summary**
   - Overview of audit scope
   - Key findings summary
   - Overall security posture

2. **Audit Scope and Methodology**
   - Organization details
   - Systems in scope
   - Framework used (ISO 27001)

3. **Asset Inventory Summary**
   - List of audited assets
   - Asset criticality overview

4. **Risk Assessment Results**
   - Risk matrix
   - Top priority risks
   - Risk by category

5. **Compliance Results**
   - Compliance percentage
   - Compliance by control category
   - Detailed control assessments

6. **Audit Findings**
   - All findings by severity
   - Issue descriptions
   - Recommendations

7. **AI Recommendations**
   - AI-generated insights
   - Priority recommendations

8. **Final Audit Opinion**
   - SECURE: Compliance ≥85% and no critical/high risks
   - ACCEPTABLE RISK: Compliance 60-84%
   - NEEDS IMMEDIATE ACTION: Compliance <60% or critical/high risks exist

### 14.3 Downloading the Report

The report is generated as a PDF file that can be:
- Downloaded to your computer
- Printed for physical distribution
- Emailed to stakeholders

---

## 15. Troubleshooting

### 15.1 Common Issues

#### Cannot Login
- Verify username and password
- Check if account is active
- Contact administrator for password reset

#### Cannot Upload Files
- Check file size (max 10 MB)
- Verify file type is allowed
- Ensure `assets/uploads/` directory has write permissions

#### AI Features Not Working
- Verify API key is set in `config/app.php`
- Check internet connectivity
- Verify API quota is not exceeded

#### Report Generation Fails
- Ensure audit session has findings
- Check if browser pop-up blocker is enabled
- Try a different browser

### 15.2 Getting Help

1. Check this user manual
2. Contact your system administrator
3. Review the README.md file
4. Check application logs in `includes/` directory

---

## Appendix A: Quick Reference

### Keyboard Shortcuts
- `Ctrl + S`: Save current form
- `Ctrl + F`: Search in tables
- `Esc`: Close modal/dialog

### Default Values

| Setting | Default |
|---------|---------|
| Password Min Length | 8 characters |
| Session Timeout | 1 hour |
| Compliance Threshold (Secure) | 85% |
| Compliance Threshold (Acceptable) | 60% |

### Contact Information

For technical support, contact:
- System Administrator: admin@audit.local
- Course Instructor: [Instructor Email]

---

**End of User Manual**

*For more information about ISO 27001, visit: https://www.iso.org/standard/27001*

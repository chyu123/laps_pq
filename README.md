# Secure LAPS Password Portal

Welcome to the **Secure LAPS Password Portal**, a modern PHP-based web application designed to safely manage and retrieve Windows Local Administrator Password Solution (LAPS) passwords from Active Directory.

## 🌟 Why Have This in Your Organization?

Traditionally, organizations grant IT technicians direct "Read" permissions in Active Directory to view LAPS passwords via PowerShell or ADUC. This creates several major security flaws:
1. **No Auditing:** You cannot easily track *who* viewed a password or *when* they viewed it.
2. **Mass Scraping Risks:** If a technician's account is compromised, an attacker can silently script and extract all local administrator passwords across the domain.
3. **Over-privileged Access:** Technicians possess permanent backend permissions they only need occasionally.

**This project solves these problems through a Chokepoint Architecture.**
By completely removing direct Active Directory LAPS read permissions from individual technicians and routing all queries through this Secure Web Portal (using a dedicated "LAPS-Authority" service account), you gain total control over your local administrator credentials.

## 🚀 Key Features

*   **🔒 Centralized & Isolated Access:** Technicians log into the portal to retrieve passwords. They never possess direct Active Directory permissions, drastically reducing the blast radius of a compromised IT account.
*   **📋 Immutable Audit Trails:** Every single password request is logged into a secure MySQL database, tracking the username, target PC, timestamp, and success/failure status.
*   **🔔 Real-Time Alerts:** Integrated alert systems ensure that administrators are notified via email (and optionally sound) whenever sensitive passwords are requested or if excessive query failures occur.
*   **🏢 Granular OU-Based Restrictions:** Unlike standard LAPS where a technician might get broad access to a whole domain, this portal allows you to restrict specific technicians to only view passwords for computers in specific Organizational Units (OUs).
*   **🛡️ Anti-Scraping & Rate Limiting:** The application monitors request velocities. If a user attempts to rapidly query multiple passwords, their IP and account are automatically locked for a cooldown period.
*   **✨ Modern Web Interface:** A clean, responsive interface means technicians don't need to memorize PowerShell commands or install RSAT tools on their local machines.

## 📚 Documentation & Guides

To successfully deploy and configure this application in your Active Directory environment, please refer to the following guides included in this repository:

1.  **[Enable_LAPS.md](Enable_LAPS.md):** A step-by-step guide to officially enabling and configuring native Windows LAPS on Windows Server 2022 via Group Policy.
2.  **[Reassign_LAPS_permission.md](Reassign_LAPS_permission.md):** Crucial instructions on how to revoke legacy direct AD permissions from your technicians and properly assign them to the portal's service account.
3.  **[INSTALL.md](INSTALL.md):** Complete deployment instructions for setting up the PHP Web Application, IIS/XAMPP, MySQL, and configuring your database.

---
*Built to enforce the Principle of Least Privilege and maintain the highest standards of Active Directory security.*

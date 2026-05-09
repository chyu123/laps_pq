# Installation Guide: LAPS Password Portal

Follow these steps to deploy this PHP application to a new Windows PC or Windows Server that is already joined to your Active Directory domain.

## Prerequisites

1. **Windows PC or Server** (Domain-Joined)
2. **Web Server:** IIS (Internet Information Services) with PHP support, or XAMPP/WAMP.
3. **Database:** MySQL or MariaDB.
4. **PHP 8.x** (Ensure `pdo_mysql` and `ldap` extensions are enabled in `php.ini`).
5. **RSAT Tools:** The server **must** have the Active Directory PowerShell module installed so PHP can run LAPS commands.

---

## Step 1: Install RSAT (Active Directory Tools)

Your web server needs the PowerShell modules to query LAPS.

1. Open PowerShell as Administrator.
2. Run the following command to install the AD tools:
   ```powershell
   Add-WindowsCapability -Online -Name RsaT.ActiveDirectory.DS-LDS.Tools~~~~0.0.1.0
   ```
   *(For older Windows versions, you may need to install this via Server Manager > Add Roles and Features).*

---

## Step 2: Database Setup

1. Log into your MySQL/MariaDB server (using phpMyAdmin, HeidiSQL, or command line).
2. Create a new database for the application:
   ```sql
   CREATE DATABASE laps_pq;
   ```
3. Edit `database.sql` on line 
   ```sql
   INSERT INTO users (username, is_admin) VALUES ('CHANGE_TO_YOUR_ADS_ACCOUNT', 1);
   ```
   change value **CHANGE_TO_YOUR_ADS_ACCOUNT** to you account in Active Directory
4. Import the database schema and default tables using the provided `database.sql` file:
   ```bash
   mysql -u root -p laps_pq < database.sql
   ```

---

## Step 3: Application Configuration

1. Copy all project files into your web server's root directory (e.g., `C:\inetpub\wwwroot\laps` or `C:\xampp\htdocs\laps`).
2. Open `config.php` in a text editor.
3. Update the database credentials to match your MySQL setup:
   ```php
   <?php
   // config.php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'your_db_user');
   define('DB_PASS', 'your_db_password');
   define('DB_NAME', 'laps_pq');
   ```

---

## Step 4: Web Server Configuration (IIS or Apache)

### If using IIS (Recommended for Windows AD integration)
1. Install IIS and PHP via Web Platform Installer or manually.
2. Ensure the site points to your `laps` folder.
3. **Important:** Ensure the IIS Application Pool running the PHP site has permissions to execute `powershell.exe`. 

### If using XAMPP/Apache
1. Ensure the Apache service is running.
2. Verify that `extension=ldap` and `extension=pdo_mysql` are uncommented in `C:\xampp\php\php.ini`.
3. Restart Apache.

---

## Step 5: Finalizing the Settings

Once the application is running, the PHP scripts use a dedicated Service Account to securely fetch the passwords without exposing rights to normal users.

1. Navigate to your deployed application in a web browser (e.g., `http://localhost/laps`).
2. Log in with the master administrator credentials (as defined in your `database.sql` insert statements).
3. Access the **Settings / Admin Panel**.
4. Configure the **LDAP Settings** and **LAPS Service Account**:
   - `ldap_host`: The IP or hostname of your Domain Controller.
   - `ldap_domain`: Your domain name (e.g., `example.local`).
   - `laps_svc_user`: Your dedicated service account (e.g., `LAPS-Authority`).
   - `laps_svc_pass`: The password for the service account.

*Note: As per `Reassign_LAPS_permission.md`, ensure your `LAPS-Authority` service account has been granted Active Directory permissions to read the LAPS passwords via `Set-LapsADReadPasswordPermission`.*

# Implementing Windows LAPS with Windows Server 2022

Windows Server 2022 introduces **native Windows LAPS** (Local Administrator Password Solution). You no longer need to install the old MSI package on your Domain Controllers or endpoints (assuming Windows 10/11 are fully patched). The module is built right into the OS.

Here are the complete steps to implement native Windows LAPS in your Active Directory environment.

## Step 1: Update the Active Directory Schema
Before AD can store the new LAPS attributes (especially encrypted passwords), you must update the schema.

1. Log into a Domain Controller (or a machine with RSAT installed) with an account that has **Schema Admin** privileges.
2. Open an elevated PowerShell session.
3. Run the following command:
   ```powershell
   Update-LapsADSchema -Verbose
   ```
   *(This adds the new `msLAPS-Password`, `msLAPS-EncryptedPassword`, and `msLAPS-EncryptedPasswordHistory` attributes to your AD schema).*

## Step 2: Grant Computers Permission to Backup Passwords
Computers need permission to write their own passwords into their Active Directory computer objects.

1. Identify the Organizational Unit (OU) where your computer objects reside (e.g., `OU=Machine,OU=LA,OU=OPS,DC=example,DC=local`).
2. Run this command to grant self-write permissions:
   ```powershell
   Set-LapsADComputerSelfPermission -Identity "OU=Machine,OU=LA,OU=OPS,DC=example,DC=local"
   ```

## Step 3: Create the LAPS Group Policy (GPO)
You must instruct your computers on how to manage their local administrator passwords.

1. Open **Group Policy Management** (`gpmc.msc`).
2. Create a new GPO (e.g., "Enforce Windows LAPS") and link it to the OU containing your computers.
3. Edit the GPO and navigate to:
   `Computer Configuration > Policies > Administrative Templates > System > LAPS`
4. Configure the following critical settings:
   * **Configure password backup directory**: Set to **Active Directory**.
   * **Password Settings**: Define password length, complexity, and age (e.g., 14 characters, 30 days).
   * **Enable password encryption**: Set to **Enabled**. *(Highly recommended for security).*
   * **Configure authorized password decryptors**: Specify the Security Group or User (e.g., `example\LAPS-Authority`) that is allowed to decrypt the passwords.
   * **Name of administrator account to manage**: Specify the local admin account name if you renamed it from the default "Administrator".

## Step 4: Grant Read Permissions to Admins / Services
You must grant your administrative users or service accounts (like your PHP Web App service account) permission to read the LAPS passwords from Active Directory.

```powershell
Set-LapsADReadPasswordPermission -Identity "OU=Machine,OU=LA,OU=OPS,DC=example,DC=local" -AllowedPrincipals "LAPS-Authority"
```

## Step 5: Verify on the Client Endpoint
To test if it's working:

1. Log onto one of the target computers.
2. Run `gpupdate /force` in an elevated command prompt.
3. Wait a few moments, or force LAPS to process immediately by running:
   ```powershell
   Invoke-LapsPolicyProcessing -Verbose
   ```
4. Check the Event Viewer on the client under `Applications and Services Logs > Microsoft > Windows > LAPS > Operational` for success events (ID 10004 or 10017).

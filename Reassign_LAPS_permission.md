# Revoking and Reassigning Windows LAPS Permissions

When migrating from an older model (where individual technicians had direct AD permissions to read LAPS passwords) to a centralized model (where a dedicated Web App Service Account handles it), you must revoke the old permissions.

The native Windows LAPS PowerShell module **does not** include a `Remove-LapsADReadPasswordPermission` cmdlet. Revocation must be done by modifying the Active Directory Access Control List (ACL).

Follow these steps to clean up old permissions and assign the new `"LAPS-Authority"` user.

## Step 1: Audit Existing Permissions
First, identify exactly which users or groups currently have read access to the passwords on your specific OU.

1. Open an elevated PowerShell session.
2. Run the following command:
   ```powershell
   Import-Module LAPS
   Find-LapsADExtendedRights -Identity "OU=Machine,OU=LA,OU=OPS,DC=example,DC=local"
   ```
3. Review the output and look for entries where `AccessRight` includes `ReadPassword`. Note down the names of the old users or groups.

## Step 2: Grant Permissions to the New Service Account
Before revoking the old access, ensure your new Web Application service account (`LAPS-Authority`) has the correct rights.

```powershell
Set-LapsADReadPasswordPermission -Identity "OU=Machine,OU=LA,OU=OPS,DC=example,DC=local" -AllowedPrincipals "LAPS-Authority"
```

## Step 3: Revoke Old Permissions (Recommended GUI Method)
Because modifying AD Security Descriptors via PowerShell can be risky and accidentally break permission inheritance, the safest method is using the GUI.

1. Open **Active Directory Users and Computers** (`dsa.msc`).
2. In the top menu, click **View** and ensure **Advanced Features** is checked.
3. Navigate to your target OU (e.g., `Machine` under `OPS > LA`).
4. Right-click the OU and select **Properties**.
5. Go to the **Security** tab and click the **Advanced** button at the bottom.
6. In the *Advanced Security Settings* window, locate the old users or groups you identified in Step 1.
   
   * **Option A (Full Removal):** If that old group/user was *only* given access to this OU specifically for reading LAPS, select them and click **Remove**.
   * **Option B (Precise Removal):** If the user/group still needs other administrative permissions on the OU (e.g., they still need to reset AD passwords), double-click their entry. Scroll down the permissions list and **uncheck** the following LAPS specific attributes:
     * `Read msLAPS-Password`
     * `Read msLAPS-EncryptedPassword`
     * `Read msLAPS-EncryptedPasswordHistory` (if present)

7. Click **Apply** and **OK**.

## Step 4: Verify the Cleanup
To ensure your environment is secure, run the audit command again.

```powershell
Find-LapsADExtendedRights -Identity "OU=Machine,OU=LA,OU=OPS,DC=example,DC=local"
```

The output should now **only** display your Domain Admins, SYSTEM accounts, and your newly assigned `LAPS-Authority` account. All legacy user access is now permanently revoked.

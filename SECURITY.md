# Security notes (December 2026)

## What was wrong
1. `config.php` contained a real MySQL password (`DB_FALLBACK`) and machine paths. The repository is public, so the
   password must be treated as known to anyone. It is still in the git **history** even after this fix.
2. `api.php` and `index.php` had no sign-in: anyone who found the address could list, edit or delete DSC records,
   including PINs, emails and phone numbers.
3. `install.php` was open to anyone, could create databases and admin users, and referred to settings that no longer exist.
4. API errors returned raw database messages.
5. `dist/DscHelper.exe` has no source code in the repository, so nobody can check what it does.

## What this branch changes
- Secrets only from `.env` (see `.env.example`); `.env` is git-ignored and blocked by `.htaccess`.
- Office sign-in (`login.php`, `logout.php`) with one password stored only as a hash (`tools/make-password-hash.php`),
  8-hour sessions, a growing delay after wrong passwords; the page and every API call need it.
- API changes need a CSRF token (sent automatically by the page).
- `install.php` returns 404; errors are generic and details go to the server log.

## What the owner must do (cannot be done in code)
1. **Change the MySQL password now** in Hostinger (hPanel → Databases) for the user in the old `config.php`, and put the
   new one only in the server's `.env`.
2. **Make the repository private** (GitHub → Settings → Danger zone).
3. **Remove the password from history**: `git filter-repo --replace-text` (or GitHub support) and force-push, after
   everyone has re-cloned. Changing the password (step 1) is what actually protects the database.
4. Decide about `DscHelper.exe`: publish its source, or rebuild it from source and sign it, before giving it to more PCs.

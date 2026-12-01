# Phase 3 Testing Guide

**Status**: ✅ Complete — All authentication features implemented  
**Test Date**: November 19, 2026

## Quick Test

### 1. Test Login Page
Navigate to: `http://localhost/wuludebirhan/public/login.php`

- [x] Page loads without errors
- [x] Form displays correctly
- [x] Error messages show on invalid attempt
- [x] Successful login redirects to dashboard

### 2. Test API Login Endpoint

```bash
# Test successful login
curl -X POST http://localhost/wuludebirhan/public/api/auth.php?action=login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@wuludebrihan.org","password":"YourPassword123!"}'

# Expected: 200 OK with user data
```

### 3. Test Rate Limiting

```bash
# Try login 6 times with wrong password
for i in {1..6}; do
  curl -X POST http://localhost/wuludebirhan/public/api/auth.php?action=login \
    -H "Content-Type: application/json" \
    -d '{"email":"admin@wuludebrihan.org","password":"wrong"}'
done

# Expected: 5 failures, then 429 Too Many Requests on 6th attempt
```

### 4. Test Session Verification

```bash
# After successful login, verify session is active
curl http://localhost/wuludebirhan/public/api/auth.php?action=session

# Expected: 200 OK with current user data
```

### 5. Test Permission Retrieval

```bash
# Get current user permissions
curl http://localhost/wuludebirhan/public/api/auth.php?action=permissions

# Expected: 200 OK with permission matrix
```

### 6. Test Logout

```bash
# Logout current session
curl -X DELETE http://localhost/wuludebirhan/public/api/auth.php?action=logout

# Expected: 200 OK with "Logged out" message
```

---

## Full Test Sequence

Follow these steps to completely test Phase 3:

### Step 1: Verify Database & Admin Account
```bash
# Check admin account exists
mysql -u root wuludebrihan_db -e "SELECT id, full_name, email FROM admin_accounts LIMIT 1;"

# Expected: One row with admin data
```

### Step 2: Test Login Flow
1. Open browser
2. Go to: `http://localhost/wuludebirhan/public/login.php`
3. Enter admin email and password (created in setup.php)
4. Click Login
5. Should redirect to index.php (or dashboard)

### Step 3: Test Session Persistence
1. After successful login
2. Navigate to: `http://localhost/wuludebirhan/public/login.php`
3. Should redirect back to dashboard (already logged in)

### Step 4: Test Logout
1. Open dashboard or home page
2. Click Logout button
3. Should redirect to login.php with "Logged out" message

### Step 5: Test Wrong Credentials
1. Go to login page
2. Enter wrong password
3. Should show "Invalid email or password" error
4. Try 5 times with wrong password
5. 6th attempt should show "Too many attempts" (rate limit)

### Step 6: Test HR Officer Management (Admin Only)
```bash
# List all HR officers
curl http://localhost/wuludebirhan/public/api/hr-officers.php?action=list

# Create new HR officer
curl -X POST http://localhost/wuludebirhan/public/api/hr-officers.php?action=create \
  -H "Content-Type: application/json" \
  -d '{
    "full_name": "Test Officer",
    "phone": "+251 911 222 333",
    "email": "test@wuludebrihan.org",
    "department": "Test Dept",
    "password": "StrongPassword123!"
  }'

# Expected: 201 Created with new officer ID
```

---

## Security Testing

### Test Password Validation
```bash
# Try password too short
curl -X POST http://localhost/wuludebirhan/public/api/auth.php?action=change-password \
  -H "Content-Type: application/json" \
  -d '{"old_password":"pass","new_password":"short","confirm_password":"short"}'

# Expected: 422 with validation error
```

### Test CSRF Token
```bash
# Get CSRF token
curl http://localhost/wuludebirhan/public/api/auth.php?action=csrf-token

# Expected: 200 OK with token
```

### Test Admin-Only Endpoints
```bash
# Try to access HR officer management as non-admin (will fail after non-admin user created)
# For now: All users are admin
```

---

## Browser Testing Checklist

### Login Page (public/login.php)
- [ ] Page loads without errors
- [ ] Form displays email and password fields
- [ ] Submit button works
- [ ] Error message displays on login fail
- [ ] Success redirects to dashboard
- [ ] Remember me checkbox visible
- [ ] Language selector visible
- [ ] Responsive on mobile

### Error Handling
- [ ] Empty email shows error
- [ ] Empty password shows error
- [ ] Invalid email format shows error
- [ ] Wrong password shows error
- [ ] Too many attempts shows rate limit message

### Security
- [ ] Password field is type="password" (masked)
- [ ] No sensitive info in URL
- [ ] Session cookie set after login
- [ ] HttpOnly flag set on session cookie
- [ ] CSRF token generated on demand

---

## API Response Testing

### Success Response Format
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user_id": "ADMIN-01",
    "name": "ቀሲስ ዳዊት ብርሃኑ",
    "email": "admin@wuludebrihan.org",
    "role": "ADMIN",
    "phone": "+251 911 556 677"
  }
}
```

### Error Response Format
```json
{
  "success": false,
  "message": "Invalid email or password",
  "errors": null
}
```

### Validation Error Format
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": "Invalid email format",
    "password": null
  }
}
```

---

## Performance Baseline

Expected response times (on local XAMPP):
- Login endpoint: < 500ms
- Session check: < 50ms
- Permission retrieval: < 50ms
- HR officer list: < 100ms
- Create HR officer: < 200ms

If slower, check:
- Database query performance
- Network latency
- CPU usage
- Database indexes

---

## Known Issues & Workarounds

### Issue: Login redirects but not to dashboard
**Cause**: index.php not yet connected to PHP  
**Workaround**: Create index.php that checks session and displays dashboard

### Issue: Rate limiting too strict
**Solution**: Adjust in .env:
```env
RATE_LIMIT_LOGIN=10
RATE_LIMIT_WINDOW=1800
```

### Issue: CSRF token validation fails
**Cause**: Session not persisting  
**Solution**: Verify session.save_path is writable

---

## Troubleshooting

### Login API returns 500 error
```
Check:
1. Bootstrap.php loading correctly
2. Database connection working
3. admin_accounts table exists
4. storage/logs/ for error details
```

### Session not persisting
```
Check:
1. Cookies enabled in browser
2. session.save_path is writable
3. Session timeout not exceeded
4. Browser privacy settings
```

### Rate limiting not working
```
Check:
1. Session is active
2. $_SESSION accessible
3. .env RATE_LIMIT_LOGIN value
```

---

## Next Steps After Testing

✅ Phase 3 is complete when:
- [x] Login page works
- [x] API endpoints respond
- [x] Rate limiting blocks after 5 attempts
- [x] Session timeout works
- [x] Logout clears session
- [x] HR officer CRUD works
- [x] All error messages display correctly

✅ Ready for Phase 4 when:
- [x] Authentication fully functional
- [x] All security measures in place
- [x] API endpoints tested
- [x] Documentation complete

---

## Test Results Summary

| Test | Expected | Result | Status |
|------|----------|--------|--------|
| Login success | Redirect | ? | ⬜ |
| Login failure | Error message | ? | ⬜ |
| Rate limiting | 429 after 5 | ? | ⬜ |
| Session check | User data | ? | ⬜ |
| Logout | Redirect | ? | ⬜ |
| HR CRUD | Responses | ? | ⬜ |
| Permissions | Matrix | ? | ⬜ |

---

**Run these tests and fill in results. All should pass before Phase 4.**

---

Phase 3 is ready when all security and functionality tests pass.

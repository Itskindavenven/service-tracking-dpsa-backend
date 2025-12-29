# User Approval & Email API Endpoints

**Added**: 2025-12-26

This document describes the new user approval workflow and email testing endpoints.

---

## Overview

The system now requires **admin approval** for all new user registrations. Users who register will have their account set to `pending` status and cannot login until a Super-Admin approves their account.

### Registration Flow

1. User registers via `/internal/register` or `/external/register`
2. Account is created with `account_status = 'pending'`
3. User receives email: "Registration pending approval"
4. All Super-Admins receive email: "New user registration requires approval"
5. Super-Admin approves or rejects the user
6. User receives email with approval/rejection notification
7. Approved users can now login

---

## Authentication Changes

### Login Endpoint

**`POST /api/login`**

**New Behavior:**
- Checks `account_status` before issuing token
- Returns error if account is `pending` or `rejected`

**Request Body:**
```json
{
  "email": "user@example.com",
  "password": "password123"
}
```

**Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Login berhasil",
  "data": {
    "access_token": "1|abc123...",
    "token_type": "Bearer",
    "user": {
      "id": 10,
      "name": "John Doe",
      "email": "user@example.com",
      "account_status": "approved"
    }
  }
}
```

**Error Response - Pending Account (401 Unauthorized):**
```json
{
  "success": false,
  "message": "Akun Anda sedang menunggu persetujuan administrator. Silakan cek email Anda untuk informasi lebih lanjut."
}
```

**Error Response - Rejected Account (401 Unauthorized):**
```json
{
  "success": false,
  "message": "Akun Anda ditolak. Alasan: Email tidak valid untuk organisasi ini."
}
```

---

### Registration Endpoints

Both `/internal/register` and `/external/register` have been updated:

**Changes:**
- No longer return `access_token` immediately
- Set `account_status = 'pending'`
- Send email notifications to user and admins

**New Response (201 Created):**
```json
{
  "success": true,
  "message": "Registrasi berhasil",
  "data": {
    "user": {
      "id": 15,
      "name": "New User",
      "email": "newuser@example.com",
      "account_status": "pending",
      "role": "Marketing"
    },
    "message": "Registrasi berhasil. Akun Anda sedang menunggu persetujuan administrator. Silakan cek email Anda untuk informasi lebih lanjut."
  }
}
```

---

## User Approval Management

**Base Path:** `/api/admin/users`

**Authorization:** All endpoints require `Super-Admin` role

---

### List Pending Users

**`GET /api/admin/users/pending`**

Get all users with `pending` status awaiting approval.

**Headers:**
```
Authorization: Bearer {super-admin-token}
```

**Query Parameters:**
- `per_page` (optional): Results per page (default: 15)

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "data": [
      {
        "id": 15,
        "name": "New User",
        "email": "newuser@example.com",
        "account_status": "pending",
        "role": "Marketing",
        "created_at": "2025-12-26T08:00:00.000000Z"
      }
    ],
    "current_page": 1,
    "per_page": 15,
    "total": 5
  }
}
```

---

### Approve User

**`POST /api/admin/users/{userId}/approve`**

Approve a pending user account.

**Headers:**
```
Authorization: Bearer {super-admin-token}
```

**Path Parameters:**
- `userId`: ID of the user to approve

**Response (200 OK):**
```json
{
  "success": true,
  "message": "User berhasil disetujui",
  "data": {
    "id": 15,
    "name": "New User",
    "email": "newuser@example.com",
    "account_status": "approved",
    "approved_at": "2025-12-26T08:30:00.000000Z",
    "approved_by": {
      "id": 1,
      "name": "Admin User",
      "email": "admin@dpsa.com"
    }
  }
}
```

**Error Response - Not Pending (400 Bad Request):**
```json
{
  "success": false,
  "message": "User is not in pending status"
}
```

**Notifications Sent:**
- Email to user: "Your account has been approved"
- Database notification to user

---

### Reject User

**`POST /api/admin/users/{userId}/reject`**

Reject a pending user account with a reason.

**Headers:**
```
Authorization: Bearer {super-admin-token}
Content-Type: application/json
```

**Path Parameters:**
- `userId`: ID of the user to reject

**Request Body:**
```json
{
  "reason": "Email domain tidak sesuai dengan kebijakan perusahaan"
}
```

**Validation:**
- `reason`: required, string, min: 10 characters, max: 500 characters

**Response (200 OK):**
```json
{
  "success": true,
  "message": "User berhasil ditolak",
  "data": {
    "id": 15,
    "name": "New User",
    "email": "newuser@example.com",
    "account_status": "rejected",
    "rejection_reason": "Email domain tidak sesuai dengan kebijakan perusahaan",
    "approved_by": {
      "id": 1,
      "name": "Admin User",
      "email": "admin@dpsa.com"
    }
  }
}
```

**Notifications Sent:**
- Email to user: "Your account has been rejected" (includes reason)
- Database notification to user

---

### Get Approval Statistics

**`GET /api/admin/users/approval-stats`**

Get statistics on user approval status.

**Headers:**
```
Authorization: Bearer {super-admin-token}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Statistics retrieved successfully",
  "data": {
    "pending": 5,
    "approved": 120,
    "rejected": 3,
    "total": 128
  }
}
```

---

## Email Testing (Development Only)

**Base Path:** `/api/test/email`

**Note:** These endpoints are **disabled in production** for security.

---

### Send Test Email

**`POST /api/test/email`**

Send a test email to verify SMTP configuration.

**Request Body:**
```json
{
  "email": "test@example.com"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Test email sent successfully! Check your inbox.",
  "data": {
    "email": "test@example.com",
    "mail_driver": "smtp",
    "mail_host": "sandbox.smtp.mailtrap.io"
  }
}
```

**Error Response (500 Internal Server Error):**
```json
{
  "success": false,
  "message": "Failed to send email: Connection refused"
}
```

---

### Get Email Configuration

**`GET /api/test/email/config`**

Get current email configuration (non-sensitive information only).

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Email configuration retrieved",
  "data": {
    "mail_driver": "smtp",
    "mail_host": "sandbox.smtp.mailtrap.io",
    "mail_port": 2525,
    "mail_encryption": "tls",
    "mail_from_address": "noreply@dpsa.com",
    "mail_from_name": "DPSA Tracking System",
    "frontend_url": "http://localhost:5173"
  }
}
```

---

## Email Notifications

The system sends the following email notifications:

### 1. User Registration Pending

**Sent to:** User (after registration)

**Subject:** "Registrasi Akun - Menunggu Persetujuan Admin"

**Content:**
- Thank you for registering
- Account is pending admin approval
- Will receive confirmation email after approval
- Process takes 1-2 business days

---

### 2. New User Registration

**Sent to:** All Super-Admins

**Subject:** "Registrasi User Baru - Perlu Persetujuan"

**Content:**
- New user has registered
- User details (name, email, role, registration date)
- Link to review registration
- Action required

---

### 3. User Account Approved

**Sent to:** User (after approval)

**Subject:** "Akun Anda Telah Disetujui"

**Content:**
- Account has been approved
- Can now login to the system
- Login link
- Welcome message

---

### 4. User Account Rejected

**Sent to:** User (after rejection)

**Subject:** "Registrasi Akun Ditolak"

**Content:**
- Account registration was rejected
- Rejection reason
- Contact information for questions

---

## Database Schema Changes

### Users Table - New Fields

| Field | Type | Description |
|-------|------|-------------|
| `account_status` | enum('pending', 'approved', 'rejected') | Account approval status (default: 'pending') |
| `approved_at` | timestamp (nullable) | When account was approved |
| `approved_by` | foreign key (nullable) | Which admin approved the account |
| `rejection_reason` | text (nullable) | Reason for rejection (if applicable) |

---

## Migration Instructions

### 1. Run Migration

```bash
php artisan migrate
```

This will:
- Add approval fields to `users` table
- Automatically set all existing users to `approved` status

### 2. Configure Email

Add to `.env`:

```env
# For Development (Mailtrap)
MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_mailtrap_username
MAIL_PASSWORD=your_mailtrap_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@dpsa.com
MAIL_FROM_NAME="DPSA Tracking System"

# Frontend URL for email links
APP_FRONTEND_URL=http://localhost:5173
```

See [EMAIL_SETUP.md](./EMAIL_SETUP.md) for detailed configuration guide.

### 3. Test Email

```bash
curl -X POST http://localhost:8081/api/test/email \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com"}'
```

### 4. Verify Super-Admin Exists

```bash
php artisan tinker
>>> $admin = User::where('email', 'admin@dpsa.com')->first();
>>> $admin->assignRole('Super-Admin');
```

---

## Frontend Integration

### Registration Flow

1. User submits registration form
2. Show success message: "Registration successful! Please check your email."
3. **Do not** redirect to login or dashboard
4. Display: "Your account is pending approval. You will receive an email when approved."

### Login Flow

1. User submits login credentials
2. If `401` with message containing "menunggu persetujuan":
   - Show: "Your account is pending admin approval"
3. If `401` with message containing "ditolak":
   - Show: "Your account was rejected. Please contact support."

### Admin Dashboard

Add "Pending Users" section:
- Display count of pending users
- Link to `/admin/users/pending` page
- Show list of pending registrations
- Approve/Reject buttons for each user

---

## Testing Scenarios

### Scenario 1: New User Registration

1. Register new user via `/internal/register`
2. Verify response has no `access_token`
3. Check email inbox for "Registration pending" email
4. Check Super-Admin inbox for "New user registration" email
5. Attempt to login → Should fail with "pending approval" message

### Scenario 2: Admin Approval

1. Login as Super-Admin
2. GET `/admin/users/pending` → Should show new user
3. POST `/admin/users/{id}/approve`
4. Check user inbox for "Account approved" email
5. User can now login successfully

### Scenario 3: Admin Rejection

1. Login as Super-Admin
2. POST `/admin/users/{id}/reject` with reason
3. Check user inbox for "Account rejected" email with reason
4. User cannot login → Should fail with rejection message

---

## Error Codes

| Code | Scenario | Message |
|------|----------|---------|
| `401` | Login with pending account | "Akun Anda sedang menunggu persetujuan administrator..." |
| `401` | Login with rejected account | "Akun Anda ditolak. Alasan: ..." |
| `400` | Approve/reject non-pending user | "User is not in pending status" |
| `403` | Non-admin accessing approval endpoints | "Only Super-Admin can..." |
| `422` | Missing rejection reason | "The reason field is required" |

---

## Best Practices

1. **Always check email configuration** before deploying
2. **Use Mailtrap for development** to avoid sending real emails
3. **Monitor pending users** regularly to avoid delays
4. **Provide clear rejection reasons** to help users understand
5. **Keep frontend_url updated** in `.env` for correct email links

---

**See Also:**
- [EMAIL_SETUP.md](./EMAIL_SETUP.md) - Email configuration guide
- [API_REFERENCE.md](./API_REFERENCE.md) - Main API documentation

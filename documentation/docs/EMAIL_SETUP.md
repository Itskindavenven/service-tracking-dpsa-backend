# Email Configuration Guide

This guide will help you configure email functionality for the DPSA Tracking Backend system.

## Overview

The system uses Laravel's built-in mail system to send email notifications for:
- User registration (pending approval)
- Admin notifications (new user registrations)
- Account approval/rejection
- New order notifications
- Email verification (optional)

---

## Quick Start (Development - Mailtrap)

For development and testing, we recommend using **Mailtrap** - a free email testing service.

### Step 1: Create Mailtrap Account

1. Go to [https://mailtrap.io](https://mailtrap.io)
2. Sign up for a free account
3. Navigate to "Email Testing" → "Inboxes"
4. Click on your inbox
5. Copy the SMTP credentials

### Step 2: Configure .env

Add these settings to your `.env` file:

```env
MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_mailtrap_username
MAIL_PASSWORD=your_mailtrap_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@dpsa.com
MAIL_FROM_NAME="DPSA Tracking System"

# Optional: Frontend URL for email links
APP_FRONTEND_URL=http://localhost:5173
```

### Step 3: Test Email

Run the test email endpoint:

```bash
# Using curl
curl -X POST http://localhost:8000/api/test/email \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com"}'

# Or using Postman
POST http://localhost:8000/api/test/email
Body: { "email": "test@example.com" }
```

Check your Mailtrap inbox - you should see the test email!

---

## Production Setup

### Option 1: Gmail SMTP

**Requirements:**
- Gmail account
- App Password (not your regular password)

**Steps:**

1. Enable 2-Factor Authentication on your Gmail account
2. Generate an App Password:
   - Go to Google Account → Security
   - Under "2-Step Verification", click "App passwords"
   - Generate a new app password for "Mail"
3. Configure `.env`:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-16-char-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@dpsa.com
MAIL_FROM_NAME="DPSA Tracking System"
```

**Limitations:**
- Gmail has a daily sending limit (500 emails/day for free accounts)
- Not recommended for high-volume production use

---

### Option 2: SendGrid (Recommended for Production)

**Why SendGrid?**
- Free tier: 100 emails/day
- Reliable delivery
- Good analytics
- Easy setup

**Steps:**

1. Sign up at [https://sendgrid.com](https://sendgrid.com)
2. Create an API key:
   - Settings → API Keys → Create API Key
   - Give it "Full Access" permissions
3. Configure `.env`:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.sendgrid.net
MAIL_PORT=587
MAIL_USERNAME=apikey
MAIL_PASSWORD=your-sendgrid-api-key
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@dpsa.com
MAIL_FROM_NAME="DPSA Tracking System"
```

---

### Option 3: AWS SES (For High Volume)

**Why AWS SES?**
- Very cheap ($0.10 per 1,000 emails)
- Highly scalable
- Requires AWS account

**Steps:**

1. Create AWS account
2. Verify your domain or email in SES
3. Get SMTP credentials from SES console
4. Configure `.env`:

```env
MAIL_MAILER=smtp
MAIL_HOST=email-smtp.us-east-1.amazonaws.com
MAIL_PORT=587
MAIL_USERNAME=your-ses-smtp-username
MAIL_PASSWORD=your-ses-smtp-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@dpsa.com
MAIL_FROM_NAME="DPSA Tracking System"
```

---

## Configuration Reference

### All Available Mail Settings

```env
# Mail Driver (smtp, sendmail, mailgun, ses, postmark, log, array)
MAIL_MAILER=smtp

# SMTP Settings
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=tls  # or ssl

# From Address (appears in "From" field)
MAIL_FROM_ADDRESS=noreply@dpsa.com
MAIL_FROM_NAME="DPSA Tracking System"

# Frontend URL (for email links)
APP_FRONTEND_URL=http://localhost:5173
```

---

## Testing Email Functionality

### 1. Test Email Endpoint

Send a test email to verify SMTP configuration:

```bash
POST /api/test/email
{
  "email": "recipient@example.com"
}
```

### 2. Test User Registration

Register a new user and check for emails:

```bash
POST /api/internal/register
{
  "name": "Test User",
  "email": "testuser@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "role": "Marketing"
}
```

**Expected Emails:**
1. To user: "Registration pending approval"
2. To all Super-Admins: "New user registration"

### 3. Test Approval Flow

Approve a user and check for email:

```bash
POST /api/admin/users/{userId}/approve
Authorization: Bearer {super-admin-token}
```

**Expected Email:**
- To user: "Account approved"

### 4. Check Logs

If emails aren't sending, check Laravel logs:

```bash
tail -f storage/logs/laravel.log
```

---

## Troubleshooting

### Emails Not Sending

**1. Check MAIL_MAILER setting**
```bash
php artisan config:cache
php artisan config:clear
```

**2. Verify SMTP credentials**
- Double-check username/password
- Ensure no extra spaces in `.env`

**3. Check firewall/ports**
- Port 587 (TLS) or 465 (SSL) must be open
- Some hosting providers block outbound SMTP

**4. Test with Mailtrap first**
- If Mailtrap works but production doesn't, it's likely a credential issue

### Emails Going to Spam

**Solutions:**
1. Use a verified domain for `MAIL_FROM_ADDRESS`
2. Set up SPF and DKIM records (ask your email provider)
3. Use a reputable SMTP service (SendGrid, AWS SES)

### Queue Not Processing

If using queues for emails:

```bash
# Start queue worker
php artisan queue:work

# Or use supervisor in production
```

---

## Email Templates

All email notifications are located in:
```
app/Notifications/
├── UserRegistrationPending.php
├── NewUserRegistration.php
├── UserAccountApproved.php
├── UserAccountRejected.php
└── NewOrderNotification.php
```

To customize email content, edit the `toMail()` method in each notification class.

---

## Best Practices

### Development
- ✅ Use Mailtrap for testing
- ✅ Set `MAIL_MAILER=log` to write emails to logs instead of sending
- ✅ Never use production SMTP credentials in development

### Production
- ✅ Use a dedicated email service (SendGrid, AWS SES)
- ✅ Set up proper SPF/DKIM records
- ✅ Monitor email delivery rates
- ✅ Use queues for email sending (don't block HTTP requests)
- ✅ Keep `MAIL_FROM_ADDRESS` consistent

---

## Environment-Specific Configuration

### Local Development
```env
MAIL_MAILER=log  # or mailtrap
```

### Staging
```env
MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
# ... mailtrap credentials
```

### Production
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.sendgrid.net
# ... production SMTP credentials
```

---

## Support

If you encounter issues:

1. Check Laravel logs: `storage/logs/laravel.log`
2. Verify `.env` configuration
3. Test with Mailtrap first
4. Check SMTP provider documentation
5. Contact system administrator

---

## Next Steps

After configuring email:

1. ✅ Run migration: `php artisan migrate`
2. ✅ Test email sending
3. ✅ Register a test user
4. ✅ Verify emails are received
5. ✅ Test approval workflow
6. ✅ Update frontend to handle new registration flow

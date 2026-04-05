# API Routes Documentation

## Base URL
All API routes are prefixed with `/api/v1`

---

## Table of Contents
- [User Authentication](#user-authentication)
  - [Login](#login)
  - [Register](#register)
  - [Check Session](#check-session)
- [Verification](#verification)
  - [Send Email Code](#send-email-code)
  - [Verify Email Code](#verify-email-code)
- [Reports](#reports)
  - [Get Reports](#get-reports)
  - [Add Report](#add-report)
  - [Get Report Status](#get-report-status)
- [Notifications](#notifications)
  - [Send Notification](#send-notification)

---

## User Authentication

### Login

Authenticate a user and verify credentials. Supports both web (session-based) and mobile (token-based) authentication.

**Endpoint:** `POST /api/v1/users/login`

**Rate Limiting:** 5 attempts per minute

**Request Body:**
```json
{
  "email": "user@example.com",
  "password": "password123",
  "device_name": "iPhone 15 Pro"  // Optional: for mobile token authentication
}
```

**Request Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| email | string | Yes | User's email address (must be valid email format) |
| password | string | Yes | User's password |
| device_name | string | No | Device name for token-based authentication (mobile apps). If provided, returns a Bearer token. If omitted, uses session-based authentication (web) |

**Success Response (200 OK) - Web (Session-based):**
When `device_name` is not provided:
```json
{
  "success": true,
  "message": "Login successful",
  "user": {
    "id": "550e8400-e29b-41d4-a716-446655440000",
    "email": "user@example.com"
  }
}
```

**Success Response (200 OK) - Mobile (Token-based):**
When `device_name` is provided:
```json
{
  "success": true,
  "message": "Login successful",
  "token": "1|abcdefghijklmnopqrstuvwxyz1234567890",
  "token_type": "Bearer",
  "user": {
    "id": "550e8400-e29b-41d4-a716-446655440000",
    "email": "user@example.com"
  }
}
```

**Notes:**
- **Web Authentication:** When `device_name` is omitted, the API uses session-based authentication. The session is stored server-side and managed via HttpOnly cookies.
- **Mobile Authentication:** When `device_name` is provided, the API returns a Bearer token that should be included in the `Authorization` header for subsequent requests: `Authorization: Bearer {token}`
- User IDs are UUIDs (not integers)

**Error Responses:**

**401 Unauthorized** - Invalid credentials:
```json
{
  "success": false,
  "message": "Invalid credentials"
}
```

**401 Unauthorized** - Authentication required (for protected routes):
```json
{
  "success": false,
  "authenticated": false,
  "message": "Unauthenticated",
  "error": "Authentication required"
}
```

**422 Unprocessable Entity** - Validation error:
```json
{
  "success": false,
  "error": "Validation failed",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password field is required."]
  }
}
```

**500 Internal Server Error** - Server error:
```json
{
  "success": false,
  "error": "An unexpected error occurred",
  "file": "/path/to/file.php",
  "line": 123
}
```

---

### Register

Register a new user account.

**Endpoint:** `POST /api/v1/users/register`

**Request Body:**
```json
{
  "email": "user@example.com",
  "password": "password123",
  "last_name": "Doe",
  "first_name": "John",
  "sex": "male",
  "phone_number": "+1234567890",
  "address": "123 Main St, City, Country",
  "bday": "1990-01-01",
  "role": "student",
  "organization_id": "550e8400-e29b-41d4-a716-446655440000"
}
```

**Request Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| email | string | Yes | User's email address (must be valid email format, max 255 chars) |
| password | string | Yes | User's password (minimum 6 characters) |
| last_name | string | Yes | User's last name (max 255 chars) |
| first_name | string | Yes | User's first name (max 255 chars) |
| sex | string | No | User's sex: `male`, `female` |
| phone_number | string | No | User's phone number (max 20 chars) |
| address | string | No | User's address (max 500 chars) |
| bday | date | No | User's birthday in YYYY-MM-DD format |
| role | string | No | User's role: `student`, `admin`, or `responder` (default: `student`) |
| organization_id | uuid | No | UUID of the organization the user belongs to |

**Success Response (201 Created):**
```json
{
  "success": true,
  "message": "User registered successfully",
  "user": {
    "id": "550e8400-e29b-41d4-a716-446655440000",
    "email": "user@example.com",
    "first_name": "John",
    "last_name": "Doe",
    "role": "student"
  }
}
```

**Error Responses:**

**400 Bad Request** - Email already exists:
```json
{
  "success": false,
  "message": "Email already registered"
}
```

**422 Unprocessable Entity** - Validation error:
```json
{
  "success": false,
  "error": "Validation failed",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password must be at least 6 characters."],
    "last_name": ["The last name field is required."],
    "first_name": ["The first name field is required."],
    "sex": ["The selected sex is invalid."],
    "role": ["The selected role is invalid."],
    "organization_id": ["The organization id must be a valid UUID."]
  }
}
```

**500 Internal Server Error** - Server error:
```json
{
  "success": false,
  "error": "Failed to register user: [error message]"
}
```

---

### Check Session

Check if a user session exists and is valid.

**Endpoint:** `GET /api/v1/users/check-session`

**Request Body:** None

**Request Parameters:** None (uses session data)

**Success Response (200 OK):**
```json
{
  "success": true,
  "authenticated": true,
  "message": "Session/token valid",
  "user": {
    "id": "550e8400-e29b-41d4-a716-446655440000",
    "email": "user@example.com"
  }
}
```

**Error Responses:**

**401 Unauthorized** - No active session or invalid token:
```json
{
  "success": false,
  "authenticated": false,
  "message": "No active session or invalid token"
}
```

**500 Internal Server Error** - Server error:
```json
{
  "success": false,
  "authenticated": false,
  "error": "An unexpected error occurred",
  "file": "/path/to/file.php",
  "line": 123
}
```

**Notes:**
- This endpoint checks if a valid user session or Bearer token exists
- For web: The session is created automatically upon successful login (without `device_name`)
- For mobile: Use the Bearer token returned from login (with `device_name`) in the `Authorization` header
- Supports both session-based (web) and token-based (mobile) authentication via Laravel Sanctum
- Requires authentication: Include session cookie (web) or `Authorization: Bearer {token}` header (mobile)

---

## Verification

### Send Email Code

Send a verification code to a user's email address. The code expires after 5 minutes and allows up to 3 verification attempts.

**Endpoint:** `POST /api/v1/verification/send-email-code`

**Rate Limiting:** 60 requests per minute

**Authentication:** Required (Bearer token or session)

**Request Body:**
```json
{
  "email": "user@example.com",
  "name": "John Doe"
}
```

**Request Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| email | string | Yes | User's email address (must be valid email format) |
| name | string | No | User's name (optional, used in email template) |

**Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Email sent successfully",
  "email": "user@example.com"
}
```

**Error Responses:**

**400 Bad Request** - Email verification code already sent (pending):
```json
{
  "success": false,
  "message": "Email verification code already sent",
  "code_expires_at": "2024-01-15T10:35:00+00:00"
}
```

**400 Bad Request** - User not found:
```json
{
  "success": false,
  "message": "User not found with the provided email"
}
```

**500 Internal Server Error** - Server error:
```json
{
  "success": false,
  "message": "Failed to send email: [error message]",
  "error_details": "[error message]"
}
```

**Notes:**
- The verification code is a 6-digit number (100000-999999)
- Codes expire 5 minutes after being sent
- If a pending verification code exists and hasn't expired, a new code cannot be sent. The response includes `code_expires_at` so the frontend can display a countdown
- If a verification has 2 or more failed attempts, it will be marked as `failed` before allowing a new code
- Requires authentication: Include session cookie (web) or `Authorization: Bearer {token}` header (mobile)

---

### Verify Email Code

Verify an email verification code. Allows up to 3 attempts before marking the verification as failed.

**Endpoint:** `POST /api/v1/verification/verify-email-code`

**Rate Limiting:** 60 requests per minute

**Authentication:** Required (Bearer token or session)

**Request Body:**
```json
{
  "email": "user@example.com",
  "otp": "123456"
}
```

**Request Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| email | string | Yes | User's email address |
| otp | string | Yes | 6-digit verification code |

**Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Email verified successfully",
  "email": "user@example.com"
}
```

**Error Responses:**

**400 Bad Request** - Invalid verification code:
```json
{
  "success": false,
  "message": "Invalid verification code. Attempts remaining: 2",
  "attempts_remaining": 2
}
```

**400 Bad Request** - Code expired:
```json
{
  "success": false,
  "message": "Code expired"
}
```

**400 Bad Request** - Maximum attempts exceeded:
```json
{
  "success": false,
  "message": "Maximum attempts exceeded. Please request a new verification code."
}
```

**400 Bad Request** - No verification code found:
```json
{
  "success": false,
  "message": "No verification code found for this email"
}
```

**400 Bad Request** - User not found:
```json
{
  "success": false,
  "message": "User not found with the provided email"
}
```

**500 Internal Server Error** - Server error:
```json
{
  "success": false,
  "error": "Failed to verify Email Verification Code",
  "message": "[error message]"
}
```

**Notes:**
- Verification codes expire 5 minutes after being sent
- Users have 3 attempts to enter the correct code
- After 3 failed attempts, the verification is marked as `failed` and a new code must be requested
- On successful verification, the status is set to `verified` and `verified_at` is recorded
- The `attempts_remaining` field is included in error responses to help users track their remaining attempts
- Requires authentication: Include session cookie (web) or `Authorization: Bearer {token}` header (mobile)

---

## Reports

### Get Reports

Retrieve reports for the authenticated user. For admin users, returns all reports. For non-admin users, returns only reports concerning them (reports they created OR reports assigned to their organization).

**Endpoint:** `GET /api/v1/reports/get-reports`

**Rate Limiting:** 60 requests per minute

**Authentication:** Required (Bearer token or session)

**Query Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| limit | integer | No | Number of reports to return (1-100, default: 20). Only applies to non-admin users. Admin users get all reports. |

**Success Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "reports": [
      {
        "id": "550e8400-e29b-41d4-a716-446655440000",
        "description": "I witnessed an incident of harassment...",
        "incident_date": "2024-01-15T14:30:00+00:00",
        "reported_at": "2024-01-15T15:00:00+00:00",
        "is_anonymous": false,
        "reporter": {
          "id": "660e8400-e29b-41d4-a716-446655440001",
          "first_name": "John",
          "last_name": "Doe"
        },
        "location": {
          "latitude": 14.5995,
          "longitude": 120.9842,
          "landmark": "Main Building Entrance",
          "location_text": "Near the main entrance, close to the parking area"
        },
        "ai_analysis": {
          "summary": "AI-generated summary of the incident",
          "severity_score": 0.75,
          "priority": "High"
        },
        "assignments": [
          {
            "id": "770e8400-e29b-41d4-a716-446655440002",
            "organization_id": "880e8400-e29b-41d4-a716-446655440003",
            "organization_name": "School Administration",
            "status": "Pending",
            "assigned_at": "2024-01-15T15:00:00+00:00"
          }
        ]
      }
    ],
    "statistics": {
      "total_reports": 42,
      "pending_reports": 15,
      "resolved_reports": 20,
      "recent_reports_count": 7
    },
    "user_type": "admin"
  }
}
```

**Notes:**
- **Admin Users:** Receive all reports with no limit applied
- **Non-Admin Users:** Receive only reports they created OR reports assigned to their organization, with optional limit (default: 20, max: 100)
- Anonymous reports will have `reporter` set to `null`
- The `user_type` field indicates whether the user is an "admin" or their role (e.g., "student", "responder")

**Error Responses:**

**401 Unauthorized** - Not authenticated:
```json
{
  "success": false,
  "message": "Unauthenticated"
}
```

**500 Internal Server Error** - Server error:
```json
{
  "success": false,
  "message": "An error occurred while fetching dashboard data",
  "error": "Internal server error"
}
```

---

### Add Report

Create a new incident report. The report can be anonymous or linked to the authenticated user.

**Endpoint:** `POST /api/v1/reports/add-report`

**Rate Limiting:** 60 requests per minute

**Authentication:** Required (Bearer token or session)

**Request Body:**
```json
{
  "description": "I witnessed an incident of harassment near the main entrance of the building. A group of individuals were making inappropriate comments to passersby.",
  "incident_date": "2024-01-15T14:30:00Z",
  "is_anonymous": false,
  "latitude": 14.5995,
  "longitude": 120.9842,
  "landmark": "Main Building Entrance",
  "location_text": "Near the main entrance, close to the parking area",
  "priority": "High",
  "organization_ids": [
    "550e8400-e29b-41d4-a716-446655440000",
    "660e8400-e29b-41d4-a716-446655440001"
  ]
}
```

**Request Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| description | string | Yes | Description of the incident (max 10000 characters) |
| incident_date | date | Yes | Date and time of the incident (ISO 8601 format) |
| is_anonymous | boolean | No | Whether the report is anonymous. If true, reporter_id will be null even if user is authenticated |
| latitude | numeric | No | Latitude coordinate (-90 to 90) |
| longitude | numeric | No | Longitude coordinate (-180 to 180) |
| landmark | string | No | Landmark identifier (max 255 characters) |
| location_text | string | No | Text description of location (max 500 characters) |
| priority | string | No | Priority level: `Low`, `Medium`, `High`, or `Critical` (default: `Low`) |
| organization_ids | array | No | Array of organization UUIDs to assign this report to |

**Success Response (201 Created):**
```json
{
  "success": true,
  "message": "Report created successfully",
  "data": {
    "id": "550e8400-e29b-41d4-a716-446655440000",
    "description": "I witnessed an incident of harassment...",
    "incident_date": "2024-01-15T14:30:00+00:00",
    "reported_at": "2024-01-15T15:00:00+00:00",
    "is_anonymous": false,
    "reporter": {
      "id": "660e8400-e29b-41d4-a716-446655440001",
      "first_name": "John",
      "last_name": "Doe"
    },
    "location": {
      "latitude": 14.5995,
      "longitude": 120.9842,
      "landmark": "Main Building Entrance",
      "location_text": "Near the main entrance, close to the parking area"
    },
    "priority": "High",
    "assignments": [
      {
        "id": "770e8400-e29b-41d4-a716-446655440002",
        "organization_id": "550e8400-e29b-41d4-a716-446655440000",
        "organization_name": "School Administration",
        "status": "Pending",
        "assigned_at": "2024-01-15T15:00:00+00:00"
      }
    ]
  }
}
```

**Notes:**
- If `is_anonymous` is `true`, the `reporter_id` will be set to `null` even if the user is authenticated
- If both `latitude` and `longitude` are provided, a PostGIS geometry point will be created for location mapping
- If `organization_ids` are provided, report assignments will be created for each organization with status "Pending"
- The report creation is automatically logged to the audit_logs table
- All report IDs are UUIDs

**Error Responses:**

**401 Unauthorized** - Not authenticated:
```json
{
  "success": false,
  "message": "Unauthenticated"
}
```

**422 Unprocessable Entity** - Validation error:
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "description": ["The description field is required."],
    "incident_date": ["The incident date field is required."],
    "latitude": ["The latitude must be between -90 and 90."],
    "priority": ["The selected priority is invalid."],
    "organization_ids.0": ["The organization ids.0 must be a valid UUID."]
  }
}
```

**500 Internal Server Error** - Server error:
```json
{
  "success": false,
  "message": "An error occurred while creating the report",
  "error": "Internal server error"
}
```

---

### Get Report Status

Get the status of a report by its tracking ID. This is a public endpoint that does not require authentication, allowing users to check report status without logging in.

**Endpoint:** `GET /api/v1/reports/status/{tracking_id}`

**Rate Limiting:** 30 requests per minute

**Authentication:** Not required (public endpoint)

**URL Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| tracking_id | uuid | Yes | The report ID (UUID format) |

**Success Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "tracking_id": "550e8400-e29b-41d4-a716-446655440000",
    "status": "Under_Review",
    "priority": "High",
    "reported_at": "2024-01-15T15:00:00+00:00",
    "incident_date": "2024-01-15T14:30:00+00:00",
    "is_anonymous": false,
    "assignments": [
      {
        "organization_name": "School Administration",
        "status": "Under_Review",
        "assigned_at": "2024-01-15T15:00:00+00:00"
      },
      {
        "organization_name": "Barangay Office",
        "status": "Pending",
        "assigned_at": "2024-01-15T15:05:00+00:00"
      }
    ]
  }
}
```

**Notes:**
- This endpoint returns only non-sensitive information (no description, reporter details, or location data)
- The `status` field represents the overall status calculated from all assignments:
  - Priority order: `Resolved` > `Under_Review` > `Pending` > `Dismissed`
  - If any assignment is "Resolved", the overall status is "Resolved"
  - If any assignment is "Under_Review", the overall status is "Under_Review"
  - Otherwise, returns the most common status or "Pending" if no assignments exist
- Multiple organizations can be assigned to a single report, each with their own status
- Report IDs are UUIDs

**Error Responses:**

**404 Not Found** - Report not found:
```json
{
  "success": false,
  "message": "Report not found"
}
```

**500 Internal Server Error** - Server error:
```json
{
  "success": false,
  "message": "An error occurred while fetching report status",
  "error": "Internal server error"
}
```

---

## Notifications

### Send Notification

Send a push notification via Firebase Cloud Messaging (FCM) and save the notification record to Firestore.

**Endpoint:** `POST /api/v1/send-notification`

**Rate Limiting:** 60 requests per minute

**Authentication:** Required (Bearer token or session)

**Request Body:**
```json
{
  "device_token": "fcm_device_token_here",
  "title": "Notification Title",
  "body": "Notification body message",
  "incident_id": "incident-uuid-here"
}
```

**Request Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| device_token | string | Yes | FCM registration token of the target device |
| title | string | Yes | Notification title |
| body | string | Yes | Notification body/message |
| incident_id | string | No | Optional UUID linking to a specific incident |

**Success Response (200 OK):**
```json
{
  "success": true
}
```

**Success Response with Warning (200 OK):**
If FCM succeeds but Firestore save fails:
```json
{
  "success": true,
  "warning": "Notification sent but failed to save to Firestore",
  "firestore_error": "Error message here"
}
```

**Error Responses:**

**400 Bad Request** - FCM send failed:
```json
{
  "success": false,
  "error": "Failed to send notification via FCM",
  "fcm_error": "Invalid registration token",
  "message": "The device token is not a valid FCM registration token. Please check the token and try again."
}
```

**422 Unprocessable Entity** - Validation error:
```json
{
  "success": false,
  "error": "Validation failed",
  "errors": {
    "device_token": ["The device token field is required."],
    "title": ["The title field is required."],
    "body": ["The body field is required."]
  }
}
```

**500 Internal Server Error** - Server error:
```json
{
  "success": false,
  "error": "An unexpected error occurred",
  "file": "/path/to/file.php",
  "line": 123
}
```

**Notes:**
- The notification is sent via FCM and saved to Firestore's `notifications` collection
- If FCM fails, the notification is still attempted to be saved to Firestore
- If Firestore save fails but FCM succeeds, a warning is included in the response
- The `incident_id` is included in the notification data payload for mobile apps to handle

---

## Common Response Format

All API responses follow a consistent format and return **JSON only** (no HTML redirects).

**Success Response:**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": { ... }
}
```

**Error Response:**
```json
{
  "success": false,
  "error": "Error message",
  "message": "Error message",
  "errors": { ... }  // Only present for validation errors
}
```

**Note:** This is a pure API application. All responses are JSON, including authentication errors. No redirects are performed.

## HTTP Status Codes

| Code | Description |
|------|-------------|
| 200 | OK - Request successful |
| 201 | Created - Resource created successfully |
| 400 | Bad Request - Invalid request (e.g., duplicate email) |
| 401 | Unauthorized - Invalid credentials or missing authentication |
| 404 | Not Found - Resource not found (e.g., report not found) |
| 422 | Unprocessable Entity - Validation error |
| 500 | Internal Server Error - Server error |

## Authentication

The API uses **Laravel Sanctum** for authentication, supporting both session-based (web) and token-based (mobile) authentication.

### Authentication Methods

1. **Session-based Authentication (Web)**
   - Login without `device_name` parameter
   - Session is stored server-side and managed via HttpOnly cookies
   - Automatically handled by the browser
   - Use for web applications and SPAs

2. **Token-based Authentication (Mobile)**
   - Login with `device_name` parameter
   - Returns a Bearer token in the response
   - Include token in `Authorization` header: `Authorization: Bearer {token}`
   - Use for mobile apps and API clients

### Protected Routes

The following routes require authentication:
- `GET /api/v1/users/check-session` - Requires valid session or Bearer token
- `POST /api/v1/users/logout` - Requires valid session or Bearer token
- `POST /api/v1/verification/send-email-code` - Requires valid session or Bearer token
- `POST /api/v1/verification/verify-email-code` - Requires valid session or Bearer token
- `GET /api/v1/reports/get-reports` - Requires valid session or Bearer token (available to all authenticated users)
- `POST /api/v1/reports/add-report` - Requires valid session or Bearer token (available to all authenticated users)
- `POST /api/v1/send-notification` - Requires valid session or Bearer token

### Public Routes

The following routes do not require authentication:
- `GET /api/v1/reports/status/{tracking_id}` - Public report status lookup (rate limited to 30 requests per minute)

### Making Authenticated Requests

**Web (Session-based):**
- No additional headers needed - session cookie is automatically sent by the browser

**Mobile (Token-based):**
```http
Authorization: Bearer 1|abcdefghijklmnopqrstuvwxyz1234567890
```

### User IDs

All user IDs are **UUIDs** (not integers). Example: `550e8400-e29b-41d4-a716-446655440000`

### Error Responses

All authentication errors return JSON responses (no redirects):
- **401 Unauthorized** - Invalid or missing authentication
- All errors follow the standard JSON error format


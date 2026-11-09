<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Legislative Management System - Stakeholder Management Module

### Module
Stakeholder Management

### Purpose
Manage people and organizations who are invited to or want to participate in public hearings and consultations.

### Stakeholder examples
- Residents
- Community leaders
- Business owners
- NGOs
- Government agencies
- Experts
- Organizations
- Other affected groups

### Implemented functions
- Create stakeholder
- View stakeholder
- Edit stakeholder
- List/search stakeholders as currently implemented
- Activate stakeholder
- Deactivate stakeholder

### Important distinction
Stakeholder:
A person or organization involved in the consultation.

Registration:
A stakeholder or public participant registering for a specific hearing.

Do NOT merge these concepts.

### Current workflow

Stakeholder
→ Create
→ View
→ Edit
→ Active / Inactive

Registration is a separate later module.

### Database structure

Existing `stakeholders` table:

- id
- name
- stakeholder_type
- organization
- email
- phone
- address
- notes
- status
- created_at
- updated_at

Status:
- active
- inactive

Existing foreign keys:
- none

### Current implementation status

Model: Complete
Controller: Complete
Routes: Complete
Views: Complete
Authorization: Complete
Manual testing: Passed

### ERD update

Record that the Stakeholder entity exists independently and will later connect to the Hearing Registration entity.

Conceptually:

Stakeholder
    ↓
Hearing Registration
    ↓
Hearing

Do not add relationships that have not been implemented yet.

### Process documentation

Record the Phase 3A Stakeholder Management process and the distinction between Stakeholder and Registration.

## Phase 3B: Hearing Registration

### Purpose
Registration connects a stakeholder or public participant to a specific hearing.

### Current registration workflow

Hearing
→ Registration
→ Pending
→ Internal Review
→ Approved / Rejected / Cancelled

### Participant types

Current public registration:
- Public participant only
- No stakeholder directory exposed
- stakeholder_id forced NULL by backend

Internal stakeholder participation:
- Existing stakeholder records remain separate from users
- Stakeholder registration/invitation is a future refinement

### Registration statuses

- pending
- approved
- rejected
- cancelled

### Database entity

hearing_registrations

Fields:
- id
- hearing_id
- stakeholder_id
- participant_name
- participant_email
- participant_phone
- organization
- participant_type
- registration_status
- registered_at
- approved_at
- notes
- created_at
- updated_at

Relationships:

hearing_id → hearings.id
stakeholder_id → stakeholders.id

stakeholder_id is nullable for public participants.

### Security decision

Public users must not be able to view or select existing stakeholder records.

The public endpoint forces:
participant_type = public
stakeholder_id = NULL

### Manual verification

Record that the following were manually tested successfully:

- Public registration
- Pending registration
- Approval
- Rejection
- Cancellation

### ERD/process update

Document:

Stakeholder
    ↓
Hearing Registration
    ↓
Hearing

and note that public registrations may have no stakeholder relationship.

Do not invent additional completed functionality.

## Phase 3C: Stakeholder Invitation

### Purpose
Enable legislative officers to formally invite stakeholders to participate in specific hearings through a secure invitation system that generates unique tokens and validates participation via OTP verification.

### Invitation workflow

Hearing
→ Invitation Creation (by legislative officer)
→ Token Generation & Email Delivery (simulated)
→ Stakeholder Receives Invitation
→ Stakeholder Accesses Invitation Link
→ OTP Verification
→ Registration Creation
→ Pending Review
→ Approved / Rejected / Cancelled

### Participant types
- Stakeholder participants only (existing stakeholder records)
- No public participation through invitations (public uses direct registration)

### Invitation statuses

- pending - Invitation sent, awaiting stakeholder action
- accepted - Stakeholder has accepted invitation and verified OTP
- expired - Invitation token expired before acceptance
- cancelled - Invitation cancelled by sending officer

### Database entity

hearing_invitations

Fields:
- id
- hearing_id → hearings.id
- stakeholder_id → stakeholders.id
- token_hash - Hashed secure token for invitation access (unique)
- token_expires_at - Expiration timestamp for invitation token (48 hours)
- otp_hash - Hashed OTP for verification (nullable until requested)
- otp_expires_at - Expiration timestamp for OTP (10 minutes from generation)
- otp_attempts - Count of OTP verification attempts (max 5)
- invitation_status - Enum: pending, accepted, expired, cancelled
- accepted_at - Timestamp when invitation was accepted
- used_at - Timestamp when invitation was marked as used (after registration)
- created_by → users.id - Legislative officer who created the invitation
- created_at
- updated_at

Relationships:

hearing_id → hearings.id (cascade delete)
stakeholder_id → stakeholders.id (restrict delete)
created_by → users.id (restrict delete)

### Security Features

- Token-based access: Cryptographically random tokens hashed in database (never exposed)
- Time-limited tokens: Invitations expire after 48 hours
- OTP verification: One-time password required for acceptance (expires after 10 minutes)
- Attempt limiting: Maximum 5 OTP attempts before invitation is locked
- Single-use: Invitation marked as used after successful registration
- Status tracking: Clear invitation lifecycle with expiration and cancellation
- Referential integrity: Proper foreign key constraints with appropriate delete behaviors

### Manual verification

Record that the following were manually tested successfully:

- Invitation creation by legislative officer
- Token generation and secure storage
- Invitation expiration handling
- OTP generation and verification
- OTP attempt limiting
- Invitation acceptance and registration creation
- Invitation cancellation
- Expired invitation handling

### ERD/process update

Document:

Stakeholder
    ↓
Hearing Invitation
    ↓
Hearing Registration
    ↓
Hearing

Note that invitations connect existing stakeholders to hearings before registration.
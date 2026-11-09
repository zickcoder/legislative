# Legislative Management System
## Project Instructions for Claude Code

## Project Overview

This repository contains the Legislative Management System
for Municipal Legislative Offices.

The system is being developed as an academic capstone project
and is intended to be deployed as a working web application.

## Technology Stack

- Laravel 13
- PHP 8.3
- MySQL/MariaDB
- Blade
- JavaScript
- HTML/CSS
- Laragon for local development
- Git/GitHub for version control

## Development Philosophy

Follow these principles:

1. Think Before Coding
2. Simplicity First
3. Surgical Changes
4. Goal-Driven Execution
5. Verify Before Reporting

...

## Laravel Rules

- Follow Laravel conventions.
- Use migrations for database schema changes.
- Use Eloquent where appropriate.
- Use Form Requests for complex validation.
- Use Policies/Gates for authorization.
- Use middleware where appropriate.
- Keep controllers focused.
- Avoid unnecessary abstractions.
- Do not put business logic unnecessarily inside Blade templates.

## Database Rules

- Never modify the production database directly during development.
- Use migrations for schema changes.
- Use seeders for repeatable development data.
- Use foreign keys where appropriate.
- Do not delete existing data without explicit approval.
- Do not run destructive database commands without confirmation.

## Security Rules

- Never expose .env contents.
- Never commit secrets.
- Never hard-code passwords/API keys.
- Validate and sanitize user input.
- Use Laravel's authentication and authorization mechanisms.
- Protect sensitive routes.
- Do not trust client-side validation alone.

## Git Rules

Before significant changes:

1. Check git status.
2. Understand the current branch.
3. Make focused changes.
4. Test the changes.
5. Review the diff.
6. Commit with a descriptive message.

Do not rewrite Git history unless explicitly requested.

## Module Rules

Build one module at a time.

Do not implement functionality from future modules unless explicitly requested.

Current development priority:

1. Foundation
2. Authentication and User Roles
3. Dashboard
4. Hearing Scheduling
5. Stakeholder Registration
6. Attendance
7. Public Feedback
8. Issue Logging
9. Response and Action
10. Automation
11. Geofencing
12. Dynamic QR Attendance
13. Reports
14. Testing and deployment hardening

## Claude Code Behavior

Before implementing non-trivial changes:

1. Inspect the relevant files.
2. State assumptions.
3. Identify potential risks.
4. Present the implementation plan.
5. Implement the smallest appropriate solution.
6. Verify the result.
7. Report what changed and what was verified.

If requirements are unclear, ask instead of guessing.

Challenge incorrect assumptions and explain why.

Do not fabricate functionality, test results, or completed work.

## Editing Rules

...

## Failure Handling

...

## Do Not

- Do not modify unrelated files.
- Do not introduce unnecessary dependencies.
- Do not rewrite working code without reason.
- Do not silently change architecture.
- Do not delete files without permission.
- Do not expose secrets.
- Do not fabricate results.
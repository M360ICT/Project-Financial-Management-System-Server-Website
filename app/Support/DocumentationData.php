<?php

namespace App\Support;

class DocumentationData
{
    /**
     * Structured English documentation sections for the in-portal Documentation view.
     *
     * @return list<array<string, mixed>>
     */
    public static function sections(): array
    {
        return [
            [
                'id' => 'system-overview',
                'title' => '1. System Overview',
                'subtitle' => 'Purpose, Phase 1 scope, supported roles, and technology stack',
                'summary' => 'The Project Financial Management System (PFMS) provides a unified, auditable portal for managing project budgets, fund requisitions, disbursements, verified expenses, fund returns, and final project settlements.',
                'blocks' => [
                    [
                        'heading' => 'Portal Purpose & Phase 1 Scope',
                        'body' => 'PFMS centralizes project accounting under strict role-based access control and project isolation. Phase 1 establishes the core MySQL/MariaDB financial schema, single-portal authentication, private receipt storage, immutable audit logging, and project-scoped financial visibility.',
                        'items' => [
                            'Unified portal login at /login for both Admin and Accountant roles.',
                            'Normalized 14-table InnoDB schema using DECIMAL(15,2) precision for all monetary amounts.',
                            'Strict project-level isolation ensuring Accountants access only actively assigned projects.',
                            'Dedicated in-portal English documentation and Semantic Versioning changelog.',
                        ],
                    ],
                    [
                        'heading' => 'Supported Roles & Technology Stack',
                        'body' => 'Every authenticated user holds a backed Enum role (admin or accountant) enforced by middleware and Laravel Policies.',
                        'items' => [
                            'Admin: Global oversight across all projects, project creation/updates, accountant assignment and revocation, financial reviews, disbursements, and full audit log visibility.',
                            'Accountant: Scoped access strictly limited to actively assigned projects, including financial overviews, private receipt uploads/downloads, and project-scoped audit logs.',
                            'Stack: Laravel 12 (PHP 8.3+), Vue 3 (<script setup>), Inertia.js, Tailwind CSS, and MySQL 8.4+ / MariaDB 10.6+ (Laragon & phpMyAdmin on Windows).',
                        ],
                    ],
                ],
            ],
            [
                'id' => 'architecture-security',
                'title' => '2. Architecture & Security Model',
                'subtitle' => 'Unified auth, RBAC, project isolation, private storage, CSRF, and immutable audit trail',
                'summary' => 'Security controls are enforced at the routing, middleware, policy, model, and storage layers so unauthorized access fails deterministically with HTTP 401 or 403.',
                'blocks' => [
                    [
                        'heading' => 'Authentication, Password Hashing & CSRF',
                        'body' => 'All users sign in through a single /login endpoint protected by IP+email rate limiting (5 attempts/minute), bcrypt hashing (User::$casts[\'password\'] = \'hashed\'), session regeneration on login, session invalidation on logout, and Laravel CSRF token validation across all state-changing routes.',
                        'items' => [
                            'Inactive accounts (is_active = false) are blocked at login and terminated immediately mid-session by EnsureUserIsActive middleware.',
                            'Unauthenticated JSON requests return HTTP 401; unauthenticated browser visits redirect to /login.',
                            'Unauthorized role or policy checks return HTTP 403 Forbidden without leaking resource existence.',
                        ],
                    ],
                    [
                        'heading' => 'Strict Project Isolation Invariant',
                        'body' => 'Accountants can view and interact ONLY with projects where an active row exists in project_assignments (is_active = true). Both Eloquent visibleTo() query scopes and Laravel Policies enforce this boundary on projects, financial records, attachments, and audit logs.',
                        'items' => [
                            'Cross-project IDOR protection: nested routes use scopeBindings() plus explicit project_id equality checks.',
                            'Revoking an assignment sets is_active = false and revoked_at = now(), immediately blocking access.',
                        ],
                    ],
                    [
                        'heading' => 'Private File Storage & Immutable Audit Trail',
                        'body' => 'Sensitive expense receipts are never stored in public/ or linked via storage:link. Files are written with UUID filenames to storage/app/private via PrivateStorageService and streamed only after ExpenseAttachmentPolicy authorization with X-Content-Type-Options: nosniff.',
                        'items' => [
                            'Allowed attachment formats: PDF, JPG, JPEG, PNG, and WEBP up to 10 MB (10,240 KB) with SHA-256 checksums.',
                            'AuditLog records have no updated_at column and throw LogicException on any update() or delete() attempt.',
                        ],
                    ],
                ],
            ],
            [
                'id' => 'admin-workflow',
                'title' => '3. Admin Workflow Guide',
                'subtitle' => 'Project governance, assignments, approvals, disbursements, and global auditing',
                'summary' => 'Administrators manage project setup, delegate project accounting responsibility, approve financial movements, and oversee compliance across the organization.',
                'blocks' => [
                    [
                        'heading' => 'Project Setup & Accountant Assignment',
                        'body' => 'Admins create new projects with unique project codes, allocated budgets, currency, and dates, then assign active Accountant users with either Lead Accountant or Accountant roles.',
                        'items' => [
                            'Navigate to Projects -> Create Project to register a new project and initial budget.',
                            'Open a project detail page to assign an active Accountant; the portal automatically creates a database notification and audit log.',
                            'Use Revoke Assignment to remove an Accountant\'s access while preserving historical assignment timestamps.',
                        ],
                    ],
                    [
                        'heading' => 'Review, Disbursement, Verification & Settlement',
                        'body' => 'Admins hold sole approval authority over fund requisitions, additional fund requests, disbursements, expense verification, and final project settlement closing.',
                        'items' => [
                            'Review submitted Fund Requisitions and record decisions (approved, rejected, or returned_for_revision).',
                            'Issue Fund Disbursements via Bank Transfer, Cheque, Cash, or Mobile Banking with reference numbers.',
                            'Verify recorded expenses, inspect private receipt attachments, acknowledge fund returns, and approve final settlements.',
                            'Monitor all system events globally from the Audit Trail page.',
                        ],
                    ],
                ],
            ],
            [
                'id' => 'accountant-workflow',
                'title' => '4. Accountant Workflow Guide',
                'subtitle' => 'Scoped project access, requisitions, expenses, private receipts, and closing prep',
                'summary' => 'Accountants operate inside their assigned project workspaces to plan cash needs, document expenditures, manage surplus returns, and prepare settlement statements.',
                'blocks' => [
                    [
                        'heading' => 'Assigned Project Workspace',
                        'body' => 'After signing in at /login, Accountants see metrics, projects, financial records, notifications, and audit logs strictly filtered to their actively assigned projects.',
                        'items' => [
                            'Check the notification bell for newly assigned project alerts.',
                            'Open Projects to inspect allocated budget, total disbursed, total expensed, total returned, and remaining balance.',
                        ],
                    ],
                    [
                        'heading' => 'Requisitions, Expenses, Returns & Settlement Prep',
                        'body' => 'Accountants manage day-to-day project financial documentation with verifiable supporting evidence.',
                        'items' => [
                            'Submit itemized Fund Requisitions (fund_requisitions + fund_requisition_items) for upcoming project costs.',
                            'Record Expenses against disbursements and upload PDF or image receipts directly to private storage.',
                            'Submit Additional Fund Requests with justification when approved funds are insufficient.',
                            'Initiate Fund Returns for unspent balances and prepare draft Project Settlements for Admin approval.',
                        ],
                    ],
                ],
            ],
            [
                'id' => 'financial-lifecycle',
                'title' => '5. Financial Lifecycle',
                'subtitle' => 'End-to-end money flow, status transitions, and balance calculation',
                'summary' => 'Every dollar entering and leaving a project follows a traceable 7-stage financial lifecycle with deterministic balance reconciliation.',
                'blocks' => [
                    [
                        'heading' => 'Lifecycle Sequence',
                        'body' => 'Project & Assignment -> Fund Requisition -> Admin Review & Approval -> Fund Disbursement -> Expense Management -> Additional Fund Request / Fund Return -> Final Settlement & Closing.',
                        'items' => [
                            'Project statuses: planning -> active -> on_hold -> settling -> closed.',
                            'Requisition statuses: draft -> submitted -> under_review -> approved / rejected / cancelled -> disbursed.',
                            'Expense statuses: recorded -> verified / flagged (with private receipt attachments).',
                            'Additional Fund statuses: submitted -> approved / rejected -> disbursed.',
                            'Fund Return statuses: initiated -> acknowledged / rejected.',
                            'Settlement statuses: draft -> submitted -> approved -> closed.',
                        ],
                    ],
                    [
                        'heading' => 'Reconciliation Formula',
                        'body' => 'All project dashboards and settlement checks compute the accountable remaining cash balance using exact bcmath decimal arithmetic:',
                        'code' => 'Remaining Balance = Total Disbursed - Total Expensed - Total Returned',
                    ],
                ],
            ],
            [
                'id' => 'laragon-setup',
                'title' => '6. Laragon & phpMyAdmin Windows Local Setup',
                'subtitle' => 'Step-by-step installation and local verification on Windows',
                'summary' => 'PFMS is configured for seamless local execution on Windows using Laragon (PHP 8.3+, MySQL 8.4+, phpMyAdmin) and Node.js.',
                'blocks' => [
                    [
                        'heading' => '1. Start Laragon & Create Database',
                        'body' => 'Launch Laragon, start MySQL 8.4 (port 3306), and create the pfms_db database using phpMyAdmin or the MySQL CLI with utf8mb4_unicode_ci collation.',
                        'code' => 'mysql -u root -e "CREATE DATABASE IF NOT EXISTS pfms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"',
                    ],
                    [
                        'heading' => '2. Configure Environment & Install Dependencies',
                        'body' => 'Copy .env.example to .env (configured for MySQL 127.0.0.1:3306, database pfms_db, user root, empty password), install Composer and npm dependencies, and build the frontend bundle.',
                        'code' => "composer install\nnpm install\nnpm run build",
                    ],
                    [
                        'heading' => '3. Run Migrations, Seeders & Serve',
                        'body' => 'Generate the app key if needed, run migrations with demo seed data, and run the automated test suite.',
                        'code' => "php artisan key:generate\nphp artisan migrate:fresh --seed\nphp artisan test\nphp artisan serve",
                    ],
                    [
                        'heading' => '4. Default Seeded Portal Accounts',
                        'body' => 'Use the seeded accounts below on /login to verify Admin oversight and Accountant project isolation (password for all seeded accounts: Password@123):',
                        'items' => [
                            'Admin: admin@pfms.test (full access to all projects and global audit trail)',
                            'Accountant 1: accountant.one@pfms.test (assigned to PRJ-2026-001 and PRJ-2026-002)',
                            'Accountant 2: accountant.two@pfms.test (assigned only to PRJ-2026-003)',
                            'Inactive Account: inactive@pfms.test (blocked from login for security verification)',
                        ],
                    ],
                ],
            ],
        ];
    }
}

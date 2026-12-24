<?php

namespace App\Support;

class ChangelogData
{
    /**
     * Structured Keep a Changelog v1.1.0 + SemVer 2.0.0 data.
     *
     * @return array<string, mixed>
     */
    public static function payload(): array
    {
        $currentVersion = (string) config('portal.version', '1.1.0');
        $releaseDate = (string) config('portal.release_date', '2026-12-23');
        $phase = (string) config('portal.phase', 'Phase 5 — Enterprise Complete (V1.1)');

        return [
            'standard' => 'Keep a Changelog v1.1.0 · Semantic Versioning 2.0.0',
            'current_version' => $currentVersion,
            'phase' => $phase,
            'unreleased' => [
                'version' => 'Unreleased',
                'summary' => 'Future V2 enhancements (multi-currency conversion, automated scheduled reminders).',
                'sections' => [
                    'Added' => [
                        'Planned multi-currency exchange rate ledger and scheduled email digest notifications.',
                    ],
                ],
            ],
            'releases' => [
                [
                    'version' => '1.1.0',
                    'date' => $releaseDate,
                    'phase' => 'Phase 5 — Enterprise Complete (V1.1)',
                    'summary' => 'Added Admin User & Role Management (/users), Flagged Expense Edit & Resubmit loop, direct branded PDF report downloads (/reports/pdf), Premium Enterprise ERP UI/UX redesign, and breakdown-level partial approval with inline payment channels & receipt confirmation.',
                    'sections' => [
                        'Added' => [
                            'Admin User & Role Management module (/users) with create, edit, password reset, and active/inactive toggle.',
                            'Flagged Expense Edit & Resubmit workflow allowing Accountants to correct flagged entries and attach updated receipts.',
                            'Direct branded PDF financial summary download (/reports/pdf) powered by DomPDF alongside CSV exports.',
                            'Per-breakdown item partial approval (manual tick or FIFO), inline Cash/Bank/bKash/Cheque payment details, proof screenshots, and Accountant Confirm Received with real-time Live Sync.',
                            'Configurable mail notification flag (PORTAL_MAIL_NOTIFICATIONS) for production SMTP deployments.',
                        ],
                        'Changed' => [
                            'Redesigned entire portal UI to Premium Enterprise ERP standard (#24588B primary, Inter typography, collapsible sidebar, dense financial tables, semantic status badges).',
                        ],
                    ],
                ],
                [
                    'version' => '1.0.0',
                    'date' => $releaseDate,
                    'phase' => 'Phase 4 — Full V1 Complete',
                    'summary' => 'Completed full Version 1 Project Financial Management System including Additional Fund Requests, Fund Returns, Final Project Settlement & Closing, Exportable Reports (CSV/PDF), BDT default currency, and Multi-Theme UI switcher.',
                    'sections' => [
                        'Added' => [
                            'Additional Fund Request submission and Admin Approve/Reject workflow.',
                            'Fund Return workflow (Cash, Bank Transfer, Cheque) with optional private receipt upload and Admin confirmation.',
                            'Final Project Settlement & Financial Closing engine computing Disbursed, Expensed, Returned, and Variance amounts.',
                            'Reports & Exports module (/reports) with Excel-compatible CSV exports and printable PDF layout.',
                            'Multi-Theme Switcher in portal header (Slate Light, Midnight Dark, Emerald Forest, Ocean Indigo) persisted in browser storage.',
                        ],
                        'Changed' => [
                            'Set BDT (Bangladeshi Taka) as the default portal and project currency across seeders, forms, and formatters.',
                        ],
                    ],
                ],
                [
                    'version' => '0.3.0',
                    'date' => $releaseDate,
                    'phase' => 'Phase 3 — Disbursements, Expenses & Attachments',
                    'summary' => 'Added Fund Disbursement recording (Cash, Bank Transfer, Cheque, Mobile Banking) with over-disbursement locks, Expense recording & Admin verification, and private Receipt/Document attachments across Requisitions, Disbursements, and Expenses.',
                    'sections' => [
                        'Added' => [
                            'Fund Disbursement workflow supporting Cash, Bank Transfer, Cheque, and Mobile Banking with reference numbers, partial disbursements, and automatic Requisition status transition to Disbursed.',
                            'Expense recording modal with multi-file private invoice/receipt upload and Admin Verify/Flag review actions.',
                            'Polymorphic DocumentAttachment system with policy-authorized private downloads for Requisition supporting docs and Disbursement payment slips.',
                        ],
                    ],
                ],
                [
                    'version' => '0.2.0',
                    'date' => $releaseDate,
                    'phase' => 'Phase 2 — Fund Requisitions & Approvals',
                    'summary' => 'Added full Fund Requisition creation (Total Amount & Category-wise Breakdown) and Admin Review/Approval workflows with partial approval, revision returns, rejection remarks, notifications, and audit logging.',
                    'sections' => [
                        'Added' => [
                            'Dedicated Requisitions module (/requisitions) and in-project Requisition creation/review modals.',
                            'Support for both Total Amount requests and Category-wise Breakdown line items with server-side bcmath total calculation.',
                            'Admin Review panel supporting Full Approval, Partial Approval (up to requested amount), Return for Revision (moves to Draft for editing), and Rejection with mandatory remarks.',
                            'Database notifications (RequisitionSubmittedNotification, RequisitionReviewedNotification) and immutable audit trail entries for every requisition state change.',
                        ],
                    ],
                ],
                [
                    'version' => '0.1.0',
                    'date' => $releaseDate,
                    'phase' => 'Phase 1 — Core Foundation',
                    'summary' => 'Initial Phase 1 production-ready foundation delivering unified authentication, role-based access control, project-isolated financial schema, private receipt storage, immutable audit logging, and in-portal documentation.',
                    'sections' => [
                        'Added' => [
                            'Single unified login portal (/login) supporting Admin and Accountant roles via Laravel 12, Inertia.js, Vue 3, and Tailwind CSS.',
                            'Complete 14-table InnoDB MySQL/MariaDB schema using DECIMAL(15,2) monetary precision, explicit foreign keys, and composite indexes.',
                            'Core domain models and backed PHP Enums covering Projects, Assignments, Fund Requisitions, Reviews, Disbursements, Expenses, Private Attachments, Additional Fund Requests, Fund Returns, Settlements, Notifications, and Audit Logs.',
                            'Role-aware Dashboard, Projects directory and detail views, Financial Lifecycle Overview, Notification center, and User Profile management.',
                            'In-portal English Documentation (/documentation) covering Architecture, Admin & Accountant guides, Financial Lifecycle, and Laragon/phpMyAdmin Windows setup.',
                            'In-portal Changelog (/changelog) following Keep a Changelog v1.1.0 and Semantic Versioning 2.0.0.',
                        ],
                        'Changed' => [
                            'Standardized financial balance calculations in ProjectMetricsService using bcmath exact decimal arithmetic (Remaining Balance = Disbursed - Expensed - Returned).',
                            'Configured .env.example and database migrations for immediate compatibility with Laragon MySQL 8.4+, phpMyAdmin, and isolated SQLite automated testing.',
                        ],
                        'Security' => [
                            'Enforced strict Project Isolation via Eloquent visibleTo() scopes, Laravel Policies, scopeBindings(), and cross-project IDOR verification.',
                            'Configured non-public private filesystem disk (storage/app/private) with UUID filenames, SHA-256 checksums, authorized streaming downloads, and X-Content-Type-Options: nosniff.',
                            'Implemented active account enforcement (EnsureUserIsActive), login rate limiting (5 attempts/minute), session regeneration on login, session invalidation on logout, CSRF protection, and bcrypt password hashing.',
                            'Enforced append-only AuditLog immutability at both the Eloquent model level (LogicException on update/delete) and database schema level (no updated_at column).',
                        ],
                    ],
                ],
            ],
        ];
    }
}

<?php

namespace App\Enums;

enum SystemPermission: string
{
    case ViewDashboard = 'dashboard.view';

    case ManageUsers = 'users.manage';
    case ManageRoles = 'roles.manage';
    case ManageSettings = 'settings.manage';

    case ViewAllConsents = 'consents.view_all';
    case ManageOwnConsent = 'consents.manage_own';

    case ViewDataGovernance = 'data_governance.view';
    case ManageDataGovernance = 'data_governance.manage';

    case ViewAiFairness = 'ai_fairness.view';
    case ReviewAiFairness = 'ai_fairness.review';

    case ViewIntellectualProperty = 'ip.view';
    case ManageIntellectualProperty = 'ip.manage';

    case SubmitPrivacyIncident = 'incidents.submit';
    case ViewAllIncidents = 'incidents.view_all';
    case InvestigateIncidents = 'incidents.investigate';

    case ViewAccessLogs = 'access_logs.view';
    case ViewAuditLogs = 'audit_logs.view';
    case ViewReports = 'reports.view';

    /**
     * Get the human-readable label for the permission.
     */
    public function label(): string
    {
        return match ($this) {
            self::ViewDashboard => 'View Dashboard',
            self::ManageUsers => 'Manage Users',
            self::ManageRoles => 'Manage Roles & Permissions',
            self::ManageSettings => 'Manage System Settings',
            self::ViewAllConsents => 'View All Consent Records',
            self::ManageOwnConsent => 'Manage Own Consent',
            self::ViewDataGovernance => 'View Data Governance Records',
            self::ManageDataGovernance => 'Manage Data Governance Records',
            self::ViewAiFairness => 'View AI Fairness Records',
            self::ReviewAiFairness => 'Review AI Fairness Decisions',
            self::ViewIntellectualProperty => 'View Intellectual Property',
            self::ManageIntellectualProperty => 'Manage Intellectual Property',
            self::SubmitPrivacyIncident => 'Submit Privacy Incident',
            self::ViewAllIncidents => 'View All Privacy Incidents',
            self::InvestigateIncidents => 'Investigate & Resolve Incidents',
            self::ViewAccessLogs => 'View Access & Security Logs',
            self::ViewAuditLogs => 'View Audit Logs',
            self::ViewReports => 'View Compliance Reports',
        };
    }
}

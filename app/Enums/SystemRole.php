<?php

namespace App\Enums;

enum SystemRole: string
{
    case SystemAdmin = 'system_admin';
    case Dpo = 'dpo';
    case SecurityOfficer = 'security_officer';
    case Staff = 'staff';
    case RegularUser = 'regular_user';

    /**
     * Get the human-readable display label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::SystemAdmin => 'System Administrator',
            self::Dpo => 'Data Protection Officer',
            self::SecurityOfficer => 'IT / Security Officer',
            self::Staff => 'Staff / Employee',
            self::RegularUser => 'Regular User',
        };
    }

    /**
     * Get a short summary of the role's responsibilities.
     */
    public function description(): string
    {
        return match ($this) {
            self::SystemAdmin => 'Manages user accounts, assigns roles and permissions, configures system settings, and monitors system-wide activities.',
            self::Dpo => 'Reviews privacy policies, monitors consent records, handles privacy complaints, and oversees RA 10173 data protection compliance.',
            self::SecurityOfficer => 'Monitors system access, reviews security logs, investigates suspicious activities, and manages security incidents.',
            self::Staff => 'Manages authorized data records, processes user requests, submits privacy incident reports, and views assigned information.',
            self::RegularUser => 'Manages personal information, gives or withdraws consent, requests data access/correction, and submits privacy complaints.',
        };
    }

    /**
     * Get the Flux badge color associated with this role.
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::SystemAdmin => 'red',
            self::Dpo => 'purple',
            self::SecurityOfficer => 'amber',
            self::Staff => 'blue',
            self::RegularUser => 'zinc',
        };
    }

    /**
     * Get the default permissions assigned to this role.
     *
     * @return array<SystemPermission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::SystemAdmin => SystemPermission::cases(),
            self::Dpo => [
                SystemPermission::ViewDashboard,
                SystemPermission::ViewAllConsents,
                SystemPermission::ManageOwnConsent,
                SystemPermission::ViewDataGovernance,
                SystemPermission::ManageDataGovernance,
                SystemPermission::ViewAiFairness,
                SystemPermission::ReviewAiFairness,
                SystemPermission::ViewIntellectualProperty,
                SystemPermission::SubmitPrivacyIncident,
                SystemPermission::ViewAllIncidents,
                SystemPermission::InvestigateIncidents,
                SystemPermission::ViewAuditLogs,
                SystemPermission::ViewReports,
            ],
            self::SecurityOfficer => [
                SystemPermission::ViewDashboard,
                SystemPermission::ViewDataGovernance,
                SystemPermission::ViewAiFairness,
                SystemPermission::SubmitPrivacyIncident,
                SystemPermission::ViewAllIncidents,
                SystemPermission::InvestigateIncidents,
                SystemPermission::ViewAccessLogs,
                SystemPermission::ViewAuditLogs,
                SystemPermission::ViewReports,
            ],
            self::Staff => [
                SystemPermission::ViewDashboard,
                SystemPermission::ManageOwnConsent,
                SystemPermission::ViewDataGovernance,
                SystemPermission::ManageDataGovernance,
                SystemPermission::ViewAiFairness,
                SystemPermission::ViewIntellectualProperty,
                SystemPermission::ManageIntellectualProperty,
                SystemPermission::SubmitPrivacyIncident,
            ],
            self::RegularUser => [
                SystemPermission::ViewDashboard,
                SystemPermission::ManageOwnConsent,
                SystemPermission::SubmitPrivacyIncident,
            ],
        };
    }
}

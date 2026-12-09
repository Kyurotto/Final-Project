# Graph Report - Final-Project  (2026-12-09)

## Corpus Check
- 194 files · ~43,446 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 19, .example 1, .bak 1)

## Summary
- 967 nodes · 1447 edges · 120 communities (47 shown, 73 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 10 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `a9045507`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- FortifyServiceProvider.php
- Illuminate\Database\Schema\Blueprint
- Illuminate\Database\Eloquent\Model
- SystemPermission
- TeamRole
- CreateNewUser.php
- UserFactory.php
- package.json
- TestCase
- User
- TeamName.php
- TeamInvitation
- AuditLog
- TeamTest
- ProfileUpdateTest
- scripts
- composer.json
- AuthenticationTest
- PasswordResetTest.php
- require-dev
- SecurityTest
- TeamInvitationTest
- require
- EmailVerificationTest
- ⚡security.blade.php
- Logout.php
- config
- MCP Tools: code-review-graph
- MCP Tools: code-review-graph
- MCP Tools: code-review-graph
- MCP Tools: code-review-graph
- Livewire\Livewire
- Review Changes
- psr-4
- laravel
- ⚡intellectual-property.blade.php
- ⚡data-governance.blade.php
- Review Changes
- Build Graph
- Review Changes
- Review PR
- .codebuddy/skills/debug-issue/SKILL.md
- .codebuddy/skills/explore-codebase/SKILL.md
- .codebuddy/skills/refactor-safely/SKILL.md
- ⚡two-factor-setup-modal.blade.php
- .gemini/skills/debug-issue/SKILL.md
- .gemini/skills/explore-codebase/SKILL.md
- .gemini/skills/refactor-safely/SKILL.md
- ⚡ethics-guard-dashboard.blade.php
- .qoder/skills/debug-issue/SKILL.md
- .qoder/skills/explore-codebase/SKILL.md
- .qoder/skills/refactor-safely/SKILL.md
- Review Delta
- ⚡consents.blade.php
- ⚡edit.blade.php
- ⚡pending-invitations-modal.blade.php
- dashboard.blade.php
- ⚡reports.blade.php
- ⚡users.blade.php
- code-review-graph
- ⚡recovery-codes.blade.php
- header.blade.php
- sidebar.blade.php
- ⚡profile.blade.php
- Controller.php
- crg-session-start.sh
- crg-update.sh
- ⚡team-switcher.blade.php
- card.blade.php
- simple.blade.php
- split.blade.php
- ⚡incidents.blade.php
- ⚡appearance.blade.php
- ⚡delete-user-form.blade.php
- ⚡index.blade.php
- desktop-user-menu.blade.php
- SecurityTest.php
- SecurityAndReportingTest

## God Nodes (most connected - your core abstractions)
1. `User` - 63 edges
2. `Team` - 57 edges
3. `TestCase` - 39 edges
4. `TeamTest` - 26 edges
5. `SystemPermission` - 25 edges
6. `TeamRole` - 25 edges
7. `SystemRole` - 24 edges
8. `TeamInvitation` - 21 edges
9. `HasTeams` - 18 edges
10. `TeamPermission` - 14 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `SystemPermission`  [EXTRACTED]
  database/seeders/RolesAndPermissionsSeeder.php → app/Enums/SystemPermission.php
- `Team` --mixes_in--> `GeneratesUniqueTeamSlugs`  [EXTRACTED]
  app/Models/Team.php → app/Concerns/GeneratesUniqueTeamSlugs.php
- `User` --mixes_in--> `HasSystemRoles`  [EXTRACTED]
  app/Models/User.php → app/Concerns/HasSystemRoles.php
- `{closure#1}()` --references--> `SystemRole`  [EXTRACTED]
  app/Concerns/HasSystemRoles.php → app/Enums/SystemRole.php
- `{closure#3}()` --references--> `SystemRole`  [EXTRACTED]
  app/Concerns/HasSystemRoles.php → app/Enums/SystemRole.php

## Import Cycles
- None detected.

## Communities (120 total, 73 thin omitted)

### Community 0 - "FortifyServiceProvider.php"
Cohesion: 0.06
Nodes (24): {closure#2}(), EnsureHasPermission, EnsureHasRole, EnsureTeamMembership, SetTeamUrlDefaults, RedirectsToCurrentTeam, LoginResponse, PasskeyLoginResponse (+16 more)

### Community 1 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.05
Nodes (29): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}() (+21 more)

### Community 2 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.07
Nodes (13): AccessLog, AiDecisionRecord, ConsentRecord, DataRecord, FairnessReview, IntellectualProperty, Membership, Permission (+5 more)

### Community 3 - "SystemPermission"
Cohesion: 0.05
Nodes (31): {closure#1}(), {closure#3}(), HasSystemRoles, SystemPermission, InvestigateIncidents, ManageDataGovernance, ManageIntellectualProperty, ManageOwnConsent (+23 more)

### Community 4 - "TeamRole"
Cohesion: 0.06
Nodes (18): {closure#1}(), HasTeams, TeamPermissions, UserTeam, TeamPermission, AddMember, CancelInvitation, CreateInvitation (+10 more)

### Community 5 - "CreateNewUser.php"
Cohesion: 0.07
Nodes (9): {closure#1}(), CreateNewUser, ResetUserPassword, CreateTeam, PasswordValidationRules, ProfileValidationRules, AppServiceProvider, {closure#1}() (+1 more)

### Community 6 - "UserFactory.php"
Cohesion: 0.06
Nodes (4): GeneratesUniqueTeamSlugs, TeamFactory, TeamInvitationFactory, UserFactory

### Community 7 - "package.json"
Cohesion: 0.06
Nodes (32): dependencies, concurrently, @laravel/passkeys, laravel-vite-plugin, tailwindcss, @tailwindcss/vite, vite, vite-plus (+24 more)

### Community 8 - "TestCase"
Cohesion: 0.11
Nodes (8): PasswordConfirmationTest, RegistrationTest, DashboardTest, EthicsModulesTest, ExampleTest, PruneExpiredTeamInvitationsTest, TestCase, ExampleTest

### Community 9 - "User"
Cohesion: 0.11
Nodes (5): {closure#1}(), {closure#2}(), Team, User, TeamPolicy

### Community 10 - "TeamName.php"
Cohesion: 0.08
Nodes (4): {closure#1}(), {closure#2}(), TeamName, UniqueTeamInvitation

### Community 11 - "TeamInvitation"
Cohesion: 0.10
Nodes (3): TeamInvitation, AdminSecurityActivity, TeamInvitation

### Community 12 - "AuditLog"
Cohesion: 0.12
Nodes (4): AuditLog, DatabaseSeeder, CorePrivacyModulesTest, EthicsGuardFoundationTest

### Community 15 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 16 - "composer.json"
Cohesion: 0.17
Nodes (11): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, prefer-stable (+3 more)

### Community 19 - "require-dev"
Cohesion: 0.18
Nodes (11): require-dev, fakerphp/faker, larastan/larastan, laravel/boost, laravel/pail, laravel/pao, laravel/pint, laravel/sail (+3 more)

### Community 22 - "require"
Cohesion: 0.22
Nodes (9): require, laravel/chisel, laravel/fortify, laravel/framework, laravel/tinker, livewire/blaze, livewire/flux, livewire/livewire (+1 more)

### Community 24 - "⚡security.blade.php"
Cohesion: 0.25
Nodes (7): closeDeleteModal, confirmDelete({{ $passkey[, deletePasskey, disable, $dispatch(, pages, partials.settings-heading

### Community 26 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 27 - "MCP Tools: code-review-graph"
Cohesion: 0.33
Nodes (5): Key Tools, MCP Tools: code-review-graph, Verify in the source, When to use graph tools FIRST, Workflow

### Community 28 - "MCP Tools: code-review-graph"
Cohesion: 0.33
Nodes (5): Key Tools, MCP Tools: code-review-graph, Verify in the source, When to use graph tools FIRST, Workflow

### Community 29 - "MCP Tools: code-review-graph"
Cohesion: 0.33
Nodes (5): Key Tools, MCP Tools: code-review-graph, Verify in the source, When to use graph tools FIRST, Workflow

### Community 30 - "MCP Tools: code-review-graph"
Cohesion: 0.33
Nodes (5): Key Tools, MCP Tools: code-review-graph, Verify in the source, When to use graph tools FIRST, Workflow

### Community 32 - "Review Changes"
Cohesion: 0.40
Nodes (4): Output Format, Review Changes, Steps, Token Efficiency Rules

### Community 33 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 34 - "laravel"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 36 - "⚡intellectual-property.blade.php"
Cohesion: 0.40
Nodes (4): deleteAsset({{ $asset->id }}), cancelForm, startCreate, startEdit({{ $asset->id }})

### Community 37 - "⚡data-governance.blade.php"
Cohesion: 0.40
Nodes (4): deleteRecord({{ $record->id }}), cancelForm, startCreate, startEdit({{ $record->id }})

### Community 38 - "Review Changes"
Cohesion: 0.40
Nodes (4): Output Format, Review Changes, Steps, Token Efficiency Rules

### Community 39 - "Build Graph"
Cohesion: 0.40
Nodes (4): Build Graph, Notes, Steps, When to Use

### Community 40 - "Review Changes"
Cohesion: 0.40
Nodes (4): Output Format, Review Changes, Steps, Token Efficiency Rules

### Community 41 - "Review PR"
Cohesion: 0.40
Nodes (4): Output, Review PR, Steps, Tips

### Community 42 - ".codebuddy/skills/debug-issue/SKILL.md"
Cohesion: 0.50
Nodes (3): Debug Issue, Steps, Token Efficiency Rules

### Community 43 - ".codebuddy/skills/explore-codebase/SKILL.md"
Cohesion: 0.50
Nodes (3): Explore Codebase, Steps, Token Efficiency Rules

### Community 44 - ".codebuddy/skills/refactor-safely/SKILL.md"
Cohesion: 0.50
Nodes (3): Refactor Safely, Steps, Token Efficiency Rules

### Community 45 - "⚡two-factor-setup-modal.blade.php"
Cohesion: 0.50
Nodes (3): confirmTwoFactor, resetVerification, showVerificationIfNecessary

### Community 46 - ".gemini/skills/debug-issue/SKILL.md"
Cohesion: 0.50
Nodes (3): Debug Issue, Steps, Token Efficiency Rules

### Community 47 - ".gemini/skills/explore-codebase/SKILL.md"
Cohesion: 0.50
Nodes (3): Explore Codebase, Steps, Token Efficiency Rules

### Community 48 - ".gemini/skills/refactor-safely/SKILL.md"
Cohesion: 0.50
Nodes (3): Refactor Safely, Steps, Token Efficiency Rules

### Community 49 - "⚡ethics-guard-dashboard.blade.php"
Cohesion: 0.50
Nodes (3): markAdminNotificationRead(, markAllAdminNotificationsRead, openAdminNotification(

### Community 50 - ".qoder/skills/debug-issue/SKILL.md"
Cohesion: 0.50
Nodes (3): Debug Issue, Steps, Token Efficiency Rules

### Community 51 - ".qoder/skills/explore-codebase/SKILL.md"
Cohesion: 0.50
Nodes (3): Explore Codebase, Steps, Token Efficiency Rules

### Community 52 - ".qoder/skills/refactor-safely/SKILL.md"
Cohesion: 0.50
Nodes (3): Refactor Safely, Steps, Token Efficiency Rules

### Community 53 - "Review Delta"
Cohesion: 0.50
Nodes (3): Report, Review Delta, Steps

### Community 54 - "⚡consents.blade.php"
Cohesion: 0.50
Nodes (3): quickConsent(, $set(, withdrawConsent({{ $record->id }})

### Community 55 - "⚡edit.blade.php"
Cohesion: 0.50
Nodes (3): pages, partials.settings-heading, updateMember({{ $member[

### Community 64 - "sidebar.blade.php"
Cohesion: 0.50
Nodes (3): create-team-modal, partials.appearance-menu, partials.head

## Knowledge Gaps
- **97 isolated node(s):** `uvx`, `ViewDashboard`, `ManageUsers`, `ManageRoles`, `ManageSettings` (+92 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 497 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **73 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `FortifyServiceProvider.php`, `Illuminate\Database\Eloquent\Model`, `SystemPermission`, `TeamRole`, `CreateNewUser.php`, `UserFactory.php`, `TestCase`, `TeamName.php`, `AuditLog`, `PasswordResetTest.php`, `SecurityTest.php`, `EmailVerificationTest`, `Livewire\Livewire`?**
  _High betweenness centrality (0.101) - this node is a cross-community bridge._
- **What connects `uvx`, `ViewDashboard`, `ManageUsers` to the rest of the system?**
  _97 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `FortifyServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.06103286384976526 - nodes in this community are weakly interconnected._
- **Why does `Team` connect `User` to `FortifyServiceProvider.php`, `Illuminate\Database\Eloquent\Model`, `TeamRole`, `CreateNewUser.php`, `UserFactory.php`, `TestCase`, `TeamName.php`, `PasswordResetTest.php`, `Livewire\Livewire`?**
  _High betweenness centrality (0.060) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Schema\Blueprint` be split into smaller, more focused modules?**
  _Cohesion score 0.05179982440737489 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `TestCase` to `AuditLog`, `TeamTest`, `ProfileUpdateTest`, `AuthenticationTest`, `PasswordResetTest.php`, `SecurityAndReportingTest`, `SecurityTest.php`, `SecurityTest`, `EmailVerificationTest`, `TeamInvitationTest`, `Livewire\Livewire`?**
  _High betweenness centrality (0.037) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Model` be split into smaller, more focused modules?**
  _Cohesion score 0.06801346801346801 - nodes in this community are weakly interconnected._
# Unified local preview access

Use the [public landing page](http://localhost:8082/pgcps/) or open [sign-in](http://localhost:8082/pgcps/portal/index.php). Sign out before changing roles, or use separate browser profiles.

| Role | Synthetic email | Dashboard after signing in |
|---|---|---|
| Administrator | qa-administrator@example.test | [Dashboard](http://localhost:8082/pgcps/portal/v2/admin/accounts.php?view=dashboard) |
| Principal | qa-principal@example.test | [Dashboard](http://localhost:8082/pgcps/portal/v2/principal/index.php) |
| Teacher | qa-preview-teacher@example.test | [Overview](http://localhost:8082/pgcps/portal/v2/teacher/index.php) |
| Parent | qa-parent@example.test | [Overview](http://localhost:8082/pgcps/portal/v2/parent/index.php) |
| Student | qa-student@example.test | [Overview](http://localhost:8082/pgcps/portal/v2/student/index.php) |

Read the password in the matching role entry of `C:/XAMPP/htdocs/pgcps/storage/dev/qa-accounts.json` for Administrator, Principal, Parent and Student. Use the password in `C:/XAMPP/worktrees/pgcps-codex/storage/dev/grades-preview.json` for the demonstration Teacher. Both files are Git-ignored. The ordinary `qa-teacher@example.test` fixture remains separate.

The login checks still apply. The local preview selects a V2 destination for the five enabled, email-verified demonstration identities only after rechecking their current grants, assignments, family links or placement. Dashboard and record guards remain active. Other identities retain their previous destination behavior.

Port 8082 binds to loopback and serves the `v2/integration/unified-academic` worktree at `C:/XAMPP/worktrees/pgcps-codex`. It uses `baltimoreschool_dev` with notifications simulated. No fixture reload is required to review these workflows.

If the local Apache preview has stopped, start it with the existing configuration:

```powershell
& C:/XAMPP/apache/bin/httpd.exe -f C:/XAMPP/worktrees/pgcps-preview-local/httpd.conf
```

The five dashboard screenshots are in the integration worktree’s Git-ignored `storage/dev/portal-access-evidence/` directory.

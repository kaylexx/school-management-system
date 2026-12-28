<?php
declare(strict_types=1);

require_once __DIR__.'/admin_accounts.php';

/** One directory entry per identity, even when several schools authorize it. */
function admin_users_page(PDO $db, int $actor, array $schoolIds, string $search, ?int $role, ?bool $disabled, int $requested): array
{
    $queries = [];
    $bindings = [];
    foreach ($schoolIds as $school) {
        [$where, $params] = admin_directory_scope($actor, (int)$school, $search, $role, null, $disabled);
        $queries[] = "SELECT u.userID, ? AS school_id FROM usertable u WHERE $where";
        // An invitation is a read-only record. It never grants school membership.
        $queries[] = "SELECT u.userID, i.school_id FROM staff_activation_invitation i
            JOIN active_verified_school_grant g ON g.grant_id=i.grant_id AND g.school_id=i.school_id AND g.administrator_id=i.issuer_id
            JOIN usertable u ON u.userID=i.target_id AND BINARY i.email=BINARY u.email
            WHERE i.issuer_id=? AND i.school_id=? AND i.consumed_at IS NULL AND i.superseded_at IS NULL
              AND i.issued_at<=UTC_TIMESTAMP(6) AND i.expires_at>UTC_TIMESTAMP(6)
              AND u.email_verified=0 AND u.account_disabled=0 AND u.categoryID=2
              AND (? IS NULL OR u.categoryID=?) AND (? IS NULL OR u.account_disabled=?)
              AND LOCATE(?, CONCAT_WS(' ',u.firstName,u.surName,u.email))>0";
        array_push($bindings, (int)$school, ...$params);
        array_push($bindings, $actor, (int)$school, $role, $role, $disabled === null ? null : (int)$disabled, (int)$disabled, $search);
    }
    if (!$queries) {
        throw new SchoolScopeDenied();
    }
    // Only the page's eight records need names and addresses.
    $visible = implode(' UNION ALL ', $queries);
    $total = (int)school_query($db, "SELECT COUNT(DISTINCT userID) FROM ($visible) visible", $bindings)->fetchColumn();
    $last = max(1,(int)ceil($total / ADMIN_USERS_PAGE_SIZE));
    $page = max(1,min($last,$requested));
    $offset = ($page-1)*ADMIN_USERS_PAGE_SIZE;
    $rows = school_query($db, "SELECT u.userID,u.firstName,u.surName,u.email,u.categoryID,u.account_disabled,u.email_verified,
            matched.school_id,
            (SELECT MAX(i.invitation_id) FROM staff_activation_invitation i
             WHERE i.target_id=u.userID AND i.school_id=matched.school_id AND i.issuer_id=?
             AND i.consumed_at IS NULL AND i.superseded_at IS NULL AND i.expires_at>UTC_TIMESTAMP(6)
             AND i.issued_at<=UTC_TIMESTAMP(6) AND BINARY i.email=BINARY u.email AND u.email_verified=0) AS invitation_id
        FROM (SELECT userID,MIN(school_id) AS school_id FROM ($visible) visible GROUP BY userID) matched
        JOIN usertable u ON u.userID=matched.userID
        ORDER BY u.surName,u.firstName,u.userID LIMIT ".ADMIN_USERS_PAGE_SIZE." OFFSET ".$offset, [$actor,...$bindings])->fetchAll(PDO::FETCH_ASSOC);
    return [$rows,$total,$page,$last];
}

/** Only read an invitation issued for this exact account in a currently authorized school. */
function admin_current_invitation(PDO $db, int $actor, int $school, int $target): ?array
{
    return school_query($db, 'SELECT i.invitation_id,i.issued_at,i.expires_at,u.firstName,u.surName,u.email,u.categoryID,u.userID,u.account_disabled,u.email_verified,u.created_at,u.middleName,u.phone AS contact_phone
        FROM staff_activation_invitation i
        JOIN active_verified_school_grant g ON g.grant_id=i.grant_id AND g.administrator_id=i.issuer_id AND g.school_id=i.school_id
        JOIN usertable u ON u.userID=i.target_id AND BINARY u.email=BINARY i.email
        WHERE i.issuer_id=? AND i.school_id=? AND i.target_id=? AND u.email_verified=0 AND u.account_disabled=0 AND u.categoryID=2
        AND i.consumed_at IS NULL AND i.superseded_at IS NULL
        AND i.issued_at<=UTC_TIMESTAMP(6) AND i.expires_at>UTC_TIMESTAMP(6)
        ORDER BY i.invitation_id DESC LIMIT 1',[$actor,$school,$target])->fetch(PDO::FETCH_ASSOC) ?: null;
}

// The id in the confirmation form binds cancellation to one issuance, even after a resend.
function admin_cancel_invitation(PDO $db, int $actor, int $school, int $target, int $id): void
{
    school_transaction($db,[$actor,$target],static function () use ($db,$actor,$school,$target,$id): void {
        $invitation = admin_current_invitation($db,$actor,$school,$target);
        if (!$invitation || (int)$invitation['invitation_id'] !== $id) {
            throw new SchoolScopeDenied();
        }
        $updated = school_query($db,'UPDATE staff_activation_invitation i
            JOIN active_verified_school_grant g ON g.grant_id=i.grant_id
            AND g.administrator_id=i.issuer_id AND g.school_id=i.school_id
            SET i.superseded_at=UTC_TIMESTAMP(6)
            WHERE i.invitation_id=? AND i.target_id=? AND i.school_id=? AND i.issuer_id=?
            AND i.consumed_at IS NULL AND i.superseded_at IS NULL AND i.expires_at>UTC_TIMESTAMP(6)',
            [$id,$target,$school,$actor])->rowCount();
        if ($updated !== 1) {
            throw new SchoolScopeDenied();
        }
    });
}
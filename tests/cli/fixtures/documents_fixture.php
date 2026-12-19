<?php
declare(strict_types=1);

/*
 * V2-12 fixture helpers (dev database only): fictional PDF files, fictional parents with an approved
 * family link, and removal of every document made after a recorded floor with its stored files.
 */

require_once __DIR__ . '/../../../portal/lib/documents.php';

/** A small valid one-page PDF with one fictional line of text; returns the document_store_file() input. */
function bs2_fixture_pdf(string $dir, string $name, string $line): array
{
    $line = preg_replace('/[^A-Za-z0-9 .,:\-]/', '', $line) ?? 'Fictional document';
    $stream = "BT /F1 18 Tf 72 720 Td ($line) Tj ET\nBT /F1 11 Tf 72 690 Td (Fictional development document. Not a school record.) Tj ET";
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
        '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream",
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ];
    $pdf = "%PDF-1.4\n";
    $offsets = [];
    foreach ($objects as $i => $o) {
        $offsets[] = strlen($pdf);
        $pdf .= ($i + 1) . " 0 obj\n" . $o . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
    foreach ($offsets as $off) {
        $pdf .= sprintf("%010d 00000 n \n", $off);
    }
    $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
    $path = $dir . '/' . bin2hex(random_bytes(6));
    file_put_contents($path, $pdf);
    return ['tmp' => $path, 'name' => $name, 'size' => strlen($pdf)];
}

/** A fictional parent (random password, never kept) with an approved verified link to $student; [parent, request]. */
function bs2_fixture_family(PDO $db, int $principal, int $school, int $student, string $email, string $ref): array
{
    school_query($db, "INSERT INTO usertable(email,password,email_verified,categoryID,firstName,surName,middleName,phone,gender,title,schoolID)
        VALUES (?,?,1,4,'Fixture','Parent','','','','',?)", [$email, hash_password(bin2hex(random_bytes(12))), $school]);
    $parent = (int) $db->lastInsertId();
    school_query($db, "INSERT INTO parent_link_requests(parentID,studentID,relationship) VALUES (?,?,'Parent')", [$parent, $student]);
    $request = (int) $db->lastInsertId();
    school_review($db, $principal, $request, 'approved', 'school_record', $ref);
    return [$parent, $request];
}

/** Remove documents made after $floor (with files), the given family links and parents, and the district rules of $org when $rules. */
function bs2_fixture_documents_drop(PDO $db, int $floor, array $parents, array $links, ?int $org, bool $rules = true): void
{
    $keys = school_query($db, 'SELECT DISTINCT storage_key FROM document_version WHERE document_id>?', [$floor])->fetchAll(PDO::FETCH_COLUMN);
    school_query($db, 'DELETE FROM document_access WHERE document_id>?', [$floor]);
    school_query($db, 'DELETE FROM document_event WHERE document_id>?', [$floor]);
    school_query($db, 'DELETE t FROM document_target t JOIN document_version v ON v.version_id=t.version_id WHERE v.document_id>?', [$floor]);
    school_query($db, "UPDATE document SET current_version_id=NULL, released_version_id=NULL, state='draft' WHERE document_id>?", [$floor]);
    school_query($db, 'DELETE FROM document_version WHERE document_id>?', [$floor]);
    school_query($db, 'DELETE FROM document WHERE document_id>?', [$floor]);
    foreach ($keys as $k) {
        if (!document_key_used($db, (string) $k)) {
            @unlink(document_storage_path((string) $k));
        }
    }
    if ($org !== null && $rules) {
        school_query($db, 'DELETE FROM document_rule_change WHERE organization_id=?', [$org]);
        school_query($db, 'DELETE FROM document_rule WHERE organization_id=?', [$org]);
    }
    foreach ($links as $l) {
        school_query($db, 'DELETE FROM studentparenttable WHERE (parentid, studentID) IN (SELECT parentID, studentID FROM parent_link_requests WHERE requestID=?)', [$l]);
        school_query($db, 'DELETE FROM parent_relationship_verification WHERE request_id=?', [$l]);
        school_query($db, 'DELETE FROM parent_link_requests WHERE requestID=?', [$l]);
    }
    foreach ($parents as $p) {
        school_query($db, "DELETE FROM usertable WHERE userID=? AND categoryID=4 AND email LIKE 'qa-doc-%@example.test'", [$p]);
    }
}

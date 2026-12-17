<?php
/**
 * Baltimore Schools 2.0: synthetic development dataset (B1-07).
 *
 * Loaded by `php database/migrate.php seed` (or `fresh --yes`); never run directly or over HTTP.
 * Every record is fictional:
 *   - names are combined from generic first-name and surname lists;
 *   - emails use only the reserved example.test domain;
 *   - phones use only the fictional 555-01xx exchange (with 410/443/667 area codes);
 *   - addresses and dates of birth are generated.
 * Nothing is read from the original `baltimoreschool` database or from the SQL export's rows.
 *
 * The password for every seed account comes from dev.seed_password in config/app.local.php
 * (git-ignored). It is never written to the repository, to logs or to the generated account list.
 *
 * Determinism: a fixed random seed is used, so the same records are produced on every run.
 * Dates are relative to the day the seed runs ("anchor"), so dashboards always show the
 * last six weeks of school days and today's partial attendance.
 */
declare(strict_types=1);

const SEED_RANDOM = 20261211;
const SEED_ACCOUNT_LIST = 'storage/dev/seed_accounts.md';

/** School timetable used everywhere (matches the period labels in teacher/attendance.php). */
const SEED_PERIODS = [
    '1st' => ['08:00:00', '09:00:00'],
    '2nd' => ['09:15:00', '10:15:00'],
    '3rd' => ['10:30:00', '11:30:00'],
    '4th' => ['12:15:00', '13:15:00'],
    '5th' => ['13:30:00', '14:30:00'],
];
const SEED_DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

const SEED_FIRST = ['Avery', 'Jordan', 'Riley', 'Morgan', 'Quinn', 'Rowan', 'Skyler', 'Emerson', 'Finley', 'Harper',
    'Kai', 'Lennon', 'Marlowe', 'Nico', 'Oakley', 'Parker', 'Reese', 'Sage', 'Tatum', 'Wren', 'Ari', 'Blair',
    'Camden', 'Dakota', 'Ellis', 'Hollis', 'Indigo', 'Jules', 'Kendall', 'Lane', 'Milan', 'Noel', 'Onyx', 'Peyton',
    'Remy', 'Shiloh', 'Teagan', 'Umi', 'Vesper', 'Winter', 'Zion', 'Amani', 'Bodhi', 'Cove', 'Dallas', 'Eden',
    'Frankie', 'Gray', 'Haven', 'Ira', 'Jessie', 'Kit', 'Lyric', 'Marley', 'Nova', 'Ocean', 'Phoenix', 'Rain',
    'Sasha', 'True'];
const SEED_LAST = ['Ashdown', 'Brightwater', 'Calloway', 'Dunmore', 'Everhart', 'Fairbank', 'Glenhaven', 'Holloway',
    'Ironwood', 'Juniper', 'Kingsley', 'Larkspur', 'Merriweather', 'Northcott', 'Oakridge', 'Pemberton', 'Quill',
    'Ravenscroft', 'Stillwater', 'Thornbury', 'Underhill', 'Valemont', 'Westbrook', 'Yarrow', 'Ashcombe',
    'Briarwood', 'Copperfield', 'Driftwood', 'Elmstead', 'Foxglove', 'Greystone', 'Hearthstone', 'Kestrel',
    'Lindenfield', 'Moorland', 'Nettlefield', 'Orchard', 'Primrose', 'Sorrel', 'Wildermuth'];

function seed_rand(int $min, int $max): int
{
    return mt_rand($min, $max);
}

function seed_chance(float $p): bool
{
    return mt_rand() / mt_getrandmax() < $p;
}

function seed_pick(array $items)
{
    return $items[array_rand($items)];
}

final class Seeder
{
    private PDO $pdo;
    private string $legacyHash;
    private string $modernHash;
    private DateTimeImmutable $anchor;
    private int $phoneSeq = 0;
    private int $nameSeq = 0;
    /** @var array<int, array{role:string,email:string,name:string,school:string,note:string}> */
    private array $accounts = [];
    public array $counts = [];

    public function __construct(PDO $pdo, string $password)
    {
        $this->pdo = $pdo;
        // The current login (portal/login.php) only accepts the legacy MD5 format, so seed accounts
        // use it until B1-10 upgrades hashes on first login. One account uses bcrypt on purpose,
        // reproducing the accounts created by the principal pages (see database/README.md).
        $this->legacyHash = md5($password);
        $this->modernHash = password_hash($password, PASSWORD_DEFAULT);
        $this->anchor = new DateTimeImmutable('today');
    }

    private function exec(string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $this->pdo->lastInsertId();
    }

    private function count(string $table, int $n = 1): void
    {
        $this->counts[$table] = ($this->counts[$table] ?? 0) + $n;
    }

    private function phone(): string
    {
        $n = $this->phoneSeq++;
        $area = ['410', '443', '667'][intdiv($n, 100) % 3];
        return sprintf('%s-555-01%02d', $area, $n % 100);
    }

    private function name(): array
    {
        $n = $this->nameSeq++;
        return [SEED_FIRST[($n * 7) % count(SEED_FIRST)], SEED_LAST[($n * 11 + intdiv($n, count(SEED_FIRST))) % count(SEED_LAST)]];
    }

    private function date(int $offsetDays): string
    {
        return $this->anchor->modify(($offsetDays >= 0 ? '+' : '') . $offsetDays . ' days')->format('Y-m-d');
    }

    /** Create a usertable row; returns userID. */
    public function user(int $category, string $email, int $school, array $extra = []): int
    {
        [$first, $last] = $extra['name'] ?? $this->name();
        $gender = $extra['gender'] ?? seed_pick(['Male', 'Female']);
        $title = $extra['title'] ?? ($category === 5 ? '' : ($gender === 'Male' ? 'Mr.' : 'Ms.'));
        $id = $this->exec(
            'INSERT INTO usertable (email, surName, firstName, middleName, phone, categoryID, gender, title,
                dateOfBirth, address, password, logincount, schoolID, email_verified, verification_token, verification_expiry)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?)',
            [
                $email, $last, $first, '', $extra['phone'] ?? $this->phone(), $category, $gender, $title,
                $extra['dob'] ?? null, $extra['address'] ?? sprintf('%d Demo Lane, Example City', seed_rand(10, 999)),
                ($extra['bcrypt'] ?? false) ? $this->modernHash : $this->legacyHash, $school,
                $extra['verified'] ?? 1, null, $extra['expiry'] ?? null,
            ]
        );
        $this->count('usertable');
        $roles = [1 => 'Administrator', 2 => 'Principal', 3 => 'Teacher', 4 => 'Parent', 5 => 'Student'];
        $this->accounts[$id] = [
            'role' => $roles[$category], 'email' => $email, 'name' => "$first $last",
            'school' => (string) $school, 'note' => $extra['note'] ?? '',
        ];
        return $id;
    }

    public function note(int $userID, string $note): void
    {
        $this->accounts[$userID]['note'] = trim($this->accounts[$userID]['note'] . '; ' . $note, '; ');
    }

    public function run(): void
    {
        mt_srand(SEED_RANDOM);
        $this->pdo->beginTransaction();
        try {
            $this->lookups();
            $s1 = $this->school(1, 'Harbor Point Demo School', 'Example City (fictional)');
            $s2 = $this->school(2, 'Northgate Demo School', 'Example Town (fictional)');

            $this->user(1, 'admin1@example.test', $s1, ['note' => 'administrator']);
            $principal1 = $this->user(2, 'principal1@example.test', $s1, ['note' => 'principal of school 1']);
            $principal2 = $this->user(2, 'principal2@example.test', $s2, ['note' => 'principal of school 2 (isolation tests)']);
            $this->exec('UPDATE schooltable SET principal = ? WHERE schoolID = ?', [$principal1, $s1]);
            $this->exec('UPDATE schooltable SET principal = ? WHERE schoolID = ?', [$principal2, $s2]);

            // ---- School 1: grades 6-8 (classID/gradeID 1-3), five subjects each ----------------
            $t = [];
            foreach (range(1, 7) as $i) {
                $t[$i] = $this->user(3, "teacher$i@example.test", $s1);
            }
            $this->note($t[7], 'no classes or students (empty states)');
            $subjectsS1 = [
                // name, code prefix, teacher per grade [g6, g7, g8]
                ['Mathematics', 'MATH', [$t[1], $t[1], $t[5]]],
                ['English Language Arts', 'ELA', [$t[2], $t[2], $t[5]]],
                ['Science', 'SCI', [$t[3], $t[3], $t[3]]],
                ['Social Studies', 'SOC', [$t[4], $t[4], $t[4]]],
                ['Visual Arts', 'ART', [$t[6], $t[6], $t[6]]],
            ];
            $this->note($t[1], 'Math grades 6-7; roster disjoint from teacher5');
            $this->note($t[5], 'Math + ELA grade 8; roster disjoint from teacher1');
            $classesS1 = [1 => 6, 2 => 7, 3 => 8]; // classID => grade level
            $timetable1 = $this->timetable($classesS1, $subjectsS1);

            $students1 = [];
            $n = 0;
            foreach ($classesS1 as $classID => $grade) {
                for ($i = 0; $i < 20; $i++) {
                    $n++;
                    $students1[] = $this->student("student$n@example.test", $s1, $classID, $grade);
                }
            }
            // ---- School 2: one class, two teachers (isolation tests) ---------------------------
            $t8 = $this->user(3, 'teacher8@example.test', $s2, ['note' => 'school 2']);
            $t9 = $this->user(3, 'teacher9@example.test', $s2, ['note' => 'school 2']);
            $subjectsS2 = [
                ['Mathematics', 'NG-MATH', [$t8]], ['English Language Arts', 'NG-ELA', [$t8]],
                ['Science', 'NG-SCI', [$t9]], ['Social Studies', 'NG-SOC', [$t9]], ['Visual Arts', 'NG-ART', [$t9]],
            ];
            $timetable2 = $this->timetable([4 => 6], $subjectsS2);
            $students2 = [];
            for ($i = 0; $i < 6; $i++) {
                $n++;
                $students2[] = $this->student("student$n@example.test", $s2, 4, 6);
            }

            $this->rosters(array_merge($timetable1, $timetable2), array_merge($students1, $students2));
            $this->families($students1, $students2, $s1, $s2, $principal1, $principal2);
            $this->special($s1, $students1, $principal1);
            $this->assessment(array_merge($students1, $students2));
            $this->attendance(array_merge($timetable1, $timetable2), array_merge($students1, $students2), $t[1]);
            $this->messages($students1);
            $this->events($principal1);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function lookups(): void
    {
        foreach ([1 => 'Administrator', 2 => 'Principal', 3 => 'Teacher', 4 => 'Parent', 5 => 'Student'] as $id => $name) {
            $this->exec('INSERT INTO categorytable (categoryID, category) VALUES (?, ?)', [$id, $name]);
            $this->exec('INSERT INTO userrole (roleid, rolename) VALUES (?, ?)', [$id, $name]);
            $this->count('categorytable');
            $this->count('userrole');
        }
        foreach ([1 => 'Male', 2 => 'Female'] as $id => $g) {
            $this->exec('INSERT INTO gendertable (genderID, gender) VALUES (?, ?)', [$id, $g]);
            $this->count('gendertable');
        }
        // classtable and gradetable share IDs here (the legacy data used diverging IDs; UD-03).
        foreach ([1 => 'Grade 6', 2 => 'Grade 7', 3 => 'Grade 8', 4 => 'Grade 6 (NG)'] as $id => $label) {
            $this->exec('INSERT INTO classtable (classID, className) VALUES (?, ?)', [$id, $label]);
            $this->count('classtable');
        }
        foreach ([1 => 'Grade 6', 2 => 'Grade 7', 3 => 'Grade 8'] as $id => $label) {
            $this->exec('INSERT INTO gradetable (gradeID, gradeName) VALUES (?, ?)', [$id, $label]);
            $this->count('gradetable');
        }
        foreach (['A', 'B'] as $i => $s) {
            $this->exec('INSERT INTO sectiontable (sectionID, sectionName) VALUES (?, ?)', [$i + 1, "Section $s"]);
            $this->count('sectiontable');
        }
        foreach (['2025-2026', '2026-2027'] as $i => $y) {
            $this->exec('INSERT INTO schoolyeartable (yearID, yearName) VALUES (?, ?)', [$i + 1, $y]);
            $this->count('schoolyeartable');
        }
        foreach (range(1, 4) as $q) {
            $this->exec('INSERT INTO termtable (termID, term) VALUES (?, ?)', [$q, "Quarter $q"]);
            $this->count('termtable');
        }
    }

    private function school(int $id, string $name, string $location): int
    {
        $this->exec(
            'INSERT INTO schooltable (schoolID, schoolName, location, principal, phone, fax, website) VALUES (?, ?, ?, 0, ?, ?, ?)',
            [$id, $name, $location, 5550100 + $id, 5550150 + $id, "https://school$id.example.test"]
        );
        $this->count('schooltable');
        return $id;
    }

    /** @return array{id:int, classID:int, grade:int, profile:string, parents:int[]} */
    private function student(string $email, int $school, int $classID, int $grade): array
    {
        // Ages: grade 6 = born 2014-15, grade 7 = 2013-14, grade 8 = 2012-13.
        $year = 2026 - $grade - 6 + seed_rand(0, 1);
        $dob = sprintf('%04d-%02d-%02d', $year, seed_rand(1, 12), seed_rand(1, 28));
        $address = sprintf('%d Example Street, Example City', seed_rand(10, 999));
        $id = $this->user(5, $email, $school, ['dob' => $dob, 'address' => $address]);
        $this->exec(
            'INSERT INTO student (studentID, dateOfBirth, email, address, phone, classID, gradeID, schoolyear)
             VALUES (?, ?, ?, ?, ?, ?, ?, 2026)',
            [$id, $dob, $email, $address, null, $classID, min($classID, 3)]
        );
        $this->count('student');
        return ['id' => $id, 'classID' => $classID, 'grade' => $grade, 'profile' => 'typical', 'parents' => []];
    }

    /**
     * Build subjects and a clash-free weekly timetable for the given classes.
     * @return array<int, array{teacherID:int, classID:int, subjectID:int, day:string, period:string}>
     */
    private function timetable(array $classes, array $subjects): array
    {
        $rows = [];
        $classIndex = 0;
        foreach ($classes as $classID => $grade) {
            $subjectIDs = [];
            foreach ($subjects as $k => [$name, $code, $teachers]) {
                $teacher = $teachers[$classIndex] ?? $teachers[0];
                $subjectIDs[$k] = [$this->exec(
                    'INSERT INTO subjects (subjectName, subjectCode, credits, gradeID, teacherID) VALUES (?, ?, ?, ?, ?)',
                    [$name, $code . $grade, $k < 4 ? 2 : 1, min($classID, 3), $teacher]
                ), $teacher];
                $this->count('subjects');
            }
            // Subject at (day d, period p) for class c = (p + d + 2c) mod 5: different classes never
            // share a subject in the same slot, so a teacher of one subject across grades never clashes.
            foreach (SEED_DAYS as $d => $day) {
                $p = 0;
                foreach (SEED_PERIODS as $period => [$start, $end]) {
                    [$subjectID, $teacher] = $subjectIDs[($p + $d + 2 * $classIndex) % 5];
                    $this->exec(
                        'INSERT INTO teacherschedule (teacherID, classID, subjectID, dayOfWeek, period, startTime, endTime,
                            room, status, createdBy, createdDate)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'active\', NULL, NOW())',
                        [$teacher, $classID, $subjectID, $day, $period, $start, $end, 'Room ' . (100 + $classID)]
                    );
                    $this->count('teacherschedule');
                    $rows[] = ['teacherID' => $teacher, 'classID' => $classID, 'subjectID' => $subjectID,
                        'day' => $day, 'period' => $period, 'start' => $start, 'end' => $end];
                    $p++;
                }
            }
            $classIndex++;
        }
        return $rows;
    }

    private function rosters(array $timetable, array $students): void
    {
        $pairs = [];
        $byClass = [];
        foreach ($students as $s) {
            $byClass[$s['classID']][] = $s;
        }
        foreach ($timetable as $slot) {
            foreach ($byClass[$slot['classID']] ?? [] as $s) {
                $pairs[$slot['teacherID'] . ':' . $s['id']] = [$slot['teacherID'], $s['id']];
                // Student timetable (the parent and student portals read studentschedule directly).
                $this->exec(
                    'INSERT INTO studentschedule (studentID, classID, subjectID, dayOfWeek, period, startTime, endTime, enrolledDate, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'enrolled\')',
                    [$s['id'], $slot['classID'], $slot['subjectID'], $slot['day'], $slot['period'], $slot['start'], $slot['end'], '2026-08-31']
                );
                $this->count('studentschedule');
            }
        }
        foreach ($pairs as [$teacher, $student]) {
            $this->exec('INSERT INTO teacherstudenttable (studentID, teacherID) VALUES (?, ?)', [$student, $teacher]);
            $this->count('teacherstudenttable');
        }
        $enrolled = [];
        foreach ($timetable as $slot) {
            foreach ($byClass[$slot['classID']] ?? [] as $s) {
                $key = $s['id'] . ':' . $slot['subjectID'];
                if (isset($enrolled[$key])) {
                    continue;
                }
                $enrolled[$key] = true;
                $this->exec(
                    'INSERT INTO student_subjects (studentID, subjectID, academicYear, semester, enrollmentDate, status)
                     VALUES (?, ?, \'2026-2027\', \'Fall\', \'2026-08-31\', \'active\')',
                    [$s['id'], $slot['subjectID']]
                );
                $this->count('student_subjects');
            }
        }
    }

    private function parentAccount(int $n, int $school, string $note = '', array $extra = []): int
    {
        $id = $this->user(4, "parent$n@example.test", $school, $extra + ['note' => $note]);
        $this->exec('INSERT INTO parent (parentID, apartment, street, city, zip) VALUES (?, \'\', ?, 0, 0)', [$id, seed_rand(10, 999)]);
        $this->count('parent');
        return $id;
    }

    private function link(int $parent, array &$student, string $relationship, int $principal): void
    {
        $this->exec('INSERT INTO studentparenttable (studentID, parentid) VALUES (?, ?)', [$student['id'], $parent]);
        $this->count('studentparenttable');
        // Approval history for the link (D-013): approved by the principal some weeks ago.
        $this->exec(
            'INSERT INTO parent_link_requests (parentID, studentID, relationship, status, requested_at, decided_at, decided_by)
             VALUES (?, ?, ?, \'approved\', ?, ?, ?)',
            [$parent, $student['id'], $relationship, $this->date(-60) . ' 09:00:00', $this->date(-58) . ' 14:00:00', $principal]
        );
        $this->count('parent_link_requests');
        if ($student['parents'] === []) {
            // Legacy code also keeps the first guardian on the student's rows.
            $name = $this->accounts[$parent]['name'];
            $this->exec('UPDATE usertable SET parentName = ?, relationship = ? WHERE userID = ?', [$name, $relationship, $student['id']]);
            $this->exec('UPDATE student SET parentName = ?, relationship = ? WHERE studentID = ?', [$name, $relationship, $student['id']]);
        }
        $student['parents'][] = $parent;
    }

    private function request(int $parent, int $studentID, string $status, ?int $principal, string $relationship = 'Guardian'): void
    {
        $decided = $status === 'pending' ? null : $this->date(-2) . ' 11:00:00';
        $this->exec(
            'INSERT INTO parent_link_requests (parentID, studentID, relationship, status, requested_at, decided_at, decided_by, decision_note)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$parent, $studentID, $relationship, $status, $this->date(-seed_rand(1, 6)) . ' 18:30:00', $decided,
                $status === 'pending' ? null : $principal, $status === 'rejected' ? 'Synthetic: relationship could not be confirmed' : null]
        );
        $this->count('parent_link_requests');
    }

    private function families(array &$s1, array &$s2, int $school1, int $school2, int $principal1, int $principal2): void
    {
        $rel = ['Mother', 'Father', 'Guardian', 'Grandparent'];
        $p = 0;
        // Students 55-59 (index) have no approved parent: "no parent contact" cases.
        // Siblings: students 20 and 21 share a parent with students 0 and 1; 40 and 41 with 2 and 3.
        $siblingOf = [20 => 0, 21 => 1, 40 => 2, 41 => 3];
        $parentOf = [];
        foreach ($s1 as $i => &$student) {
            if ($i >= 55) {
                continue;
            }
            if (isset($siblingOf[$i])) {
                $parent = $parentOf[$siblingOf[$i]];
                $this->link($parent, $student, $this->accountsRel($parent), $principal1);
                $this->note($parent, 'two children');
                continue;
            }
            $p++;
            $relationship = $rel[$i % 4];
            $noPhone = in_array($i, [14, 33], true);
            $parent = $this->parentAccount($p, $school1, $noPhone ? 'no phone number (SMS not possible)' : '', $noPhone ? ['phone' => ''] : []);
            $this->rels[$parent] = $relationship;
            $parentOf[$i] = $parent;
            $this->link($parent, $student, $relationship, $principal1);
            if ($i >= 5 && $i <= 12) {               // second guardian
                $p++;
                $second = $this->parentAccount($p, $school1, 'second guardian');
                $this->rels[$second] = 'Guardian';
                $this->link($second, $student, 'Guardian', $principal1);
            }
        }
        unset($student);
        // Pending and rejected requests (D-013 workflow, B1-12).
        $p++;
        $pendingOnly = $this->parentAccount($p, $school1, 'pending link request only (no approved child)');
        $this->request($pendingOnly, $s1[55]['id'], 'pending', null, 'Mother');
        $p++;
        $pendingOnly2 = $this->parentAccount($p, $school1, 'pending link request only (no approved child)');
        $this->request($pendingOnly2, $s1[56]['id'], 'pending', null, 'Father');
        $p++;
        $rejected = $this->parentAccount($p, $school1, 'rejected link request');
        $this->request($rejected, $s1[57]['id'], 'rejected', $principal1);
        $this->request($parentOf[30], $s1[31]['id'], 'pending', null, 'Guardian');
        $this->note($parentOf[30], 'one approved child + one pending request');
        // School 2 families.
        foreach ($s2 as $i => &$student) {
            if ($i >= 4) {
                continue;
            }
            $p++;
            $parent = $this->parentAccount($p, $school2, 'school 2');
            $this->link($parent, $student, 'Mother', $principal2);
        }
        unset($student);
    }

    private array $rels = [];

    private function accountsRel(int $parent): string
    {
        return $this->rels[$parent] ?? 'Guardian';
    }

    private function special(int $school1, array &$students1, int $principal1): void
    {
        // Unverified registrations (email verification flow); their codes have expired.
        $this->user(4, 'parent.unverified@example.test', $school1, [
            'verified' => 0, 'expiry' => $this->date(-1) . ' 08:00:00', 'note' => 'email not verified',
        ]);
        $this->user(5, 'student.unverified@example.test', $school1, [
            'verified' => 0, 'expiry' => $this->date(-1) . ' 08:00:00', 'dob' => '2014-05-05',
            'note' => 'email not verified; no student row, class or schedule',
        ]);
        // Account in the format the principal pages create (bcrypt); the current login cannot verify it.
        $this->user(4, 'parent.bcrypt@example.test', $school1, [
            'bcrypt' => true, 'note' => 'bcrypt hash like principal-created accounts: CANNOT sign in until B1-10',
        ]);
        // Attendance profiles for dashboard alerts.
        foreach ([3, 24, 44, 58] as $i) {
            $students1[$i]['profile'] = 'chronic';
            $this->note($students1[$i]['id'], 'chronic absence (>20% of the last 30 days)');
        }
        foreach ([7, 27, 47] as $i) {
            $students1[$i]['profile'] = 'late';
            $this->note($students1[$i]['id'], 'frequently late');
        }
        foreach ([9, 29, 49] as $i) {
            $students1[$i]['profile'] = 'at_risk';
            $this->note($students1[$i]['id'], 'average grade below 70%');
        }
        foreach ([55, 56, 57, 58, 59] as $i) {
            $this->note($students1[$i]['id'], 'no approved parent');
        }
    }

    private function assessment(array $students): void
    {
        $types = ['homework', 'quiz', 'test', 'project', 'homework', 'lab'];
        $points = ['homework' => 20, 'quiz' => 50, 'test' => 100, 'project' => 100, 'lab' => 50];
        $subjects = $this->pdo->query('SELECT subjectID, gradeID, subjectName FROM subjects ORDER BY subjectID')->fetchAll(PDO::FETCH_ASSOC);
        $bySubject = [];
        foreach ($this->pdo->query('SELECT studentID, subjectID FROM student_subjects')->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $bySubject[(int) $row['subjectID']][] = (int) $row['studentID'];
        }
        $profile = [];
        $ability = [];
        foreach ($students as $s) {
            $profile[$s['id']] = $s['profile'];
            $ability[$s['id']] = $s['profile'] === 'at_risk' ? seed_rand(55, 66) : seed_rand(72, 95);
        }
        foreach ($subjects as $subject) {
            foreach ($types as $k => $type) {
                $due = -49 + $k * 11;                      // spread from 7 weeks ago to ~1 week ahead
                $total = $points[$type];
                $assignment = $this->exec(
                    'INSERT INTO assignments (assignmentName, subjectID, assignmentType, totalPoints, weightPercentage, dueDate, assignedDate, description)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [ucfirst($type) . ' ' . ($k + 1) . ': ' . $subject['subjectName'], $subject['subjectID'], $type, $total,
                        $type === 'test' || $type === 'project' ? 25 : 10, $this->date($due), $this->date($due - 7),
                        'Synthetic assignment for development and testing.']
                );
                $this->count('assignments');
                if ($due >= 0) {
                    continue;                              // not yet due: no grades (empty / pending states)
                }
                foreach ($bySubject[(int) $subject['subjectID']] ?? [] as $studentID) {
                    if (!isset($ability[$studentID]) || seed_chance(0.05)) {
                        continue;                          // ~5% not submitted
                    }
                    $pct = max(35, min(100, $ability[$studentID] + seed_rand(-12, 10)));
                    $letter = $pct >= 90 ? 'A' : ($pct >= 80 ? 'B' : ($pct >= 70 ? 'C' : ($pct >= 60 ? 'D' : 'F')));
                    $graded = min(-1, $due + seed_rand(1, 5));
                    $this->exec(
                        'INSERT INTO student_grades (studentID, assignmentID, pointsEarned, letterGrade, percentage, submittedDate, gradedDate, comments)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                        [$studentID, $assignment, round($total * $pct / 100, 2), $letter, $pct, $this->date($due), $this->date($graded),
                            $pct < 70 ? 'Synthetic note: please review this topic.' : null]
                    );
                    $this->count('student_grades');
                }
            }
        }
    }

    /** Six weeks of school days plus a partial today (periods 1st-2nd, except teacher1's classes). */
    private function attendance(array $timetable, array $students, int $teacher1): void
    {
        $byClassDay = [];
        foreach ($timetable as $slot) {
            $byClassDay[$slot['classID']][$slot['day']][] = $slot;
        }
        $rows = [];
        for ($offset = -42; $offset <= 0; $offset++) {
            $date = $this->anchor->modify("$offset days");
            $day = $date->format('l');
            if (!in_array($day, SEED_DAYS, true)) {
                continue;
            }
            foreach ($students as $s) {
                $dayAbsent = seed_chance($s['profile'] === 'chronic' ? 0.28 : 0.03);
                foreach ($byClassDay[$s['classID']][$day] ?? [] as $slot) {
                    if ($offset === 0 && (!in_array($slot['period'], ['1st', '2nd'], true) || $slot['teacherID'] === $teacher1)) {
                        continue;
                    }
                    $status = $dayAbsent ? 'absent' : (seed_chance($s['profile'] === 'late' ? 0.15 : 0.02) ? 'late' : 'present');
                    $notes = ['present' => 'Present in class', 'absent' => 'Marked absent by teacher', 'late' => 'Arrived late'][$status];
                    $rows[] = [$s['id'], $slot['classID'], $slot['teacherID'], $status, $date->format('Y-m-d'), $slot['period'],
                        $notes, $date->format('Y-m-d') . ' ' . substr($slot['start'], 0, 5) . ':00'];
                }
            }
        }
        foreach (array_chunk($rows, 400) as $chunk) {
            $sql = 'INSERT INTO attendance (studentID, classID, teacherID, status, date, period, notes, marked_at) VALUES '
                . implode(',', array_fill(0, count($chunk), '(?, ?, ?, ?, ?, ?, ?, ?)'));
            $this->pdo->prepare($sql)->execute(array_merge(...$chunk));
            $this->count('attendance', count($chunk));
        }
    }

    private function messages(array $students1): void
    {
        $samples = [
            ['Thank you for letting us know. Synthetic reply: my child had an appointment.', 'unread'],
            ['Synthetic reply: understood, we will follow up at home.', 'read'],
            ['Synthetic reply: could you share what was covered today?', 'responded'],
            ['Synthetic reply: my child was feeling unwell this morning.', 'unread'],
            ['Synthetic reply: we are running late, arriving by second period.', 'read'],
        ];
        foreach ($samples as $i => [$body, $status]) {
            $student = $students1[$i * 4];
            $parent = $student['parents'][0] ?? null;
            if ($parent === null) {
                continue;
            }
            $phone = $this->pdo->query('SELECT phone FROM usertable WHERE userID = ' . (int) $parent)->fetchColumn();
            $this->exec(
                'INSERT INTO sms_replies (studentID, parentID, phone_number, message_body, message_type, status, teacher_notified,
                    twilio_message_sid, received_at, read_at, teacher_response, response_sent_at)
                 VALUES (?, ?, ?, ?, \'reply\', ?, 1, ?, ?, ?, ?, ?)',
                [$student['id'], $parent, $phone, $body, $status, sprintf('SIM-SEED-%04d', $i + 1), $this->date(-$i - 1) . ' 10:15:00',
                    $status === 'unread' ? null : $this->date(-$i - 1) . ' 12:00:00',
                    $status === 'responded' ? 'Synthetic teacher response: thank you, noted.' : null,
                    $status === 'responded' ? $this->date(-$i - 1) . ' 12:05:00' : null]
            );
            $this->count('sms_replies');
        }
    }

    private function events(int $principal): void
    {
        $events = [
            ['Fall Assembly', 'assembly', -10, '09:00:00', '10:00:00', 'Main hall', 'active'],
            ['Grade 8 Science Exam', 'exam', 3, '10:30:00', '11:30:00', 'Room 103', 'active'],
            ['Staff Planning Meeting', 'meeting', 5, '15:00:00', '16:00:00', 'Library', 'active'],
            ['Winter Break (synthetic)', 'holiday', 12, null, null, null, 'active'],
            ['Family Open Evening', 'other', 6, '17:30:00', '19:00:00', 'Main hall', 'cancelled'],
        ];
        foreach ($events as [$name, $type, $offset, $start, $end, $location, $status]) {
            $this->exec(
                'INSERT INTO school_events (eventName, eventType, eventDate, startTime, endTime, description, location, createdBy, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$name, $type, $this->date($offset), $start, $end, 'Synthetic event for development.', $location, $principal, $status]
            );
            $this->count('school_events');
        }
    }

    /** Write the account list (no passwords) to storage/, which is git-ignored and web-denied. */
    public function writeAccountList(string $root): string
    {
        $path = $root . '/' . SEED_ACCOUNT_LIST;
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0700, true);
        }
        $lines = [
            '# Synthetic seed accounts (generated ' . $this->anchor->format('Y-m-d') . ' ' . date('H:i') . ')',
            '',
            'All accounts use the password in `dev.seed_password` (config/app.local.php). Fictional data only.',
            '',
            '| userID | Role | Email | Name | School | Notes |',
            '|---|---|---|---|---|---|',
        ];
        foreach ($this->accounts as $id => $a) {
            $lines[] = sprintf('| %d | %s | %s | %s | %s | %s |', $id, $a['role'], $a['email'], $a['name'], $a['school'], $a['note']);
        }
        file_put_contents($path, implode(PHP_EOL, $lines) . PHP_EOL);
        return SEED_ACCOUNT_LIST;
    }
}

function seed_dev(PDO $pdo): void
{
    $password = (string) config('dev.seed_password', '');
    if (strlen($password) < 12) {
        fail('set dev.seed_password (at least 12 characters) in config/app.local.php before seeding.');
    }
    if ((int) $pdo->query('SELECT COUNT(*) FROM usertable')->fetchColumn() > 0) {
        fail('the dataset is already loaded. To rebuild it, run: php database/migrate.php fresh --yes');
    }
    $started = microtime(true);
    $seeder = new Seeder($pdo, $password);
    $seeder->run();
    $list = $seeder->writeAccountList(dirname(__DIR__, 2));
    ksort($seeder->counts);
    foreach ($seeder->counts as $table => $n) {
        out(sprintf('  %-22s %6d', $table, $n));
    }
    out(sprintf('Seeded in %.1fs. Account list (no passwords): %s', microtime(true) - $started, $list));
}

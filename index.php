<?php
include 'db.php';

function esc($conn, $str) {
    return mysqli_real_escape_string($conn, $str);
}

$msg = $_GET['msg'] ?? '';

$memberCount = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM member WHERE is_active = 1");
if ($res) { $row = mysqli_fetch_assoc($res); $memberCount = (int)$row['c']; }

$instructorCount = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM instructor WHERE is_active = 1");
if ($res) { $row = mysqli_fetch_assoc($res); $instructorCount = (int)$row['c']; }

$classCount = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM classsession WHERE is_active = 1");
if ($res) { $row = mysqli_fetch_assoc($res); $classCount = (int)$row['c']; }

$upcomingCount = 0;
$res = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS c
     FROM enrollment e
     JOIN classsession cs ON cs.class_session_id = e.class_session_id"
);
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $upcomingCount = (int)$row['c'];
}

$memberSearch = $_GET['member_search'] ?? '';
$instrSearch  = $_GET['instr_search']  ?? '';
$classSearch  = $_GET['class_search']  ?? '';

/* Members*/

if ($memberSearch !== '') {
    $s = esc($conn, $memberSearch);
    $membersResult = mysqli_query(
        $conn,
        "SELECT member_id, first_name, last_name, email, phone, preferred_days, is_active, created_at
         FROM member
         WHERE first_name LIKE '%$s%'
            OR last_name LIKE '%$s%'
            OR email LIKE '%$s%'
         ORDER BY member_id DESC"
    );
} else {
    $membersResult = mysqli_query(
        $conn,
        "SELECT member_id, first_name, last_name, email, phone, preferred_days, is_active, created_at
         FROM member
         ORDER BY member_id DESC"
    );
}

/* Instructors */

if ($instrSearch !== '') {
    $s = esc($conn, $instrSearch);
    $instructorsResult = mysqli_query(
        $conn,
        "SELECT instructor_id, first_name, last_name, email, specialty, is_active, created_at
         FROM instructor
         WHERE first_name LIKE '%$s%'
            OR last_name LIKE '%$s%'
            OR email LIKE '%$s%'
            OR specialty LIKE '%$s%'
         ORDER BY instructor_id DESC"
    );
} else {
    $instructorsResult = mysqli_query(
        $conn,
        "SELECT instructor_id, first_name, last_name, email, specialty, is_active, created_at
         FROM instructor
         ORDER BY instructor_id DESC"
    );
}

/* Class Capacity */

$classCapacitySql = "
    SELECT 
        cs.class_session_id,
        cs.title,
        cs.start_at,
        r.name AS name,
        r.capacity AS capacity,
        COUNT(CASE WHEN e.status <> 'cancelled' THEN e.enrollment_id END) AS enrolled,
        (r.capacity - COUNT(CASE WHEN e.status <> 'cancelled' THEN e.enrollment_id END)) AS remaining_spots
    FROM classsession cs
    JOIN room r 
        ON cs.room_id = r.room_id
    LEFT JOIN enrollment e 
        ON e.class_session_id = cs.class_session_id
    WHERE cs.is_active = 1
";

if ($classSearch !== '') {
    $s = esc($conn, $classSearch);
    $classCapacitySql .= " AND (cs.title LIKE '%$s%' OR cs.class_type LIKE '%$s%')";
}

$classCapacitySql .= "
    GROUP BY 
        cs.class_session_id,
        cs.title,
        cs.start_at,
        r.name,
        r.capacity
    ORDER BY cs.start_at
";

$classCapacityResult = mysqli_query($conn, $classCapacitySql);
if (!$classCapacityResult) {
    die("Class capacity query error: " . mysqli_error($conn));
}

/*Upcoming Enrollments*/

$upcomingResult = mysqli_query(
    $conn,
    "SELECT e.enrollment_id,
            m.first_name AS member_first,
            m.last_name  AS member_last,
            cs.title,
            cs.start_at,
            i.first_name AS instr_first,
            i.last_name  AS instr_last,
            e.status
     FROM enrollment e
     JOIN member m ON m.member_id = e.member_id
     JOIN classsession cs ON cs.class_session_id = e.class_session_id
     LEFT JOIN instructor i ON i.instructor_id = cs.instructor_id
     ORDER BY cs.start_at
     LIMIT 20"
);

/* Enrollment List*/

$enrollClassFilter = $_GET['enroll_class'] ?? '';

$enrollmentsSql = "
    SELECT 
        e.enrollment_id,
        e.member_id,
        e.class_session_id,
        e.status,
        e.enrolled_at,
        m.first_name,
        m.last_name,
        cs.title AS class_title,
        cs.start_at
    FROM enrollment e
    JOIN member m 
        ON m.member_id = e.member_id
    JOIN classsession cs
        ON cs.class_session_id = e.class_session_id
    WHERE cs.is_active = 1
";

if ($enrollClassFilter !== '') {
    $s = esc($conn, $enrollClassFilter);
    $enrollmentsSql .= " AND (cs.class_session_id = '$s' OR cs.title LIKE '%$s%')";
}

$enrollmentsSql .= "
    ORDER BY cs.start_at, cs.class_session_id, m.last_name, m.first_name
";

$enrollmentsResult = mysqli_query($conn, $enrollmentsSql);
if (!$enrollmentsResult) {
    die("Enrollments list query error: " . mysqli_error($conn));
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>EmberFit Studio</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <style>
    :root {
      --bg: #050509;
      --card: #12121a;
      --accent: #ff7a3c;
      --accent-soft: rgba(247, 79, 50, 0.48);
      --accent-strong: #ff4b2b;
      --text: #f5f5f5;
      --muted: #9ca3af;
      --border: #090d11ff;
      --radius-lg: 16px;
      --radius-md: 12px;
    }
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: system-ui, -apple-system, BlinkMacSystemFont,
        "SF Pro Text", "Segoe UI", sans-serif;
    }
    body {
      margin: 0;
      background: radial-gradient(circle at top, #301520 0, #050509 55%);
      color: var(--text);
      min-height: 100vh;
    }
    .app {
      width: 100%;
      min-height: 100vh;
      background: linear-gradient(145deg, #050509 0, #0c0c12 40%, #15151f 100%);
      padding: 24px 32px 32px;
      box-sizing: border-box;
      display: grid;
      grid-template-columns: 260px minmax(0, 1fr);
      gap: 24px;
    }
    @media (max-width: 900px) {
      .app { grid-template-columns: 1fr; }
    }
    .sidebar {
      background: rgba(5,5,9,0.9);
      border-radius: 24px;
      padding: 20px 18px;
      border: 1px solid var(--border);
      box-shadow: 0 20px 40px rgba(0,0,0,0.5);
    }
    .logo-row {
      display:flex; align-items:center; gap:12px; margin-bottom:24px;
    }
    .logo-mark {
      width:40px; height:40px; border-radius:12px;
      background: radial-gradient(circle at 20% 0,#ffd7a0,#ff7a3c 50%,#c93b26 100%);
      display:flex; align-items:center; justify-content:center;
      font-weight:800; font-size:1.3rem; color:#1b0b05;
      box-shadow:0 0 40px rgba(255,122,60,0.75);
    }
    .logo-text-main { font-weight:650; letter-spacing:0.04em; font-size:1.05rem; }
    .logo-text-sub { font-size:0.8rem; color:var(--muted); }
    .sidebar-section-title {
      font-size:0.75rem; letter-spacing:0.18em; text-transform:uppercase;
      color:var(--muted); margin:10px 4px 8px;
    }
    .nav { display:flex; flex-direction:column; gap:4px; margin-bottom:18px; }
    .nav-button {
      display:flex; align-items:center; justify-content:space-between;
      padding:9px 12px; border-radius:12px; border:1px solid transparent;
      font-size:0.9rem; color:#d1d5db; cursor:pointer;
      background:transparent; transition:all 0.16s ease-out;
    }
    .nav-button span.label { display:flex; align-items:center; gap:8px; }
    .nav-button .icon-dot {
      width:7px; height:7px; border-radius:99px; background:var(--muted);
    }
    .nav-button.active {
      background:linear-gradient(90deg,rgba(255,122,60,0.24),transparent);
      border-color:var(--accent-soft);
      box-shadow:inset 0 0 0 1px rgba(255,122,60,0.1);
      color:#fef3c7;
    }
    .nav-button.active .icon-dot { background:var(--accent); }
    .nav-footer {
      margin-top:16px; padding:12px 10px; border-radius:16px;
      background:rgba(15,23,42,0.9);
      border:1px dashed rgba(148,163,184,0.5);
      font-size:0.78rem; color:var(--muted); line-height:1.5;
    }
    .nav-footer strong { color:#e5e7eb; }
    .main { display:flex; flex-direction:column; gap:18px; }
    .main-header { display:flex; justify-content:space-between; align-items:center; gap:12px; }
    .page-title { font-size:1.25rem; font-weight:550; }
    .page-subtitle { font-size:0.9rem; color:var(--muted); margin-top:4px; }
    .tag-semester {
      padding:8px 14px; border-radius:999px; font-size:0.8rem; color:#fed7aa;
      background:radial-gradient(circle at top left,rgba(254,215,170,0.35),rgba(24,24,36,0.9));
      border:1px solid rgba(251,146,60,0.35);
      box-shadow:0 0 20px rgba(251,146,60,0.4);
    }
    .content-card {
      background:rgba(8,8,16,0.98);
      border-radius:24px;
      padding:18px 18px 20px;
      border:1px solid rgba(31,41,55,0.9);
      box-shadow:0 24px 60px rgba(0,0,0,0.6);
      min-height:260px;
    }
    .section-header {
      display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;
    }
    .section-title { font-size:1rem; font-weight:550; }
    .section-caption { font-size:0.84rem; color:var(--muted); margin-top:2px; }
    .pill {
      display:inline-flex; align-items:center; justify-content:center;
      border-radius:999px; padding:4px 10px; font-size:0.74rem;
      border:1px solid rgba(148,163,184,0.7);
      color:#e5e7eb; background:rgba(17,24,39,0.95);
    }
    .pill-soft {
      border-radius:999px; padding:2px 8px; font-size:0.75rem;
      background:rgba(15,23,42,0.95); color:#e5e7eb;
      border:1px solid rgba(148,163,184,0.4);
    }
    .grid-2 {
      display:grid; grid-template-columns:minmax(0,1.4fr) minmax(0,1.1fr); gap:14px;
    }
    @media (max-width:1100px){ .grid-2{grid-template-columns:1fr;} }
    .card-row {
      display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px;
      margin-top:12px; margin-bottom:16px;
    }
    @media (max-width:1200px){ .card-row{grid-template-columns:repeat(2,minmax(0,1fr));} }
    @media (max-width:700px){ .card-row{grid-template-columns:1fr;} }
    .card {
      border-radius:18px;
      background:radial-gradient(circle at top left,rgba(251,146,60,0.12),rgba(15,23,42,0.98));
      border:1px solid rgba(55,65,81,0.9);
      padding:12px 13px 13px;
    }
    .card-header {
      display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px;
    }
    .card-title { font-size:0.9rem; font-weight:550; }
    .card-meta { font-size:0.78rem; color:var(--muted); }
    .card-value { font-size:1.7rem; font-weight:650; margin-bottom:2px; }
    .divider {
      height:1px;
      background:radial-gradient(circle at center,rgba(148,163,184,0.5),transparent);
      border-radius:999px; opacity:0.6; margin:10px 0 14px;
    }
    .form-grid-2 {
      display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px 12px; margin-bottom:10px;
    }
    @media (max-width:900px){ .form-grid-2{grid-template-columns:1fr;} }
    label { font-size:0.78rem; color:var(--muted); margin-bottom:4px; display:block; }
    input, select {
      width:100%; padding:8px 10px; border-radius:10px;
      border:1px solid rgba(31,41,55,0.9);
      background:rgba(15,23,42,0.95); color:var(--text);
      font-size:0.86rem;
    }
    input::placeholder { color:rgba(148,163,184,0.8); }
    .btn-row { display:flex; align-items:center; gap:8px; margin-bottom:10px; flex-wrap:wrap; }
    .btn {
      border-radius:999px; padding:8px 16px; border:none; cursor:pointer;
      font-size:0.86rem; display:inline-flex; align-items:center; gap:6px;
    }
    .btn-primary {
      background:linear-gradient(135deg,#ff7a3c,#ff4b2b); color:#111827; font-weight:600;
      box-shadow:0 10px 25px rgba(248,113,113,0.5);
    }
    .btn-secondary {
      background:rgba(17,24,39,0.95);
      border:1px solid rgba(148,163,184,0.6);
      color:#e5e7eb;
    }
    .btn-outline {
      border-radius:999px;
      border:1px solid rgba(148,163,184,0.7);
      background:rgba(15,23,42,0.95);
      color:#e5e7eb; font-size:0.82rem; padding:6px 10px;
    }
    .subtle-note { font-size:0.78rem; color:var(--muted); }
    .table-wrap {
      margin-top:8px; border-radius:16px;
      border:1px solid rgba(31,41,55,0.95);
      overflow:hidden;
      background:radial-gradient(circle at top left,rgba(15,23,42,0.95),rgba(3,7,18,0.98));
    }
    table { width:100%; border-collapse:collapse; font-size:0.8rem; }
    thead { background:rgba(15,23,42,0.98); }
    th, td { padding:8px 10px; border-bottom:1px solid rgba(31,41,55,0.9); }
    th { text-align:left; font-weight:500; color:#9ca3af; font-size:0.75rem; }
    tbody tr:hover { background:rgba(15,23,42,0.85); }
    .badge-green {
      border-radius:999px; padding:2px 8px; font-size:0.72rem;
      background:rgba(22,163,74,0.15); color:#bbf7d0;
      border:1px solid rgba(22,163,74,0.6);
    }
    .badge-red {
      border-radius:999px; padding:2px 8px; font-size:0.72rem;
      background:rgba(220,38,38,0.18); color:#fecaca;
      border:1px solid rgba(248,113,113,0.7);
    }
    .tab-content { display:none; }
    .tab-content.active { display:block; }
    .flash {
      padding:8px 12px; border-radius:999px; font-size:0.8rem;
      background:rgba(22,163,74,0.15); border:1px solid rgba(22,163,74,0.6);
      color:#bbf7d0; display:inline-block; margin-bottom:4px;
    }
  </style>
</head>
<body>
  <div class="app">
    
    <aside class="sidebar">
      <div class="logo-row">
        <div class="logo-mark">EF</div>
        <div>
          <div class="logo-text-main">EmberFit Studio</div>
          <div class="logo-text-sub">Classes, members & trainers .</div>
        </div>
      </div>

      <div class="sidebar-section-title">Sections</div>
      <nav class="nav">
        <button class="nav-button active" data-tab="dashboard">
          <span class="label"><span class="icon-dot"></span> Dashboard</span>
        </button>
        <button class="nav-button" data-tab="members">
          <span class="label"><span class="icon-dot"></span> Members</span>
        </button>
        <button class="nav-button" data-tab="classes">
          <span class="label"><span class="icon-dot"></span> Classes &amp; Waitlists</span>
        </button>
        <button class="nav-button" data-tab="trainers">
          <span class="label"><span class="icon-dot"></span> Trainers</span>
        </button>
      </nav>

      <div class="nav-footer">
      </div>
    </aside>

    
    <main class="main">
      <header class="main-header">
        <div>
          <div class="page-title">EmberFit studio control</div>
          <div class="page-subtitle">
            See your studio at a glance, then you can into members, classes, and trainers.
          </div>
          <?php if ($msg): ?>
            <div style="margin-top:6px;">
              <span class="flash"><?php echo htmlspecialchars($msg); ?></span>
            </div>
          <?php endif; ?>
        </div>
        <div class="tag-semester">Semester Project · v1.0</div>
      </header>

      <!-- Our Dashboard--->
      <section class="content-card tab-content active" id="tab-dashboard">
        <div class="section-header">
          <div>
            <div class="section-title">Studio overview</div>
            <div class="section-caption">
              Quick glance at today's energy in EmberFit Studio.
            </div>
          </div>
        </div>

        <div class="card-row">
          <article class="card">
            <div class="card-header">
              <div>
                <div class="card-title">Active members</div>
              </div>
              <span class="pill-soft"></span>
            </div>
            <div class="card-value"><?php echo $memberCount; ?></div>
            <div class="card-meta">Live value from database.</div>
          </article>
        
          <article class="card">
            <div class="card-header">
              <div>
                <div class="card-title">Active trainers</div>
              </div>
              <span class="pill-soft"></span>
            </div>
            <div class="card-value"><?php echo $instructorCount; ?></div>
            <div class="card-meta">Shows staff capacity.</div>
          </article>

          <article class="card">
            <div class="card-header">
              <div>
                <div class="card-title">Active classes</div>
              </div>
              <span class="pill-soft"></span>
            </div>
            <div class="card-value"><?php echo $classCount; ?></div>
            <div class="card-meta">Total classes configured in your system.</div>
          </article>

          <article class="card">
            <div class="card-header">
              <div>
                <div class="card-title">Upcoming enrollments (7 days)</div>
              </div>
            </div>
            <div class="card-value"><?php echo $upcomingCount; ?></div>
            <div class="card-meta">Counts future enrollments across all classes.</div>
          </article>
        </div>

        <div class="divider"></div>
        <h4 style="font-size:0.9rem;margin-bottom:6px;">Upcoming bookings snapshot</h4>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Member</th>
                <th>Class</th>
                <th>Trainer</th>
                <th>Start time</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($upcomingResult && mysqli_num_rows($upcomingResult) > 0): ?>
                <?php while ($u = mysqli_fetch_assoc($upcomingResult)): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($u['member_first'].' '.$u['member_last']); ?></td>
                    <td><?php echo htmlspecialchars($u['title']); ?></td>
                    <td><?php echo htmlspecialchars(trim($u['instr_first'].' '.$u['instr_last'])); ?></td>
                    <td><?php echo htmlspecialchars($u['start_at']); ?></td>
                    <td><?php echo htmlspecialchars($u['status']); ?></td>
                  </tr>
                <?php endwhile; ?>
              <?php else: ?>
                <tr><td colspan="5">No upcoming enrollments found.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- This is our members tab-->
      <section class="content-card tab-content" id="tab-members">
        <div class="section-header">
          <div>
            <div class="section-title">Members</div>
            <div class="section-caption">
              Manage EmberFit members
            </div>
          </div>
          <span class="pill">Table: member</span>
        </div>

        <form action="add_member.php" method="POST">
          <div class="form-grid-2">
            <div>
              <label for="first_name">First name</label>
              <input id="first_name" name="first_name" required />
            </div>
            <div>
              <label for="last_name">Last name</label>
              <input id="last_name" name="last_name" required />
            </div>
            <div>
              <label for="member_email">Email</label>
              <input id="member_email" name="email" type="email" required />
            </div>
            <div>
              <label for="member_phone">Phone</label>
              <input id="member_phone" name="phone" />
            </div>
            <div>
              <label for="preferred_days">Preferred days</label>
              <input id="preferred_days" name="preferred_days" placeholder="e.g. Mon/Wed/Fri" />
            </div>
          </div>
          <div class="btn-row">
            <button class="btn btn-primary" type="submit">➕ Add member</button>
            <span class="subtle-note">
              INSERT INTO <strong>member</strong>
            </span>
          </div>
        </form>

        <div class="divider"></div>

        <form method="GET" action="index.php#members" style="margin-bottom:8px;">
          <input type="text" name="member_search"
                 value="<?php echo htmlspecialchars($memberSearch); ?>"
                 placeholder="Search name or email..."
                 style="padding:8px; width:230px; border-radius:8px; border:1px solid #1f2937; background:#020617; color:#e5e7eb;">
          <button class="btn-outline" type="submit">Search</button>
        </form>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Preferred days</th>
                <th>Status</th>
                <th>Joined</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($membersResult && mysqli_num_rows($membersResult) > 0): ?>
                <?php while ($m = mysqli_fetch_assoc($membersResult)): ?>
                  <tr>
                    <td><?php echo $m['member_id']; ?></td>
                    <td><?php echo htmlspecialchars($m['first_name'].' '.$m['last_name']); ?></td>
                    <td><?php echo htmlspecialchars($m['email']); ?></td>
                    <td><?php echo htmlspecialchars($m['phone']); ?></td>
                    <td><?php echo $m['preferred_days'] ? htmlspecialchars($m['preferred_days']) : '—'; ?></td>
                    <td>
                      <?php if ($m['is_active']): ?>
                        <span class="badge-green">Active</span>
                      <?php else: ?>
                        <span class="badge-red">Inactive</span>
                      <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($m['created_at']); ?></td>
                    <td>
                      <a href="edit_member.php?id=<?php echo $m['member_id']; ?>" class="btn btn-secondary">Edit</a>
                      <a href="delete_member.php?id=<?php echo $m['member_id']; ?>"
                         class="btn btn-secondary"
                         onclick="return confirm('Delete this member?');">Delete</a>
                    </td>
                  </tr>
                <?php endwhile; ?>
              <?php else: ?>
                <tr><td colspan="8">No members found.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- This is our classes tab-->
      <section class="content-card tab-content" id="tab-classes">
        <div class="section-header">
          <div>
            <div class="section-title">Classes &amp; Waitlists</div>
            <div class="section-caption">
              Manages class sessions, booking, waitlists, and promotion.
            </div>
          </div>
          <span class="pill">Tables: classsession · room · enrollment · waitlist</span>
        </div>

        <div class="grid-2">
          <div>
            <h4 style="font-size:0.9rem;margin-bottom:6px;">Add class session</h4>
            <form action="add_class.php" method="POST">
              <div class="form-grid-2">
                <div>
                  <label for="cls_title">Title</label>
                  <input id="cls_title" name="title" required />
                </div>
                <div>
                  <label for="cls_type">Type</label>
                  <input id="cls_type" name="class_type" placeholder="e.g. Yoga, HIIT" />
                </div>
                <div>
                  <label for="cls_start">Start (YYYY-MM-DD HH:MM:SS)</label>
                  <input id="cls_start" name="start_at" required />
                </div>
                <div>
                  <label for="cls_end">End (YYYY-MM-DD HH:MM:SS)</label>
                  <input id="cls_end" name="end_at" required />
                </div>
                <div>
                  <label for="cls_instr">Instructor ID</label>
                  <input id="cls_instr" name="instructor_id" />
                </div>
                <div>
                  <label for="cls_room">Room ID</label>
                  <input id="cls_room" name="room_id" />
                </div>
              </div>
              <div class="btn-row">
                <button type="submit" class="btn btn-primary">➕ Add class</button>
                <span class="subtle-note">
                  INSERT INTO <strong>classsession</strong>.
                </span>
              </div>
            </form>

            <div class="divider"></div>

            <h4 style="font-size:0.9rem;margin-bottom:6px;">Book member into a class</h4>
            <form action="book_class.php" method="POST">
              <div class="form-grid-2">
                <div>
                  <label for="bc_member_id">Member ID</label>
                  <input id="bc_member_id" name="member_id" required placeholder="e.g. 1" />
                </div>
                <div>
                  <label for="bc_class_id">Class session ID</label>
                  <input id="bc_class_id" name="class_session_id" required placeholder="e.g. 10" />
                </div>
              </div>
              <div class="btn-row">
                <button type="submit" class="btn btn-secondary"> Book member</button>
              </div>
            </form>

            <div class="divider"></div>

            <h4 style="font-size:0.9rem;margin-bottom:6px;">Remove member from a class</h4>
            <form action="cancel_enrollment.php" method="POST">
              <div class="form-grid-2">
                <div>
                  <label for="rm_member_id">Member ID</label>
                  <input id="rm_member_id" name="member_id" required placeholder="e.g. 1" />
                </div>
                <div>
                  <label for="rm_class_id">Class session ID</label>
                  <input id="rm_class_id" name="class_session_id" required placeholder="e.g. 10" />
                </div>
              </div>
              <div class="btn-row">
                <button type="submit" class="btn btn-secondary"> Remove from class</button>
              </div>
            </form>

            <div class="divider"></div>

            <h4 style="font-size:0.9rem;margin-bottom:6px;">Run waitlist promotion</h4>
            <form action="run_waitlist_promotion.php" method="POST">
              <div class="form-grid-2">
                <div>
                  <label for="wl_class_id">Class session ID</label>
                  <input id="wl_class_id" name="class_session_id" required />
                </div>
              </div>
              <div class="btn-row">
                <button type="submit" class="btn btn-secondary"> Run waitlist promotion</button>
              </div>
            </form>
          </div>

          <div>
            <h4 style="font-size:0.9rem;margin-bottom:6px;">Class capacity</h4>

            <form method="GET" action="index.php#classes" style="margin-bottom:8px;">
              <input type="text" name="class_search"
                     value="<?php echo htmlspecialchars($classSearch); ?>"
                     placeholder="Search title or type..."
                     style="padding:8px; width:230px; border-radius:8px; border:1px solid #1f2937; background:#020617; color:#e5e7eb;">
              <button class="btn-outline" type="submit">Search</button>
            </form>

            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Start</th>
                    <th>Room</th>
                    <th>Cap</th>
                    <th>Enrolled</th>
                    <th>Remaining</th>
                    <th>Manage</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if ($classCapacityResult && mysqli_num_rows($classCapacityResult) > 0): ?>
                    <?php while ($c = mysqli_fetch_assoc($classCapacityResult)): ?>
                      <tr>
                        <td><?php echo $c['class_session_id']; ?></td>
                        <td><?php echo htmlspecialchars($c['title']); ?></td>
                        <td><?php echo htmlspecialchars($c['start_at']); ?></td>
                        <td><?php echo htmlspecialchars($c['name']); ?></td>
                        <td><?php echo (int)$c['capacity']; ?></td>
                        <td><?php echo (int)$c['enrolled']; ?></td>
                        <td>
                          <?php $rem = (int)$c['remaining_spots'];
                          if ($rem <= 0) {
                            echo "<span class='badge-red'>Full</span>";
                          } else {
                            echo "<span class='badge-green'>{$rem} left</span>";
                          } ?>
                        </td>
                        <td>
                          <a href="edit_class.php?id=<?php echo $c['class_session_id']; ?>" class="btn btn-secondary">Edit</a>
                          <a href="delete_class.php?id=<?php echo $c['class_session_id']; ?>"
                             class="btn btn-secondary"
                             onclick="return confirm('Delete this class?');">Delete</a>
                        </td>
                      </tr>
                    <?php endwhile; ?>
                  <?php else: ?>
                    <tr><td colspan="8">No classes found.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <div class="divider"></div>

            <h4 style="font-size:0.9rem;margin-bottom:6px;">Enrollments for classes</h4>

            <form method="GET" action="index.php#classes" style="margin-bottom:8px;">
              <input type="text" name="enroll_class"
                     value="<?php echo htmlspecialchars($enrollClassFilter); ?>"
                     placeholder="Filter by class ID or title..."
                     style="padding:8px; width:260px; border-radius:8px; border:1px solid #1f2937; background:#020617; color:#e5e7eb;">
              <button class="btn-outline" type="submit">Filter</button>
            </form>

            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Enroll ID</th>
                    <th>Class</th>
                    <th>Member</th>
                    <th>Status</th>
                    <th>Enrolled at</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if ($enrollmentsResult && mysqli_num_rows($enrollmentsResult) > 0): ?>
                    <?php while ($e = mysqli_fetch_assoc($enrollmentsResult)): ?>
                      <tr>
                        <td><?php echo $e['enrollment_id']; ?></td>
                        <td>
                          <?php echo htmlspecialchars($e['class_title']); ?>
                          (<?php echo $e['class_session_id']; ?>)
                        </td>
                        <td>
                          <?php echo htmlspecialchars($e['first_name'].' '.$e['last_name']); ?>
                          (<?php echo $e['member_id']; ?>)
                        </td>
                        <td><?php echo htmlspecialchars($e['status']); ?></td>
                        <td><?php echo htmlspecialchars($e['enrolled_at']); ?></td>
                      </tr>
                    <?php endwhile; ?>
                  <?php else: ?>
                    <tr><td colspan="5">No enrollments found.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

          </div>
        </div>
      </section>

      <!-- This is the Trainers tab-->
      <section class="content-card tab-content" id="tab-trainers">
        <div class="section-header">
          <div>
            <div class="section-title">Trainers</div>
            <div class="section-caption">
              Manage instructors.
            </div>
          </div>
          <span class="pill">Table: instructor</span>
        </div>

        <form action="add_instructor.php" method="POST">
          <div class="form-grid-2">
            <div>
              <label for="instr_first_name">First name</label>
              <input id="instr_first_name" name="first_name" required />
            </div>
            <div>
              <label for="instr_last_name">Last name</label>
              <input id="instr_last_name" name="last_name" required />
            </div>
            <div>
              <label for="instr_email">Email</label>
              <input id="instr_email" name="email" type="email" required />
            </div>
            <div>
              <label for="specialty">Specialty</label>
              <input id="specialty" name="specialty" placeholder="e.g. HIIT, Yoga, Strength" />
            </div>
          </div>
          <div class="btn-row">
            <button class="btn btn-primary" type="submit">➕ Add instructor</button>
            <span class="subtle-note">
              INSERT INTO <strong>instructor</strong>.
            </span>
          </div>
        </form>

        <div class="divider"></div>

        <form method="GET" action="index.php#trainers" style="margin-bottom:8px;">
          <input type="text" name="instr_search"
                 value="<?php echo htmlspecialchars($instrSearch); ?>"
                 placeholder="Search name, email, or specialty..."
                 style="padding:8px; width:260px; border-radius:8px; border:1px solid #1f2937; background:#020617; color:#e5e7eb;">
          <button class="btn-outline" type="submit">Search</button>
        </form>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Specialty</th>
                <th>Status</th>
                <th>Added</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($instructorsResult && mysqli_num_rows($instructorsResult) > 0): ?>
                <?php while ($t = mysqli_fetch_assoc($instructorsResult)): ?>
                  <tr>
                    <td><?php echo $t['instructor_id']; ?></td>
                    <td><?php echo htmlspecialchars($t['first_name'].' '.$t['last_name']); ?></td>
                    <td><?php echo htmlspecialchars($t['email']); ?></td>
                    <td><?php echo $t['specialty'] ? htmlspecialchars($t['specialty']) : '—'; ?></td>
                    <td>
                      <?php if ($t['is_active']): ?>
                        <span class="badge-green">Active</span>
                      <?php else: ?>
                        <span class="badge-red">Inactive</span>
                      <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($t['created_at']); ?></td>
                    <td>
                      <a href="edit_instructor.php?id=<?php echo $t['instructor_id']; ?>" class="btn btn-secondary">Edit</a>
                      <a href="delete_instructor.php?id=<?php echo $t['instructor_id']; ?>"
                         class="btn btn-secondary"
                         onclick="return confirm('Delete this instructor?');">Delete</a>
                    </td>
                  </tr>
                <?php endwhile; ?>
              <?php else: ?>
                <tr><td colspan="7">No instructors found.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>

  <script>
    const navButtons = document.querySelectorAll(".nav-button");
    const tabs = {
      dashboard: document.getElementById("tab-dashboard"),
      members:   document.getElementById("tab-members"),
      classes:   document.getElementById("tab-classes"),
      trainers:  document.getElementById("tab-trainers"),
    };

    navButtons.forEach(btn => {
      btn.addEventListener("click", () => {
        const tab = btn.getAttribute("data-tab");
        navButtons.forEach(b => b.classList.remove("active"));
        btn.classList.add("active");
        Object.keys(tabs).forEach(key => {
          tabs[key].classList.toggle("active", key === tab);
        });
      });
    });

    if (window.location.hash) {
      const hash = window.location.hash.replace("#", "");
      const validTabs = ["dashboard","members","classes","trainers"];
      if (validTabs.includes(hash)) {
        document.querySelectorAll(".tab-content").forEach(t => t.classList.remove("active"));
        document.getElementById("tab-"+hash).classList.add("active");
        navButtons.forEach(b => {
          b.classList.toggle("active", b.getAttribute("data-tab") === hash);
        });
      }
    }
  </script>
</body>
</html>

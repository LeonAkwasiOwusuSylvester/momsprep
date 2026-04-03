<?php 
include("../includes/header.php");
include("../includes/sidebar.php");
require_once("../config/db.php");

$search = $_GET['search'] ?? '';
?>

<style>
/* Moms Prep Professional Fonts */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700&display=swap');

:root {
    --primary:       #0f172a; /* Slate Navy */
    --primary-dark:  #020617;
    --primary-light: #334155; 
    --accent:        #de3333; /* Crimson Red */
    --accent-dark:   #b91c1c; 
    --off-white:     #f8fafc;
    --border:        #e2e8f0;
    --text-mid:      #475569;
    --text-light:    #94a3b8;
    --font-head:     'Poppins', sans-serif;
    --font-main:     'Inter', sans-serif;
}

/* Page Header */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-bottom: 24px;
    padding-bottom: 16px;
    border-bottom: 1px solid var(--border);
}
.page-title {
    font-family: var(--font-head);
    font-size: 28px;
    font-weight: 700;
    color: var(--primary);
    margin: 0;
    letter-spacing: -0.02em;
}
.btn-add {
    background: var(--accent);
    color: #fff;
    font-family: var(--font-main);
    font-size: 14px;
    font-weight: 600;
    padding: 11px 22px;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 4px 12px rgba(222, 51, 51, 0.2);
}
.btn-add:hover {
    background: var(--accent-dark);
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(222, 51, 51, 0.35);
}

/* Data Card */
.data-card {
    background: #fff;
    border-radius: 12px;
    border: 1px solid var(--border);
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.03);
    padding: 24px;
}

/* Search Box */
.search-box {
    display: flex;
    max-width: 400px;
    margin-bottom: 24px;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    overflow: hidden;
    transition: all 0.2s;
    background: var(--off-white);
}
.search-box:focus-within {
    border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.06);
    background: #fff;
}
.search-icon {
    padding: 10px 14px;
    color: var(--text-light);
    display: flex;
    align-items: center;
}
.search-input {
    border: none;
    padding: 10px 10px 10px 0;
    outline: none;
    flex: 1;
    font-family: var(--font-main);
    font-size: 14px;
    background: transparent;
    color: var(--primary);
}
.search-btn {
    background: var(--primary);
    color: #fff;
    border: none;
    padding: 0 22px;
    font-weight: 600;
    font-size: 13.5px;
    cursor: pointer;
    transition: background 0.2s;
}
.search-btn:hover {
    background: var(--primary-dark);
}

/* Custom Table */
.table-wrapper { overflow-x: auto; }
.custom-table {
    width: 100%;
    border-collapse: collapse;
    font-family: var(--font-main);
}
.custom-table th {
    padding: 14px 16px;
    text-align: left;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--text-light);
    border-bottom: 2px solid var(--border);
    background: rgba(15, 23, 42, 0.02);
}
.custom-table th.text-end { text-align: right; }
.custom-table td {
    padding: 14px 16px;
    font-size: 14px;
    color: var(--text-mid);
    border-bottom: 1px solid var(--border);
    vertical-align: middle;
}
.custom-table tbody tr { transition: background 0.15s; }
.custom-table tbody tr:hover { background: var(--off-white); }
.custom-table tbody tr:last-child td { border-bottom: none; }

/* Avatar Styles */
.student-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #fff;
    box-shadow: 0 2px 6px rgba(0,0,0,0.08);
    background: var(--border);
}
.avatar-placeholder {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: rgba(15, 23, 42, 0.05);
    color: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 600;
    border: 1px solid var(--border);
}

/* Badges */
.student-id {
    background: #f1f5f9;
    color: var(--text-mid);
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 12.5px;
    font-weight: 600;
    font-family: monospace;
}
.student-name { font-weight: 600; color: var(--primary); }
.class-badge {
    background: rgba(222, 51, 51, 0.08);
    color: var(--accent-dark);
    border: 1px solid rgba(222, 51, 51, 0.2);
    padding: 5px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
}

.actions-cell { text-align: right; white-space: nowrap; }
.action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.2s;
    margin-left: 8px;
    font-size: 15px;
}
.btn-edit { background: #f1f5f9; color: var(--primary-light); }
.btn-edit:hover { background: var(--primary); color: #fff; }
.btn-delete { background: #fee2e2; color: #ef4444; }
.btn-delete:hover { background: #ef4444; color: #fff; }

.empty-state { text-align: center; padding: 60px 20px; color: var(--text-light); }
.empty-state i { font-size: 38px; color: var(--border); margin-bottom: 12px; display: block; }
</style>

<div class="content main-content">

    <div class="page-header">
        <h2 class="page-title">Student Directory</h2>
        <a href="add_student.php" class="btn-add">
            <i class="bi bi-person-plus-fill"></i> Add Student
        </a>
    </div>

    <div class="data-card">

        <form method="GET" action="">
            <div class="search-box">
                <div class="search-icon"><i class="bi bi-search"></i></div>
                <input type="text" name="search" placeholder="Search by name..." class="search-input" value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="search-btn">Search</button>
            </div>
        </form>

        <div class="table-wrapper">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Gender</th>
                        <th>Class</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>

                    <?php
                    $searchTerm = "%" . $search . "%";
                    $sql = "SELECT students.*, classes.class_name 
                            FROM students 
                            LEFT JOIN classes ON students.class_id = classes.id 
                            WHERE students.first_name LIKE ? OR students.last_name LIKE ?
                            ORDER BY students.first_name ASC";
                    
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ss", $searchTerm, $searchTerm);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            $photo = !empty($row['profile_pic']) ? $row['profile_pic'] : 'default_student.png';
                            $photoPath = "../uploads/student_pics/" . $photo;
                            $initials = strtoupper(substr($row['first_name'], 0, 1) . substr($row['last_name'], 0, 1));

                            echo "<tr>";
                            
                            // Photo Column
                            echo "<td>";
                            if (file_exists($photoPath) && $photo !== 'default_student.png') {
                                echo "<img src='$photoPath' class='student-avatar' alt='Profile'>";
                            } else {
                                echo "<div class='avatar-placeholder'>$initials</div>";
                            }
                            echo "</td>";

                            echo "<td><span class='student-id'>" . htmlspecialchars($row['student_id']) . "</span></td>";
                            echo "<td class='student-name'>" . htmlspecialchars($row['first_name'] . " " . $row['last_name']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['gender']) . "</td>";
                            echo "<td><span class='class-badge'>" . htmlspecialchars($row['class_name'] ?? 'Unassigned') . "</span></td>";
                            
                            echo "<td class='actions-cell'>";
                            echo "<a href='edit_student.php?id=" . $row['id'] . "' class='action-btn btn-edit' title='Edit'><i class='bi bi-pencil-fill'></i></a>";
                            echo "<a href='delete_student.php?id=" . $row['id'] . "' class='action-btn btn-delete' title='Delete' onclick='return confirm(\"Are you sure you want to permanently delete this student?\");'><i class='bi bi-trash3-fill'></i></a>";
                            echo "</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='6' class='empty-state'><i class='bi bi-inbox'></i>No students found.</td></tr>";
                    }
                    ?>

                </tbody>
            </table>
        </div>
    </div>
</div>
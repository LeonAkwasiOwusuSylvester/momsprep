<?php 
include("../includes/header.php");
include("../includes/sidebar.php");
require_once("../config/db.php");
?>

<style>
/* Moms Prep Professional Fonts */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap');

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
    padding: 24px;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.03);
}

/* Custom Table */
.table-wrapper {
    overflow-x: auto;
    margin: -10px -24px -24px;
}
.custom-table {
    width: 100%;
    border-collapse: collapse;
    font-family: var(--font-main);
}
.custom-table th {
    padding: 14px 24px;
    text-align: left;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: var(--text-light);
    border-bottom: 2px solid var(--border);
    background: rgba(15, 23, 42, 0.02);
}
.custom-table th.text-end {
    text-align: right;
}
.custom-table td {
    padding: 16px 24px;
    font-size: 14px;
    color: var(--text-mid);
    border-bottom: 1px solid var(--border);
    vertical-align: middle;
}
.custom-table tbody tr {
    transition: background 0.15s;
}
.custom-table tbody tr:hover {
    background: var(--off-white);
}
.custom-table tbody tr:last-child td {
    border-bottom: none;
}

/* Teacher Meta info */
.teacher-meta {
    display: flex;
    align-items: center;
    gap: 12px;
}
.teacher-pic {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    object-fit: cover;
    border: 1.5px solid var(--border);
}
.teacher-initials {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    background: rgba(15, 23, 42, 0.05);
    color: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 13px;
    border: 1.5px solid var(--border);
    text-transform: uppercase;
}
.teacher-name {
    font-weight: 600;
    color: var(--primary);
    font-size: 14.5px;
    margin-bottom: 2px;
}
.teacher-qual {
    font-size: 12px;
    color: var(--text-light);
    display: flex;
    align-items: center;
    gap: 4px;
}

/* Badges for Assignments */
.assignment-container {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    max-width: 250px;
}
.badge-class {
    background: #f1f5f9;
    color: var(--primary-light);
    font-size: 11.5px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 6px;
    border: 1px solid var(--border);
    text-transform: uppercase;
}
.badge-subject {
    background: var(--accent-faint);
    color: var(--accent-dark);
    font-size: 11.5px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 6px;
    border: 1px solid rgba(222, 51, 51, 0.1);
}

.id-badge {
    background: #f1f5f9;
    color: var(--text-mid);
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 12.5px;
    font-weight: 600;
    font-family: monospace;
}

.contact-block {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.email-link {
    color: var(--primary-light);
    text-decoration: none;
    transition: color 0.2s;
    font-weight: 500;
}
.email-link:hover {
    color: var(--accent);
    text-decoration: underline;
}
.phone-text, .address-text {
    font-size: 12.5px;
}
.phone-text {
    font-family: monospace;
}
.address-text {
    color: var(--text-light);
    max-width: 220px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Actions */
.actions-cell {
    text-align: right;
    white-space: nowrap;
}
.action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.2s;
    margin-left: 6px;
    font-size: 14px;
}
.btn-edit {
    background: #f1f5f9;
    color: var(--primary-light);
}
.btn-edit:hover {
    background: var(--primary);
    color: #fff;
}
.btn-delete {
    background: #fee2e2;
    color: #ef4444;
}
.btn-delete:hover {
    background: #ef4444;
    color: #fff;
}
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: var(--text-light);
}
</style>

<div class="content main-content">

    <div class="page-header">
        <h2 class="page-title">Teacher Directory</h2>
        <a href="add_teacher.php" class="btn-add">
            <i class="bi bi-person-plus-fill"></i> Add New Teacher
        </a>
    </div>

    <div class="data-card">
        <div class="table-wrapper">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Teacher Details</th>
                        <th>Assigned Classes</th>
                        <th>Assigned Subjects</th>
                        <th>System ID</th>
                        <th>Contact & Address</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>

                    <?php
                    // Grouped query to fetch teachers with their specific class and subject assignments
                    $sql = "SELECT t.*, u.profile_pic, 
                            GROUP_CONCAT(DISTINCT c.class_name ORDER BY c.class_name SEPARATOR '|') as classes,
                            GROUP_CONCAT(DISTINCT s.subject_name ORDER BY s.subject_name SEPARATOR '|') as subjects
                            FROM teachers t 
                            LEFT JOIN users u ON t.email = u.email 
                            LEFT JOIN teacher_assignments ta ON t.id = ta.teacher_id
                            LEFT JOIN classes c ON ta.class_id = c.id
                            LEFT JOIN subjects s ON ta.subject_id = s.id
                            GROUP BY t.id
                            ORDER BY t.name ASC";
                            
                    $result = $conn->query($sql);

                    if ($result && $result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            
                            $photo = !empty($row['profile_pic']) ? $row['profile_pic'] : 'default_avatar.png';
                            $photoPath = "../uploads/profile_pics/" . $photo;
                            $name_parts = explode(' ', trim($row['name']));
                            $initials = strtoupper(substr($name_parts[0], 0, 1) . (isset($name_parts[1]) ? substr($name_parts[1], 0, 1) : ''));
                            $qual = !empty($row['qualification']) ? htmlspecialchars($row['qualification']) : 'No Qual. Listed';
                            $address = !empty($row['address']) ? htmlspecialchars($row['address']) : 'No Address Listed';

                            echo "<tr>";
                            
                            // Name Column
                            echo "<td>
                                    <div class='teacher-meta'>";
                                        if (file_exists($photoPath) && $photo !== 'default_avatar.png') {
                                            echo "<img src='$photoPath' class='teacher-pic' alt='Photo'>";
                                        } else {
                                            echo "<div class='teacher-initials'>$initials</div>";
                                        }
                                        echo "<div>
                                                <div class='teacher-name'>" . htmlspecialchars($row['name']) . "</div>
                                                <div class='teacher-qual'><i class='bi bi-mortarboard-fill text-muted'></i> $qual</div>
                                              </div>
                                    </div>
                                  </td>";

                            // Assigned Classes
                            echo "<td><div class='assignment-container'>";
                                if (!empty($row['classes'])) {
                                    foreach (explode('|', $row['classes']) as $cls) {
                                        echo "<span class='badge-class'>" . htmlspecialchars($cls) . "</span>";
                                    }
                                } else {
                                    echo "<span class='text-muted small italic'>Unassigned</span>";
                                }
                            echo "</div></td>";

                            // Assigned Subjects
                            echo "<td><div class='assignment-container'>";
                                if (!empty($row['subjects'])) {
                                    foreach (explode('|', $row['subjects']) as $sbj) {
                                        echo "<span class='badge-subject'>" . htmlspecialchars($sbj) . "</span>";
                                    }
                                } else {
                                    echo "<span class='text-muted small italic'>Unassigned</span>";
                                }
                            echo "</div></td>";
                            
                            echo "<td><span class='id-badge'>#" . htmlspecialchars($row['id']) . "</span></td>";
                            
                            // Contact & Address Column
                            echo "<td>
                                    <div class='contact-block'>
                                        <a href='mailto:" . htmlspecialchars($row['email']) . "' class='email-link' title='Email Teacher'><i class='bi bi-envelope-fill me-2'></i>" . htmlspecialchars($row['email']) . "</a>
                                        <div class='phone-text'><i class='bi bi-telephone-fill me-2 text-muted'></i>" . htmlspecialchars($row['phone'] ?? 'N/A') . "</div>
                                        <div class='address-text' title='$address'><i class='bi bi-geo-alt-fill me-2 text-muted'></i>$address</div>
                                    </div>
                                  </td>";
                            
                            echo "<td class='actions-cell'>";
                            // Edit Button
                            echo "<a href='edit_teacher.php?id=" . $row['id'] . "' class='action-btn btn-edit' title='Edit Details'><i class='bi bi-pencil-fill'></i></a>";
                            // Delete Button
                            echo "<a href='delete_teacher.php?id=" . $row['id'] . "' class='action-btn btn-delete' title='Delete' onclick='return confirm(\"Are you sure you want to permanently delete this teacher? This will also remove their assignments.\");'><i class='bi bi-trash3-fill'></i></a>";
                            echo "</td>";
                            
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='6' class='empty-state'><i class='bi bi-people-fill'></i><br>No teachers found. Click 'Add New Teacher' to begin.</td></tr>";
                    }
                    ?>

                </tbody>
            </table>
        </div>
    </div>
</div>
<?php 
include("../includes/header.php");
include("../includes/sidebar.php");
require_once("../config/db.php");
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
    --accent-faint:  rgba(222, 51, 51, 0.08);
    --off-white:     #f8fafc;
    --border:        #e2e8f0;
    --text-mid:      #475569;
    --text-light:    #94a3b8;
    --font-head:     'Poppins', sans-serif;
    --font-main:     'Inter', sans-serif;
}

/* Page Header */
.page-header {
    margin-bottom: 28px;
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

/* Data Cards */
.data-card {
    background: #fff;
    border-radius: 12px;
    border: 1px solid var(--border);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    padding: 28px;
    margin-bottom: 24px;
    height: calc(100% - 24px);
}
.section-title {
    font-family: var(--font-head);
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--accent);
    margin: 0 0 20px;
    display: flex;
    align-items: center;
    gap: 12px;
}
.section-title::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border);
}

/* Form Elements */
.custom-label {
    font-family: var(--font-main);
    font-size: 13px;
    font-weight: 600;
    color: var(--primary);
    margin-bottom: 8px;
    display: block;
}
.custom-input {
    width: 100%;
    padding: 12px 14px;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    font-family: var(--font-main);
    font-size: 14px;
    color: var(--primary);
    background: var(--off-white);
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
    margin-bottom: 24px;
}
.custom-input:focus {
    outline: none;
    border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.05);
    background: #fff;
}
.custom-input::placeholder {
    color: var(--text-light);
}

/* Action Button */
.btn-save {
    background: var(--accent);
    color: #fff;
    border: none;
    padding: 14px 20px;
    border-radius: 8px;
    font-family: var(--font-main);
    font-weight: 700;
    font-size: 14.5px;
    cursor: pointer;
    transition: all 0.2s;
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    box-shadow: 0 4px 14px rgba(222, 51, 51, 0.25);
}
.btn-save:hover {
    background: var(--accent-dark);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(222, 51, 51, 0.35);
}

/* Custom Table */
.table-wrapper {
    overflow-x: auto;
}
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
    letter-spacing: 0.1em;
    color: var(--text-light);
    border-bottom: 2px solid var(--border);
    background: rgba(15, 23, 42, 0.02);
}
.custom-table th.text-end {
    text-align: right;
}
.custom-table td {
    padding: 14px 16px;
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

/* Table Badges & Actions */
.id-badge {
    background: #f1f5f9;
    color: var(--text-mid);
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 12.5px;
    font-weight: 600;
    font-family: monospace;
}
.subject-badge {
    background: #f1f5f9;
    color: var(--primary-light);
    border: 1px solid var(--border);
    padding: 5px 12px;
    border-radius: 6px;
    font-size: 12.5px;
    font-weight: 600;
}
.actions-cell {
    text-align: right;
    white-space: nowrap;
}
.action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.2s;
    font-size: 15px;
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
    padding: 50px 20px;
    color: var(--text-light);
}
.empty-state i {
    font-size: 38px;
    color: var(--border);
    margin-bottom: 12px;
    display: block;
}

/* Grid Layout Override for form height */
.row {
    display: flex;
    flex-wrap: wrap;
    margin-right: -12px;
    margin-left: -12px;
}
.col-lg-4, .col-lg-8 {
    padding-right: 12px;
    padding-left: 12px;
}
@media (min-width: 992px) {
    .col-lg-4 { flex: 0 0 33.333333%; max-width: 33.333333%; }
    .col-lg-8 { flex: 0 0 66.666667%; max-width: 66.666667%; }
}
@media (max-width: 991px) {
    .col-lg-4, .col-lg-8 { flex: 0 0 100%; max-width: 100%; }
}
</style>

<div class="content main-content">

    <div class="page-header">
        <h2 class="page-title">Manage Subjects</h2>
    </div>

    <div class="row">
        
        <div class="col-lg-4">
            <div class="data-card">
                <div class="section-title">Add New Subject</div>
                
                <form method="POST" action="insert_subject.php">
                    <label class="custom-label">Subject Name</label>
                    <input type="text" name="subject_name" placeholder="e.g. Mathematics" class="custom-input" required>
                    
                    <button type="submit" class="btn-save">
                        <i class="bi bi-plus-circle"></i> Add Subject
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="data-card">
                <div class="section-title">Subject Directory</div>

                <div class="table-wrapper">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>System ID</th>
                                <th>Subject Name</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>

                            <?php
                            $result = $conn->query("SELECT * FROM subjects ORDER BY subject_name ASC");

                            if ($result->num_rows > 0) {
                                while($row = $result->fetch_assoc()){
                                    echo "<tr>";
                                    
                                    echo "<td><span class='id-badge'>#" . htmlspecialchars($row['id']) . "</span></td>";
                                    echo "<td><span class='subject-badge'>" . htmlspecialchars($row['subject_name']) . "</span></td>";
                                    
                                    echo "<td class='actions-cell'>";
                                    echo "<a href='delete_subject.php?id=" . $row['id'] . "' class='action-btn btn-delete' title='Delete' onclick='return confirm(\"Are you sure you want to permanently delete this subject? This may affect student grades and teacher assignments.\");'><i class='bi bi-trash3-fill'></i></a>";
                                    echo "</td>";
                                    
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr>";
                                echo "<td colspan='3' class='empty-state'>";
                                echo "<i class='bi bi-book-half'></i>";
                                echo "No subjects found. Use the form to add one.";
                                echo "</td>";
                                echo "</tr>";
                            }
                            ?>

                        </tbody>
                    </table>
                </div>

            </div>
        </div>

    </div>
</div>
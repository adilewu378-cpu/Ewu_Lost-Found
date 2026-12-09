<?php
include 'db.php';
if (!isset($_SESSION['ewu_id']) || $_SESSION['role'] != 'Admin') {
    header("Location: login.php");
    exit();
}

$allowed_tabs = ['pending_found', 'lost_requests', 'found_items', 'granted', 'history'];
$tab = (isset($_GET['tab']) && in_array($_GET['tab'], $allowed_tabs)) ? $_GET['tab'] : 'found_items';
$msg = "";
$err = "";

// 1. APPROVE PENDING FOUND ITEM (only if still Pending)
if (isset($_POST['approve_found_btn'])) {
    $item_id = (int)$_POST['item_id'];
    $stmt = $conn->prepare("UPDATE Items SET status = 'In_Office' WHERE item_id = ? AND report_type = 'Found' AND status = 'Pending'");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    if ($stmt->affected_rows > 0) {
        $msg = "Found Item #$item_id approved! Status is now 'In_Office'.";
    } else {
        $err = "Item #$item_id is no longer pending, so it was not changed.";
    }
}

// 2. GRANT ITEM (transaction, protects against double-granting)
if (isset($_POST['grant_matched_btn'])) {
    $found_id = (int)$_POST['found_item_id'];
    $lost_id = (int)$_POST['lost_item_id'];
    $receiver_std_id = trim($_POST['receiver_student_id']);
    $finder_std_id = trim($_POST['finder_student_id']);
    $today = date('Y-m-d');

    try {
        $conn->begin_transaction();

        // Lock both items and confirm they are still active
        $upd = $conn->prepare("UPDATE Items SET status = 'Granted'
                               WHERE (item_id = ? AND report_type = 'Found' AND status = 'In_Office')
                                  OR (item_id = ? AND report_type = 'Lost' AND status = 'Pending')");
        $upd->bind_param("ii", $found_id, $lost_id);
        $upd->execute();

        if ($upd->affected_rows !== 2) {
            throw new Exception("One of the items is no longer active.");
        }

        $ins = $conn->prepare("INSERT INTO Granted_Records (found_item_id, lost_item_id, receiver_student_id, finder_student_id, granted_date) VALUES (?, ?, ?, ?, ?)");
        $ins->bind_param("iisss", $found_id, $lost_id, $receiver_std_id, $finder_std_id, $today);
        $ins->execute();

        $conn->commit();
        $msg = "Item successfully GRANTED to Student ID: " . htmlspecialchars($receiver_std_id) . "! Moved to Granted Items list.";
    } catch (Exception $e) {
        $conn->rollback();
        $err = "Grant failed: " . $e->getMessage() . " Please refresh and try again.";
    }
}

// 3. DELETE INVALID RECORD (POST only, not Granted)
if (isset($_POST['delete_btn'])) {
    $del_id = (int)$_POST['delete_id'];
    $from_tab = (isset($_POST['from_tab']) && in_array($_POST['from_tab'], $allowed_tabs)) ? $_POST['from_tab'] : 'found_items';
    try {
        $stmt = $conn->prepare("DELETE FROM Items WHERE item_id = ? AND status != 'Granted'");
        $stmt->bind_param("i", $del_id);
        $stmt->execute();
    } catch (Exception $e) {
        // ignore, record may be referenced elsewhere
    }
    header("Location: admin_dashboard.php?tab=" . $from_tab);
    exit();
}

// Helper: one matched lost-request card with a Grant button
function renderMatchCard($m, $fid, $finder_student_id, $isExact) {
    ?>
    <div class="match-card" style="<?php echo $isExact ? 'border-left:4px solid #16a34a;' : 'border-left:4px solid #eab308;'; ?>">
        <div>
            <b>Student ID: <?php echo htmlspecialchars($m['student_id']); ?></b>
            (<?php echo htmlspecialchars($m['full_name']); ?> | <?php echo htmlspecialchars($m['phone']); ?>)
        </div>
        <div style="font-size:12.5px; color:#64748b; margin-top:4px;">
            Lost item: <b><?php echo htmlspecialchars($m['item_name']); ?></b> | Date: <?php echo htmlspecialchars($m['item_date']); ?>
        </div>
        <div class="desc-lost">
            <b>Loser's Description:</b><br>
            <?php echo htmlspecialchars($m['secret_description']); ?>
        </div>
        <div class="action-row">
            <form method="POST" style="margin:0;" onsubmit="return confirm('Grant this item to this student?');">
                <input type="hidden" name="found_item_id" value="<?php echo (int)$fid; ?>">
                <input type="hidden" name="lost_item_id" value="<?php echo (int)$m['item_id']; ?>">
                <input type="hidden" name="receiver_student_id" value="<?php echo htmlspecialchars($m['student_id']); ?>">
                <input type="hidden" name="finder_student_id" value="<?php echo htmlspecialchars($finder_student_id); ?>">
                <button type="submit" name="grant_matched_btn" class="btn-grant">Descriptions Match -> Grant Item</button>
            </form>
        </div>
    </div>
    <?php
}

// Helper: small delete form
function renderDeleteForm($id, $tab, $label, $confirmText) {
    ?>
    <form method="POST" style="margin:0; display:inline;" onsubmit="return confirm('<?php echo htmlspecialchars($confirmText, ENT_QUOTES); ?>');">
        <input type="hidden" name="delete_id" value="<?php echo (int)$id; ?>">
        <input type="hidden" name="from_tab" value="<?php echo htmlspecialchars($tab); ?>">
        <button type="submit" name="delete_btn" class="btn-danger"><?php echo htmlspecialchars($label); ?></button>
    </form>
    <?php
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel - EWU Lost & Found</title>
    <?php renderStyles(); ?>
</head>
<body>

<div class="navbar">
    <h2>EWU Security Admin Panel</h2>
    <div class="nav-links">
        <a href="admin_dashboard.php?tab=pending_found" class="<?php if($tab=='pending_found') echo 'active'; ?>">Pending Found Submissions</a>
        <a href="admin_dashboard.php?tab=lost_requests" class="<?php if($tab=='lost_requests') echo 'active'; ?>">View Lost Requests</a>
        <a href="admin_dashboard.php?tab=found_items" class="<?php if($tab=='found_items') echo 'active'; ?>">View Found Items (Match & Grant)</a>
        <a href="admin_dashboard.php?tab=granted" class="<?php if($tab=='granted') echo 'active'; ?>">Granted Items</a>
        <a href="admin_dashboard.php?tab=history" class="<?php if($tab=='history') echo 'active'; ?>">Status History</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</div>

<div class="container">
    <?php if($msg != "") echo "<div class='alert'>$msg</div>"; ?>
    <?php if($err != "") echo "<div class='alert alert-err'>" . htmlspecialchars($err) . "</div>"; ?>

    <?php if ($tab == 'pending_found'): ?>
    <!-- TAB 1: PENDING FOUND SUBMISSIONS -->
    <div class="box">
        <h3>Pending Found Item Submissions (Approve when deposited in Office)</h3>
        <table>
            <tr>
                <th>Item ID</th>
                <th>Submitted By (Student ID & Name)</th>
                <th>Item Name</th>
                <th>Category</th>
                <th>Found Location</th>
                <th>Date Found</th>
                <th>Secret Description</th>
                <th>Current Status</th>
                <th>Action</th>
            </tr>
            <?php
            $pending_found = $conn->query("
                SELECT i.*, c.category_name, l.area_name, u.full_name, u.phone
                FROM Items i
                JOIN Categories c ON i.category_id = c.category_id
                JOIN Locations l ON i.location_id = l.location_id
                JOIN Users u ON i.student_id = u.ewu_id
                WHERE i.report_type = 'Found' AND i.status = 'Pending'
                ORDER BY i.item_id DESC
            ");
            if ($pending_found->num_rows > 0):
                while($pf = $pending_found->fetch_assoc()):
            ?>
            <tr>
                <td>#<?php echo $pf['item_id']; ?></td>
                <td>
                    <b><?php echo htmlspecialchars($pf['student_id']); ?></b><br>
                    <?php echo htmlspecialchars($pf['full_name']); ?><br>
                    <small><?php echo htmlspecialchars($pf['phone']); ?></small>
                </td>
                <td><b><?php echo htmlspecialchars($pf['item_name']); ?></b></td>
                <td><?php echo htmlspecialchars($pf['category_name']); ?></td>
                <td><?php echo htmlspecialchars($pf['area_name']); ?></td>
                <td><?php echo htmlspecialchars($pf['item_date']); ?></td>
                <td><div class="desc-found"><?php echo htmlspecialchars($pf['secret_description']); ?></div></td>
                <td><span class="badge badge-Pending"><?php echo htmlspecialchars($pf['status']); ?></span></td>
                <td>
                    <div class="action-row" style="margin-top:0;">
                        <form method="POST" style="margin:0;">
                            <input type="hidden" name="item_id" value="<?php echo (int)$pf['item_id']; ?>">
                            <button type="submit" name="approve_found_btn" class="btn-grant">Approve (In_Office)</button>
                        </form>
                        <?php renderDeleteForm($pf['item_id'], 'pending_found', 'Delete', 'Reject and delete this submission?'); ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="9" style="text-align:center;">No pending Found submissions waiting for approval.</td></tr>
            <?php endif; ?>
        </table>
    </div>

    <?php elseif ($tab == 'lost_requests'): ?>
    <!-- TAB 2: LOST REQUESTS -->
    <div class="box">
        <h3>Student Lost Item Requests (Waiting for Matching & Grant)</h3>
        <table>
            <tr>
                <th>Req ID</th>
                <th>Requested By (Student ID & Name)</th>
                <th>Lost Item Name</th>
                <th>Category</th>
                <th>Lost Location</th>
                <th>Date Lost</th>
                <th>Student's Description / Proof</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            <?php
            $lost_reqs = $conn->query("
                SELECT i.*, c.category_name, l.area_name, u.full_name, u.phone
                FROM Items i
                JOIN Categories c ON i.category_id = c.category_id
                JOIN Locations l ON i.location_id = l.location_id
                JOIN Users u ON i.student_id = u.ewu_id
                WHERE i.report_type = 'Lost' AND i.status = 'Pending'
                ORDER BY i.item_id DESC
            ");
            if ($lost_reqs->num_rows > 0):
                while($lr = $lost_reqs->fetch_assoc()):
            ?>
            <tr>
                <td>#<?php echo $lr['item_id']; ?></td>
                <td>
                    <b><?php echo htmlspecialchars($lr['student_id']); ?></b><br>
                    <?php echo htmlspecialchars($lr['full_name']); ?><br>
                    <small><?php echo htmlspecialchars($lr['phone']); ?></small>
                </td>
                <td><b><?php echo htmlspecialchars($lr['item_name']); ?></b></td>
                <td><?php echo htmlspecialchars($lr['category_name']); ?></td>
                <td><?php echo htmlspecialchars($lr['area_name']); ?></td>
                <td><?php echo htmlspecialchars($lr['item_date']); ?></td>
                <td><div class="desc-lost"><?php echo htmlspecialchars($lr['secret_description']); ?></div></td>
                <td><span class="badge badge-Pending"><?php echo htmlspecialchars($lr['status']); ?></span></td>
                <td><?php renderDeleteForm($lr['item_id'], 'lost_requests', 'Delete', 'Delete this Lost request?'); ?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="9" style="text-align:center;">No pending Lost requests right now.</td></tr>
            <?php endif; ?>
        </table>
    </div>

    <?php elseif ($tab == 'found_items'): ?>
    <!-- TAB 3: FOUND ITEMS (MATCH & GRANT) -->
    <?php $categories = $conn->query("SELECT * FROM Categories"); ?>
    <div class="box">
        <h3>Found Items in Office (Filter by Category, Compare Descriptions & Grant)</h3>

        <form method="GET" style="display:flex; gap:10px; max-width:460px; margin-bottom:18px;">
            <input type="hidden" name="tab" value="found_items">
            <select name="cat_id">
                <option value="0">-- Show All Categories --</option>
                <?php
                while($c = $categories->fetch_assoc()):
                    $sel = (isset($_GET['cat_id']) && $_GET['cat_id'] == $c['category_id']) ? 'selected' : '';
                ?>
                    <option value="<?php echo $c['category_id']; ?>" <?php echo $sel; ?>><?php echo htmlspecialchars($c['category_name']); ?></option>
                <?php endwhile; ?>
            </select>
            <button type="submit">Search Category</button>
        </form>

        <table>
            <tr>
                <th>Item ID & Status</th>
                <th>Submitted By (Finder Student ID)</th>
                <th>Item Name, Category, Location & Date</th>
                <th>Found Item Secret Description</th>
                <th>Matched Lost Requests (Exact & Possible)</th>
                <th>Delete</th>
            </tr>
            <?php
            $cat_filter = isset($_GET['cat_id']) ? (int)$_GET['cat_id'] : 0;
            $sql = "SELECT i.*, c.category_name, l.area_name, u.full_name, u.phone
                    FROM Items i
                    JOIN Categories c ON i.category_id = c.category_id
                    JOIN Locations l ON i.location_id = l.location_id
                    JOIN Users u ON i.student_id = u.ewu_id
                    WHERE i.report_type = 'Found' AND i.status = 'In_Office'";
            if ($cat_filter > 0) {
                $sql .= " AND i.category_id = ?";
            }
            $sql .= " ORDER BY i.item_id DESC";

            $fstmt = $conn->prepare($sql);
            if ($cat_filter > 0) {
                $fstmt->bind_param("i", $cat_filter);
            }
            $fstmt->execute();
            $found_list = $fstmt->get_result();

            if ($found_list->num_rows > 0):
                while($f = $found_list->fetch_assoc()):
                    $fid = (int)$f['item_id'];
                    $f_cat = (int)$f['category_id'];
                    $f_loc = (int)$f['location_id'];
                    $f_date = $f['item_date'];
                    $f_name = $f['item_name'];
                    $f_std = $f['student_id'];

                    // Same category + location, similar name, date within 7 days; flag exact ones
                    $match_stmt = $conn->prepare("
                        SELECT l_item.*, u.full_name, u.phone,
                               (LOWER(l_item.item_name) = LOWER(?) AND l_item.item_date = ?) AS is_exact
                        FROM Items l_item
                        JOIN Users u ON l_item.student_id = u.ewu_id
                        WHERE l_item.report_type = 'Lost'
                          AND l_item.status = 'Pending'
                          AND l_item.category_id = ?
                          AND l_item.location_id = ?
                          AND ABS(DATEDIFF(l_item.item_date, ?)) <= 7
                          AND (LOWER(l_item.item_name) LIKE CONCAT('%', LOWER(?), '%')
                               OR LOWER(?) LIKE CONCAT('%', LOWER(l_item.item_name), '%'))
                          AND l_item.student_id != ?
                        ORDER BY is_exact DESC, l_item.item_date DESC
                    ");
                    $match_stmt->bind_param("ssiissss", $f_name, $f_date, $f_cat, $f_loc, $f_date, $f_name, $f_name, $f_std);
                    $match_stmt->execute();
                    $all_matches = $match_stmt->get_result();

                    $exact_list = [];
                    $similar_list = [];
                    while ($mrow = $all_matches->fetch_assoc()) {
                        if ($mrow['is_exact']) { $exact_list[] = $mrow; } else { $similar_list[] = $mrow; }
                    }
            ?>
            <tr>
                <td>
                    <b>#<?php echo $fid; ?></b><br><br>
                    <span class="badge badge-In_Office"><?php echo htmlspecialchars($f['status']); ?></span>
                </td>
                <td>
                    <b>ID: <?php echo htmlspecialchars($f['student_id']); ?></b><br>
                    <?php echo htmlspecialchars($f['full_name']); ?><br>
                    <small><?php echo htmlspecialchars($f['phone']); ?></small>
                </td>
                <td>
                    <b><?php echo htmlspecialchars($f['item_name']); ?></b><br>
                    Category: <b><?php echo htmlspecialchars($f['category_name']); ?></b><br>
                    Location: <b><?php echo htmlspecialchars($f['area_name']); ?></b><br>
                    Date: <b><?php echo htmlspecialchars($f['item_date']); ?></b>
                </td>
                <td>
                    <div class="desc-found">
                        <b>Finder's Secret Note:</b><br>
                        <?php echo htmlspecialchars($f['secret_description']); ?>
                    </div>
                </td>
                <td>
                    <div style="font-weight:700; color:#16a34a; margin-bottom:6px;">
                        Exact Matches (<?php echo count($exact_list); ?>)
                    </div>
                    <?php if (count($exact_list) > 0): ?>
                        <?php foreach ($exact_list as $m) renderMatchCard($m, $fid, $f['student_id'], true); ?>
                    <?php else: ?>
                        <div style="color:#64748b; margin-bottom:10px;">No exact match (same name, category, location and date).</div>
                    <?php endif; ?>

                    <div style="font-weight:700; color:#b45309; margin:12px 0 6px;">
                        Possible Matches (<?php echo count($similar_list); ?>)
                    </div>
                    <?php if (count($similar_list) > 0): ?>
                        <?php foreach ($similar_list as $m) renderMatchCard($m, $fid, $f['student_id'], false); ?>
                    <?php else: ?>
                        <div style="color:#64748b;">No similar requests found.</div>
                    <?php endif; ?>
                </td>
                <td><?php renderDeleteForm($fid, 'found_items', 'Delete', 'Delete this Found item?'); ?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="6" style="text-align:center;">No Found items currently in office for this category.</td></tr>
            <?php endif; ?>
        </table>
    </div>

    <?php elseif ($tab == 'granted'): ?>
    <!-- TAB 4: GRANTED ITEMS HISTORY -->
    <div class="box">
        <h3>Granted Items List (Handed Over to Verified Students)</h3>

        <form method="GET" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end; max-width:620px; margin-bottom:18px;">
            <input type="hidden" name="tab" value="granted">
            <div style="flex:1; min-width:150px;">
                <label>From</label>
                <input type="date" name="from" value="<?php echo htmlspecialchars($_GET['from'] ?? ''); ?>">
            </div>
            <div style="flex:1; min-width:150px;">
                <label>To</label>
                <input type="date" name="to" value="<?php echo htmlspecialchars($_GET['to'] ?? ''); ?>">
            </div>
            <button type="submit">Filter</button>
            <a href="admin_dashboard.php?tab=granted" class="btn" style="background:#64748b;">Reset</a>
        </form>

        <table>
            <tr>
                <th>Grant ID</th>
                <th>Receiver Student ID</th>
                <th>Receiver Name</th>
                <th>Receiver Phone</th>
                <th>Granted Item Name</th>
                <th>Category & Location</th>
                <th>Submitted By (Finder ID)</th>
                <th>Status</th>
                <th>Granted Date</th>
            </tr>
            <?php
            $granted = $conn->query("SELECT * FROM Granted_Items_View ORDER BY grant_id DESC");

            $gfrom = $_GET['from'] ?? '';
            $gto = $_GET['to'] ?? '';
            $use_proc = preg_match('/^\d{4}-\d{2}-\d{2}$/', $gfrom) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $gto);
            if ($use_proc) {
                $gstmt = $conn->prepare("CALL get_granted_between(?, ?)");
                $gstmt->bind_param("ss", $gfrom, $gto);
                $gstmt->execute();
                $granted = $gstmt->get_result();
            }

            if ($granted->num_rows > 0):
                while($g = $granted->fetch_assoc()):
            ?>
            <tr>
                <td>#<?php echo $g['grant_id']; ?></td>
                <td><b><?php echo htmlspecialchars($g['receiver_id']); ?></b></td>
                <td><?php echo htmlspecialchars($g['receiver_name']); ?></td>
                <td><?php echo htmlspecialchars($g['receiver_phone']); ?></td>
                <td><b><?php echo htmlspecialchars($g['item_name']); ?></b></td>
                <td><?php echo htmlspecialchars($g['category_name']) . " (" . htmlspecialchars($g['area_name']) . ")"; ?></td>
                <td><?php echo htmlspecialchars($g['finder_id']) . " (" . htmlspecialchars($g['finder_name']) . ")"; ?></td>
                <td><span class="badge badge-Granted">Granted</span></td>
                <td><?php echo htmlspecialchars($g['granted_date']); ?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="9" style="text-align:center;">No items have been granted yet.</td></tr>
            <?php endif; ?>
        </table>
        <?php if ($use_proc) { $gstmt->close(); while ($conn->more_results()) { $conn->next_result(); } } ?>
    </div>

    <?php elseif ($tab == 'history'): ?>
    <!-- TAB 5: STATUS HISTORY (filled by database triggers) -->
    <div class="box">
        <h3>Status Change History (latest 100)</h3>
        <table>
            <tr><th>Log ID</th><th>Item</th><th>Type</th><th>Old Status</th><th>New Status</th><th>Changed At</th></tr>
            <?php
            $hist = $conn->query("SELECT a.*, i.item_name, i.report_type
                                  FROM Item_Status_Audit a
                                  LEFT JOIN Items i ON a.item_id = i.item_id
                                  ORDER BY a.audit_id DESC LIMIT 100");
            if ($hist && $hist->num_rows > 0):
                while ($h = $hist->fetch_assoc()):
            ?>
            <tr>
                <td>#<?php echo (int)$h['audit_id']; ?></td>
                <td><b><?php echo htmlspecialchars($h['item_name'] ?? 'Deleted item'); ?></b> (#<?php echo (int)$h['item_id']; ?>)</td>
                <td><?php echo htmlspecialchars($h['report_type'] ?? '-'); ?></td>
                <td><span class="badge badge-<?php echo htmlspecialchars($h['old_status']); ?>"><?php echo htmlspecialchars($h['old_status']); ?></span></td>
                <td><span class="badge badge-<?php echo htmlspecialchars($h['new_status']); ?>"><?php echo htmlspecialchars($h['new_status']); ?></span></td>
                <td><?php echo htmlspecialchars($h['changed_at']); ?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="6" style="text-align:center;">No status changes recorded yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>

    <div class="box">
        <h3>Deleted Records (latest 100)</h3>
        <table>
            <tr><th>Log ID</th><th>Item ID</th><th>Type</th><th>Student ID</th><th>Item Name</th><th>Last Status</th><th>Deleted At</th></tr>
            <?php
            $dels = $conn->query("SELECT * FROM Item_Delete_Audit ORDER BY audit_id DESC LIMIT 100");
            if ($dels && $dels->num_rows > 0):
                while ($d = $dels->fetch_assoc()):
            ?>
            <tr>
                <td>#<?php echo (int)$d['audit_id']; ?></td>
                <td>#<?php echo (int)$d['item_id']; ?></td>
                <td><?php echo htmlspecialchars($d['report_type']); ?></td>
                <td><?php echo htmlspecialchars($d['student_id']); ?></td>
                <td><b><?php echo htmlspecialchars($d['item_name']); ?></b></td>
                <td><?php echo htmlspecialchars($d['last_status']); ?></td>
                <td><?php echo htmlspecialchars($d['deleted_at']); ?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="7" style="text-align:center;">No deleted records yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>
    <?php endif; ?>
</div>

</body>
</html>
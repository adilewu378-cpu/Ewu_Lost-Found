<?php
include 'db.php';
if (!isset($_SESSION['ewu_id']) || $_SESSION['role'] != 'Student') {
    header("Location: login.php");
    exit();
}

$my_std_id = $_SESSION['ewu_id'];
$page = isset($_GET['page']) ? $_GET['page'] : 'office_items';
$msg = "";
$err = "";

// 1. CREATE FOUND ITEM REQUEST (Status starts as 'Pending' until Admin approves)
if (isset($_POST['submit_found'])) {
    $name = trim($_POST['item_name']);
    $cat_id = (int)$_POST['category_id'];
    $loc_id = (int)$_POST['location_id'];
    $date = $_POST['item_date'];
    $desc = trim($_POST['secret_description']);

    // Check only active (Pending / In_Office) items. Ignore 'Granted' items!
    $chk = $conn->prepare("SELECT item_id FROM Items WHERE student_id = ? AND LOWER(item_name) = LOWER(?) AND category_id = ? AND location_id = ? AND item_date = ? AND status != 'Granted'");
    $chk->bind_param("ssiis", $my_std_id, $name, $cat_id, $loc_id, $date);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        $err = "Action Blocked: You already have an active Lost/Found record for this exact item on this date and location!";
    } else {
        $stmt = $conn->prepare("INSERT INTO Items (item_name, category_id, location_id, report_type, item_date, secret_description, status, student_id) VALUES (?, ?, ?, 'Found', ?, ?, 'Pending', ?)");
        $stmt->bind_param("siisss", $name, $cat_id, $loc_id, $date, $desc, $my_std_id);
        if ($stmt->execute()) {
            $msg = "Found item submitted! Status is 'Pending' until Admin receives & approves it in the office.";
        }
    }
}

// 2. CREATE LOST ITEM REQUEST (Prevents student who submitted active Found item from requesting Lost on same item)
if (isset($_POST['submit_lost'])) {
    $name = trim($_POST['item_name']);
    $cat_id = (int)$_POST['category_id'];
    $loc_id = (int)$_POST['location_id'];
    $date = $_POST['item_date'];
    $desc = trim($_POST['secret_description']);

    // Rule Check: Only check active records where status != 'Granted'
    $chk = $conn->prepare("SELECT report_type FROM Items WHERE student_id = ? AND LOWER(item_name) = LOWER(?) AND category_id = ? AND location_id = ? AND item_date = ? AND status != 'Granted'");
    $chk->bind_param("ssiis", $my_std_id, $name, $cat_id, $loc_id, $date);
    $chk->execute();
    $res_chk = $chk->get_result();

    if ($row_chk = $res_chk->fetch_assoc()) {
        if ($row_chk['report_type'] == 'Found') {
            $err = "Security Rule Violation: You have an active FOUND submission for this item! You cannot submit a LOST request for it.";
        } else {
            $err = "Duplicate Request: You already have an active Lost request for this item!";
        }
    } else {
        $stmt = $conn->prepare("INSERT INTO Items (item_name, category_id, location_id, report_type, item_date, secret_description, status, student_id) VALUES (?, ?, ?, 'Lost', ?, ?, 'Pending', ?)");
        $stmt->bind_param("siisss", $name, $cat_id, $loc_id, $date, $desc, $my_std_id);
        if ($stmt->execute()) {
            $msg = "Lost request submitted! If it matches an item in the Office, Admin will verify your description and Grant it.";
        }
    }
}

// 3. FULL UPDATE: Student updates all fields of their own Pending/In_Office submission
if (isset($_POST['update_item_btn'])) {
    $item_id = (int)$_POST['item_id'];
    $name = trim($_POST['item_name']);
    $cat_id = (int)$_POST['category_id'];
    $loc_id = (int)$_POST['location_id'];
    $date = $_POST['item_date'];
    $desc = trim($_POST['secret_description']);

    $stmt = $conn->prepare("UPDATE Items SET item_name = ?, category_id = ?, location_id = ?, item_date = ?, secret_description = ? WHERE item_id = ? AND student_id = ? AND status != 'Granted'");
    $stmt->bind_param("siissis", $name, $cat_id, $loc_id, $date, $desc, $item_id, $my_std_id);
    if ($stmt->execute()) {
        $msg = "Your item record (#$item_id) has been updated successfully!";
    }
}

// 4. DELETE: Student deletes their own submission
if (isset($_GET['del_id'])) {
    $del_id = (int)$_GET['del_id'];
    $return_page = isset($_GET['page']) ? $_GET['page'] : 'my_submissions';
    $stmt = $conn->prepare("DELETE FROM Items WHERE item_id = ? AND student_id = ? AND status != 'Granted'");
    $stmt->bind_param("is", $del_id, $my_std_id);
    $stmt->execute();
    header("Location: user_dashboard.php?page=" . $return_page);
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Student Portal - EWU Lost & Found</title>
    <?php renderStyles(); ?>
</head>
<body>

<div class="navbar">
    <h2>Student Portal | <?php echo htmlspecialchars($_SESSION['full_name']) . " (" . htmlspecialchars($my_std_id) . ")"; ?></h2>
    <div class="nav-links">
        <a href="user_dashboard.php?page=office_items" class="<?php if($page=='office_items') echo 'active'; ?>">View Items in Office</a>
        <a href="user_dashboard.php?page=report_lost" class="<?php if($page=='report_lost') echo 'active'; ?>">Request Lost Item</a>
        <a href="user_dashboard.php?page=report_found" class="<?php if($page=='report_found') echo 'active'; ?>">Submit Found Item</a>
        <a href="user_dashboard.php?page=my_submissions" class="<?php if($page=='my_submissions') echo 'active'; ?>">My Submissions (Edit/Status)</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</div>

<div class="container">
    <?php if($msg != "") echo "<div class='alert'>$msg</div>"; ?>
    <?php if($err != "") echo "<div class='alert alert-err'>$err</div>"; ?>

    <?php if ($page == 'report_lost'): ?>
    <!-- SEPARATE PAGE 1: REQUEST LOST ITEM -->
    <?php
    $categories = $conn->query("SELECT * FROM Categories");
    $locations = $conn->query("SELECT * FROM Locations");
    ?>
    <div class="box">
        <h3>Request a Lost Item (Submit details of what you lost)</h3>
        <form method="POST">
            <div class="form-grid">
                <div>
                    <label>Item Name (Be specific, e.g. Casio fx-991EX Calculator)</label>
                    <input type="text" name="item_name" required value="<?php echo isset($_GET['prefill_name']) ? htmlspecialchars($_GET['prefill_name']) : ''; ?>" placeholder="Enter item name">
                </div>
                <div>
                    <label>Category</label>
                    <select name="category_id" required>
                        <?php while($c = $categories->fetch_assoc()): 
                            $sel = (isset($_GET['prefill_cat']) && $_GET['prefill_cat'] == $c['category_id']) ? 'selected' : '';
                        ?>
                            <option value="<?php echo $c['category_id']; ?>" <?php echo $sel; ?>><?php echo htmlspecialchars($c['category_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label>Where did you lose it? (Location)</label>
                    <select name="location_id" required>
                        <?php while($l = $locations->fetch_assoc()): 
                            $sel = (isset($_GET['prefill_loc']) && $_GET['prefill_loc'] == $l['location_id']) ? 'selected' : '';
                        ?>
                            <option value="<?php echo $l['location_id']; ?>" <?php echo $sel; ?>><?php echo htmlspecialchars($l['area_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label>Date Lost</label>
                    <input type="date" name="item_date" required value="<?php echo isset($_GET['prefill_date']) ? htmlspecialchars($_GET['prefill_date']) : date('Y-m-d'); ?>">
                </div>
            </div>
            <div style="margin-top: 15px;">
                <label>Secret Proof / Detailed Description (Marks, scratches, ID inside - Admin will compare this)</label>
                <textarea name="secret_description" rows="3" required placeholder="Write exact identification details so Admin can match and Grant the item to you..."></textarea>
            </div>
            <br>
            <button type="submit" name="submit_lost">Submit Lost Request</button>
        </form>
    </div>

    <?php elseif ($page == 'report_found'): ?>
    <!-- SEPARATE PAGE 2: SUBMIT FOUND ITEM -->
    <?php
    $categories = $conn->query("SELECT * FROM Categories");
    $locations = $conn->query("SELECT * FROM Locations");
    ?>
    <div class="box">
        <h3>Submit a Found Item (Requires Admin Approval to move from Pending to In_Office)</h3>
        <form method="POST">
            <div class="form-grid">
                <div>
                    <label>Found Item Name</label>
                    <input type="text" name="item_name" required placeholder="e.g. Casio fx-991EX Calculator">
                </div>
                <div>
                    <label>Category</label>
                    <select name="category_id" required>
                        <?php while($c = $categories->fetch_assoc()): ?>
                            <option value="<?php echo $c['category_id']; ?>"><?php echo htmlspecialchars($c['category_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label>Where did you find it? (Location)</label>
                    <select name="location_id" required>
                        <?php while($l = $locations->fetch_assoc()): ?>
                            <option value="<?php echo $l['location_id']; ?>"><?php echo htmlspecialchars($l['area_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label>Date Found</label>
                    <input type="date" name="item_date" required value="<?php echo date('Y-m-d'); ?>">
                </div>
            </div>
            <div style="margin-top: 15px;">
                <label>Hidden Identification Description (Hidden from public, only Admin will see)</label>
                <textarea name="secret_description" rows="3" required placeholder="Describe secret marks, scratches, or contents inside..."></textarea>
            </div>
            <br>
            <button type="submit" name="submit_found">Submit Found Item to Admin</button>
        </form>
    </div>

    <?php elseif ($page == 'my_submissions'): ?>
    <!-- SEPARATE PAGE 3: MY SUBMISSIONS (SEPARATED TABLES FOR LOST & FOUND + FULL UPDATE) -->

    <?php if (isset($_GET['edit_id'])):
        $edit_id = (int)$_GET['edit_id'];
        $stmt_e = $conn->prepare("SELECT * FROM Items WHERE item_id = ? AND student_id = ? AND status != 'Granted'");
        $stmt_e->bind_param("is", $edit_id, $my_std_id);
        $stmt_e->execute();
        $edit_item = $stmt_e->get_result()->fetch_assoc();
        if ($edit_item):
            $categories = $conn->query("SELECT * FROM Categories");
            $locations = $conn->query("SELECT * FROM Locations");
    ?>
    <div class="box" style="border: 2px solid #2563eb;">
        <h3>Update <?php echo $edit_item['report_type']; ?> Item Details (#<?php echo $edit_item['item_id']; ?>)</h3>
        <form method="POST" action="user_dashboard.php?page=my_submissions">
            <input type="hidden" name="item_id" value="<?php echo $edit_item['item_id']; ?>">
            <div class="form-grid">
                <div>
                    <label>Item Name</label>
                    <input type="text" name="item_name" required value="<?php echo htmlspecialchars($edit_item['item_name']); ?>">
                </div>
                <div>
                    <label>Category</label>
                    <select name="category_id">
                        <?php while($c = $categories->fetch_assoc()): ?>
                            <option value="<?php echo $c['category_id']; ?>" <?php if($edit_item['category_id']==$c['category_id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($c['category_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label>Location</label>
                    <select name="location_id">
                        <?php while($l = $locations->fetch_assoc()): ?>
                            <option value="<?php echo $l['location_id']; ?>" <?php if($edit_item['location_id']==$l['location_id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($l['area_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label>Date</label>
                    <input type="date" name="item_date" required value="<?php echo $edit_item['item_date']; ?>">
                </div>
            </div>
            <div style="margin-top: 12px;">
                <label>Secret Description</label>
                <textarea name="secret_description" rows="2" required><?php echo htmlspecialchars($edit_item['secret_description']); ?></textarea>
            </div>
            <div class="action-row">
                <button type="submit" name="update_item_btn" class="btn-grant">Save Updated Info</button>
                <a href="user_dashboard.php?page=my_submissions" class="btn btn-danger">Cancel</a>
            </div>
        </form>
    </div>
    <?php endif; endif; ?>

    <!-- MY LOST REQUESTS TABLE -->
    <div class="box">
        <h3>My Lost Item Requests</h3>
        <table>
            <tr>
                <th>ID</th>
                <th>Item Name</th>
                <th>Category</th>
                <th>Lost Location</th>
                <th>Date Lost</th>
                <th>My Secret Description</th>
                <th>Current Status</th>
                <th>Action (Update / Delete)</th>
            </tr>
            <?php
            $my_lost = $conn->query("
                SELECT i.*, c.category_name, l.area_name 
                FROM Items i
                JOIN Categories c ON i.category_id = c.category_id
                JOIN Locations l ON i.location_id = l.location_id
                WHERE i.student_id = '$my_std_id' AND i.report_type = 'Lost'
                ORDER BY i.item_id DESC
            ");
            if ($my_lost->num_rows > 0):
                while($row = $my_lost->fetch_assoc()):
            ?>
            <tr>
                <td>#<?php echo $row['item_id']; ?></td>
                <td><b><?php echo htmlspecialchars($row['item_name']); ?></b></td>
                <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                <td><?php echo htmlspecialchars($row['area_name']); ?></td>
                <td><?php echo $row['item_date']; ?></td>
                <td><?php echo htmlspecialchars($row['secret_description']); ?></td>
                <td><span class="badge badge-<?php echo $row['status']; ?>"><?php echo $row['status']; ?></span></td>
                <td>
                    <?php if($row['status'] != 'Granted'): ?>
                    <div class="action-row" style="margin-top:0;">
                        <a href="user_dashboard.php?page=my_submissions&edit_id=<?php echo $row['item_id']; ?>" class="btn">Edit All</a>
                        <a href="user_dashboard.php?page=my_submissions&del_id=<?php echo $row['item_id']; ?>" class="btn btn-danger" onclick="return confirm('Delete this Lost request?');">Delete</a>
                    </div>
                    <?php else: ?>
                        <b style="color:#16a34a;">Item Granted to You!</b>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="8" style="text-align:center;">You have not submitted any Lost requests yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>

    <!-- MY FOUND SUBMISSIONS TABLE -->
    <div class="box">
        <h3>My Found Item Submissions</h3>
        <table>
            <tr>
                <th>ID</th>
                <th>Item Name</th>
                <th>Category</th>
                <th>Found Location</th>
                <th>Date Found</th>
                <th>Secret Description</th>
                <th>Current Status</th>
                <th>Action (Update / Delete)</th>
            </tr>
            <?php
            $my_found = $conn->query("
                SELECT i.*, c.category_name, l.area_name 
                FROM Items i
                JOIN Categories c ON i.category_id = c.category_id
                JOIN Locations l ON i.location_id = l.location_id
                WHERE i.student_id = '$my_std_id' AND i.report_type = 'Found'
                ORDER BY i.item_id DESC
            ");
            if ($my_found->num_rows > 0):
                while($row = $my_found->fetch_assoc()):
            ?>
            <tr>
                <td>#<?php echo $row['item_id']; ?></td>
                <td><b><?php echo htmlspecialchars($row['item_name']); ?></b></td>
                <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                <td><?php echo htmlspecialchars($row['area_name']); ?></td>
                <td><?php echo $row['item_date']; ?></td>
                <td><?php echo htmlspecialchars($row['secret_description']); ?></td>
                <td><span class="badge badge-<?php echo $row['status']; ?>"><?php echo $row['status']; ?></span></td>
                <td>
                    <?php if($row['status'] != 'Granted'): ?>
                    <div class="action-row" style="margin-top:0;">
                        <a href="user_dashboard.php?page=my_submissions&edit_id=<?php echo $row['item_id']; ?>" class="btn">Edit All</a>
                        <a href="user_dashboard.php?page=my_submissions&del_id=<?php echo $row['item_id']; ?>" class="btn btn-danger" onclick="return confirm('Delete this Found submission?');">Delete</a>
                    </div>
                    <?php else: ?>
                        <b style="color:#16a34a;">Handed Over to Owner</b>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="8" style="text-align:center;">You have not submitted any Found items yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>

    <?php else: ?>
    <!-- DEFAULT PAGE: VIEW ITEMS IN OFFICE (Reads from Public_Office_Items_View - Secret details hidden) -->
    <div class="box">
        <h3>Items Currently Available in Office (Secret Description Hidden for Security)</h3>
        <form method="GET" style="display:flex; gap:10px; max-width:450px; margin-bottom:15px;">
            <input type="hidden" name="page" value="office_items">
            <input type="text" name="q" placeholder="Search item by name..." value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
            <button type="submit">Search</button>
        </form>

        <table>
            <tr>
                <th>Item ID</th>
                <th>Item Name</th>
                <th>Category</th>
                <th>Date Found</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            <?php
            $q = isset($_GET['q']) ? "%" . trim($_GET['q']) . "%" : "%";
            $stmt = $conn->prepare("SELECT * FROM Public_Office_Items_View WHERE item_name LIKE ? ORDER BY item_id DESC");
            $stmt->bind_param("s", $q);
            $stmt->execute();
            $items = $stmt->get_result();

            if ($items->num_rows > 0):
                while($item = $items->fetch_assoc()):
            ?>
            <tr>
                <td>#<?php echo $item['item_id']; ?></td>
                <td><b><?php echo htmlspecialchars($item['item_name']); ?></b></td>
                <td><?php echo htmlspecialchars($item['category_name']); ?></td>
                <td><?php echo $item['item_date']; ?></td>
                <td><span class="badge badge-In_Office"><?php echo $item['status']; ?></span></td>
                <td>
                    <?php if ($item['finder_id'] == $my_std_id): ?>
                        <span style="color:#64748b; font-weight:600;">Submitted by You (Cannot Claim)</span>
                    <?php else: ?>
                        <a href="user_dashboard.php?page=report_lost&prefill_name=<?php echo urlencode($item['item_name']); ?>&prefill_cat=<?php echo $item['category_id']; ?>&prefill_loc=<?php echo $item['location_id']; ?>&prefill_date=<?php echo $item['item_date']; ?>" class="btn">Submit Matching Lost Request</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="6" style="text-align:center;">No items currently in office matching your search.</td></tr>
            <?php endif; ?>
        </table>
    </div>
    <?php endif; ?>
</div>

</body>
</html>
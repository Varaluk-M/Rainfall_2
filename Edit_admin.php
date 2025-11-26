<?php
require_once("connect.php");

          /*session_start();
          if (!isset($_SESSION["admin_logged_in"]) || $_SESSION["admin_logged_in"] !== true) {
              header("Location: Edit_admin.php");
              exit();
          }*/
?>




<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Rainfall Data</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            padding: 30px;
        }
        .container {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        h2 {
            color: #007bff;
            margin-bottom: 20px;
        }
        .table thead {
            background-color: #007bff;
            color: white;
        }
        .table td, .table th {
            vertical-align: middle;
        }
    </style>
</head>
<body>
<div class="container">
    <!-- ✅ Header พร้อมปุ่ม Manage Data -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fa-solid fa-database"></i> Manage Rainfall Records</h2>
        <div>
            <a href="Edit_admin.php" class="btn btn-primary me-2">
                <i class="fa-solid fa-cog"></i> Manage Data
            </a>
            <a href="test.php" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <form method="get" class="row g-3 mb-4">
        <div class="col-md-6">
            <label for="station" class="form-label">Select Station</label>
            <select name="station" id="station" class="form-select" onchange="this.form.submit()">
                <option value="">-- Choose Station --</option>
                <?php
                $result = $mysqli->query("SELECT station_code, station_name FROM basestation");
                while ($row = $result->fetch_assoc()) {
                    $selected = (isset($_GET['station']) && $_GET['station'] == $row['station_code']) ? 'selected' : '';
                    echo "<option value='{$row['station_code']}' $selected>{$row['station_name']}</option>";
                }
                ?>
            </select>
        </div>
    </form>

    <?php
    if (isset($_GET['station']) && $_GET['station']) {
        $station_code = $_GET['station'];
        $stmt = $mysqli->prepare("SELECT no, location, date_record, measure FROM rainfalldata WHERE location = ? ORDER BY date_record DESC");
        $stmt->bind_param("s", $station_code);
        $stmt->execute();
        $result = $stmt->get_result();

        echo "<div class='table-responsive'><table class='table table-striped table-bordered'>";
        echo "<thead><tr><th>No</th><th>Date</th><th>Measure (mm)</th><th>Actions</th></tr></thead><tbody>";

        while ($row = $result->fetch_assoc()) {
          echo "<tr>
              <td>{$row['no']}</td>
              <td>{$row['date_record']}</td>
              <td>{$row['measure']}</td>
              <td>
                  <button class='btn btn-sm btn-warning' onclick='openEditModal({$row['no']})'><i class='fas fa-edit'></i> Edit</button>
                  <a href='delete_record.php?no={$row['no']}' class='btn btn-sm btn-danger' onclick=\"return confirm('Are you sure you want to delete this record?');\"><i class='fas fa-trash'></i> Delete</a>
              </td>
          </tr>";
      
        }

        echo "</tbody></table></div>";
    }
    ?>
</div>
</body>
</html>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


<!-- 🌧️ Modal แก้ไขข้อมูล -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form id="editForm" method="post" action="update_record.php">
        <div class="modal-header bg-warning text-white">
          <h5 class="modal-title" id="editModalLabel">Edit Rainfall Record</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="no" id="edit_no">
          <div class="mb-3">
            <label for="edit_date" class="form-label">Date Record</label>
            <input type="datetime-local" class="form-control" id="edit_date" name="date_record" required>
          </div>
          <div class="mb-3">
            <label for="edit_measure" class="form-label">Rainfall (mm)</label>
            <input type="number" class="form-control" id="edit_measure" name="measure" step="0.01" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success">✅ Save Changes</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">❌ Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ✅ JavaScript สำหรับโหลดข้อมูลเข้า Modal -->
<script>
function openEditModal(no) {
    fetch(`get_single_record.php?no=${no}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById("edit_no").value = data.no;

            const date = new Date(data.date_record);
            const formattedDate = date.toISOString().slice(0, 16); // "YYYY-MM-DDTHH:MM"
            document.getElementById("edit_date").value = formattedDate;

            document.getElementById("edit_measure").value = data.measure;

            // ✅ ใช้ตัวแปรเพื่อเรียก Modal แบบ Bootstrap 5
            var myModal = new bootstrap.Modal(document.getElementById("editModal"));
            myModal.show();
        })
        .catch(error => {
            console.error("❌ Failed to load record:", error);
            alert("ไม่สามารถโหลดข้อมูลได้");
        });
}


</script>

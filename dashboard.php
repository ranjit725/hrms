<?php
session_start();

if (!isset($_SESSION['hrms_auth']) || empty($_SESSION['hrms_auth']['bihx_token'])) {
    header("Location: index.php");
    exit;
}
?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<div class="content">
    <div class="topbar">
        <h4 class="mb-0">Dashboard</h4>
        <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>

    <div class="alert alert-danger d-none" id="apiErrorAlert"></div>

    <div class="row g-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div>
                    <h2 id="empId">-</h2>
                    <p>Employee ID</p>
                </div>
                <i class="bi bi-people-fill"></i>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <div>
                    <h2 id="officeName">-</h2>
                    <p>Office</p>
                </div>
                <i class="bi bi-building"></i>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <div>
                    <h2 id="departmentName">-</h2>
                    <p>Department</p>
                </div>
                <i class="bi bi-diagram-3"></i>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <div>
                    <h2 id="mobileNo">-</h2>
                    <p>Mobile</p>
                </div>
                <i class="bi bi-phone"></i>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
 $(document).ready(function () {
    $.ajax({
        url: 'ajax/bootstrap_dashboard.php',
        type: 'GET',
        dataType: 'json',
        success: function (res) {
            if (!res.status) {
                $('#apiErrorAlert').text(res.message).removeClass('d-none');
                return;
            }
            
            // ✅ FIX: Handle array or object safely
            let emp = res.employee;
            if (Array.isArray(emp)) {
                emp = emp[0] || {};
            }
            
            $('#empId').text(emp.employee_id || '-');
            $('#officeName').text(emp.office_name_en || '-');
            $('#departmentName').text(emp.department_name_en || '-');
            $('#mobileNo').text(emp.mobile_number || '-');
        },
        error: function (xhr) {
            $('#apiErrorAlert').text('Network or Server Error').removeClass('d-none');
        }
    });
});
</script>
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
        <h4 class="mb-0">Salary Statement</h4>
        <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>

    <!-- Search Section -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Search By</label>
                    <div class="d-flex gap-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="searchType" id="searchPRAN" value="pran" checked>
                            <label class="form-check-label" for="searchPRAN">PRAN</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="searchType" id="searchEmpId" value="empid">
                            <label class="form-check-label" for="searchEmpId">Employee ID</label>
                        </div>
                    </div>
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-bold">Enter Number</label>
                    <input type="text" id="searchValue" class="form-control" placeholder="Enter PRAN or Employee ID">
                </div>
                <div class="col-md-3">
                    <button id="btnSearch" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Search Employee
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Employee Profile Card (Hidden initially) -->
    <div class="card mb-4 d-none" id="profileCard">
        <div class="card-header bg-primary text-white">
            Employee Details
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4"><strong>Name:</strong> <span id="pName">-</span></div>
                <div class="col-md-4"><strong>Designation:</strong> <span id="pDesig">-</span></div>
                <div class="col-md-4"><strong>DOJ:</strong> <span id="pDOJ">-</span></div>
            </div>
            <div class="row mt-2">
                <div class="col-md-4"><strong>PRAN:</strong> <span id="pPRAN">-</span></div>
                <div class="col-md-4"><strong>PAN:</strong> <span id="pPAN">-</span></div>
                <div class="col-md-4"><strong>Bank A/C:</strong> <span id="pBank">-</span></div>
            </div>
        </div>
    </div>

    <!-- Year Selection & Data -->
    <div class="card mb-4 d-none" id="salarySection">
        <div class="card-body">
            <div class="row mb-3 align-items-end">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Select Financial Year</label>
                    <select id="financialYear" class="form-select">
                        <option value="">-- Select Year --</option>
                    </select>
                </div>
                <div class="col-md-6 text-end">
                    <button id="btnFetchSalary" class="btn btn-success">
                        <i class="bi bi-download"></i> Fetch Salary Data
                    </button>
                </div>
            </div>

            <div class="alert alert-danger d-none" id="salaryError"></div>
            <div class="d-flex justify-content-center d-none" id="salaryLoader">
                <div class="spinner-border text-primary" role="status"></div>
            </div>

            <!-- Monthly Accordion -->
            <div class="accordion" id="salaryAccordion"></div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
 $(document).ready(function () {
    let currentEmployeeId = null;
    let currentOfficeId = null; 
    let employeeDOJ = null;

    // 1. Search Employee
    $('#btnSearch').click(function() {
        const searchType = $('input[name="searchType"]:checked').val();
        const searchValue = $('#searchValue').val().trim();
        
        if (!searchValue) {
            alert('Please enter a PRAN or Employee ID');
            return;
        }

        $.ajax({
            url: 'ajax/get_salary_data.php',
            type: 'POST',
            data: { action: 'search_employee', searchType: searchType, searchValue: searchValue },
            dataType: 'json',
            success: function(res) {
                if (!res.success) {
                    alert(res.message);
                    return;
                }
                
                const emp = res.employee;
                currentEmployeeId = emp.internal_emp_id; 
                currentOfficeId = emp.office_id;         
                employeeDOJ = emp.doj; 
                
                // Fill Profile
                $('#pName').text(emp.full_name);
                $('#pDesig').text(emp.designation_en);
                $('#pDOJ').text(emp.doj);
                $('#pPRAN').text(emp.gpf_pran_no);
                $('#pPAN').text(emp.pan_no);
                $('#pBank').text(emp.bank_account_number ? 'XXXX' + emp.bank_account_number.slice(-4) : '-');
                
                $('#profileCard').removeClass('d-none');
                $('#salarySection').removeClass('d-none');
                
                // Load Years
                loadFinancialYears(emp.doj);
            }
        });
    });

    // 2. Load Financial Years
    function loadFinancialYears(doj) {
        $.ajax({
            url: 'ajax/get_salary_data.php',
            type: 'GET',
            data: { action: 'get_years' },
            dataType: 'json',
            success: function(res) {
                if (!res.success) return;
                
                const dojYear = doj ? parseInt(doj.split('-')[2]) : 2000;
                let html = '<option value="">-- Select Year --</option>';
                
                res.years.forEach(y => {
                    const startYear = parseInt(y.financialYear.split('-')[0]);
                    if (startYear >= dojYear) {
                        html += `<option value="${y.financialYearId}">${y.financialYear}</option>`;
                    }
                });
                
                $('#financialYear').html(html);
            }
        });
    }

    // 3. Fetch Salary Data
    $('#btnFetchSalary').click(function() {
        const fyId = $('#financialYear').val();
        if (!fyId || !currentEmployeeId) {
            alert('Please select a year');
            return;
        }

        $('#salaryLoader').removeClass('d-none');
        $('#salaryAccordion').html('');
        $('#salaryError').addClass('d-none');

        $.ajax({
            url: 'ajax/get_salary_data.php',
            type: 'POST',
            data: { action: 'get_salary', employeeId: currentEmployeeId, financialYearId: fyId },
            dataType: 'json',
            success: function(res) {
                $('#salaryLoader').addClass('d-none');
                if (!res.success) {
                    $('#salaryError').text(res.message).removeClass('d-none');
                    return;
                }
                renderSalaryAccordion(res.data);
            }
        });
    });

    // 4. Render Accordion
    function renderSalaryAccordion(data) {
        let html = '';
        const months = ["", "January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
        
        data.months.forEach(m => {
            const monthName = months[m.monthNo] || 'Month ' + m.monthNo;
            
            let earningsHtml = '';
            let deductionsHtml = '';
            let totalEarning = 0;
            let totalDeduction = 0;

            // Parse Detailed Heads
            m.heads.forEach(h => {
                if (h.type === '2' && h.value > 0) {
                    earningsHtml += `<tr><td>${h.name}</td><td class="text-end">₹${Number(h.value).toLocaleString()}</td></tr>`;
                    totalEarning += Number(h.value);
                } else if (h.type === '1' && h.value > 0) {
                    deductionsHtml += `<tr><td>${h.name}</td><td class="text-end">₹${Number(h.value).toLocaleString()}</td></tr>`;
                    totalDeduction += Number(h.value);
                }
            });

            // If there's no detailed breakdown, show a summary row
            if (m.heads.length === 0 && m.netSalary > 0) {
                earningsHtml = `<tr><td>Net Payment (No Breakdown)</td><td class="text-end">₹${Number(m.netSalary).toLocaleString()}</td></tr>`;
                totalEarning = Number(m.netSalary);
            }

            // Parse Arrears
            let arrearHtml = '';
            if (m.arrears && m.arrears.length > 0) {
                arrearHtml = `<div class="alert alert-info mt-2 p-2">`;
                m.arrears.forEach(a => {
                    arrearHtml += `
                        <div class="mb-2">
                            <strong><i class="bi bi-plus-circle"></i> ${a.claim_description}</strong><br>
                            <small>
                                Gross: ₹${Number(a.gross_amt).toLocaleString()} | 
                                Net: ₹${Number(a.net_amt).toLocaleString()}
                            </small><br>`;
                    
                    // Lazy load arrear period if we have a reference number
                                        // Lazy load arrear period if we have a reference number
                    if (a.refference_number) {
                        arrearHtml += `<small class="text-muted arrear-period" 
                                        data-refno="${a.refference_number}" 
                                        data-claim="${a.claim_type_id}"
                                        data-empid="${currentEmployeeId}">
                                            <i class="spinner-border spinner-border-sm"></i> Loading arrear period...
                                      </small>`;
                    } else {
                        arrearHtml += `<small class="text-muted"><i class="bi bi-info-circle"></i> Reference number missing</small>`;
                    }

                    // Deduction breakdown
                    if (a.deductions) {
                        arrearHtml += `<br><small class="text-muted">Deductions Applied: `;
                        let dParts = [];
                        if (Number(a.deductions.nps) > 0) dParts.push(`NPS: ₹${Number(a.deductions.nps).toLocaleString()}`);
                        if (Number(a.deductions.gpf) > 0) dParts.push(`GPF: ₹${Number(a.deductions.gpf).toLocaleString()}`);
                        if (Number(a.deductions.gis) > 0) dParts.push(`GIS: ₹${Number(a.deductions.gis).toLocaleString()}`);
                        if (Number(a.deductions.it) > 0)  dParts.push(`IT: ₹${Number(a.deductions.it).toLocaleString()}`);
                        if (Number(a.deductions.pt) > 0)  dParts.push(`PT: ₹${Number(a.deductions.pt).toLocaleString()}`);
                        if (Number(a.deductions.house_rent) > 0) dParts.push(`House Rent: ₹${Number(a.deductions.house_rent).toLocaleString()}`);
                        arrearHtml += dParts.join(' | ');
                        arrearHtml += `</small>`;
                    }
                    arrearHtml += `</div>`;
                });
                arrearHtml += `</div>`;
            }

            // Parse Bank/Voucher Info
            const bankHtml = m.voucher ? `
                <div class="mt-2 text-muted small">
                    <i class="bi bi-bank"></i> Voucher: ${m.voucher.voucher_number || '-'} | UTR: ${m.voucher.utr_no || '-'} | Paid Days: ${m.paidDays}
                </div>` : '';

            html += `
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#month${m.monthNo}">
                        ${monthName} - Net Salary: ₹${Number(m.netSalary).toLocaleString()}
                        ${m.arrears && m.arrears.length > 0 ? m.arrears.map(a => `<span class="badge bg-info ms-2">${a.claim_description}</span>`).join(' ') : ''}
                    </button>
                </h2>
                <div id="month${m.monthNo}" class="accordion-collapse collapse" data-bs-parent="#salaryAccordion">
                    <div class="accordion-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-success">Earnings</h6>
                                <table class="table table-sm table-bordered">
                                    <tbody>${earningsHtml}</tbody>
                                    <tfoot class="table-light"><tr><th>Total</th><th class="text-end">₹${totalEarning.toLocaleString()}</th></tr></tfoot>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-danger">Deductions</h6>
                                <table class="table table-sm table-bordered">
                                    <tbody>${deductionsHtml}</tbody>
                                    <tfoot class="table-light"><tr><th>Total</th><th class="text-end">₹${totalDeduction.toLocaleString()}</th></tr></tfoot>
                                </table>
                            </div>
                        </div>
                        ${arrearHtml}
                        ${bankHtml}
                    </div>
                </div>
            </div>`;
        });

        $('#salaryAccordion').html(html);
        
        // Trigger lazy load for arrear periods
        loadArrearPeriods();
    }

    // 5. Lazy Load Arrear Periods
        // 5. Lazy Load Arrear Periods
    function loadArrearPeriods() {
        if (!currentOfficeId) {
            $('.arrear-period').html('<i class="bi bi-exclamation-circle"></i> Office ID missing');
            return;
        }
        
        $('.arrear-period').each(function() {
            const elem = $(this);
            const refNo = elem.data('refno');
            const claimTypeId = elem.data('claim');
            const empId = elem.data('empid');
            
            if (!refNo) return;
            
            $.ajax({
                url: 'ajax/get_salary_data.php',
                type: 'POST',
                data: { 
                    action: 'get_arrear_period', 
                    refNo: refNo, 
                    officeId: currentOfficeId,
                    claimTypeId: claimTypeId,
                    employeeId: empId
                },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        elem.html('<i class="bi bi-calendar-range"></i> Arrear Period: <strong>' + res.period + '</strong>');
                    } else {
                        elem.html('<i class="bi bi-exclamation-circle"></i> ' + (res.message || 'Period unavailable'));
                    }
                },
                error: function() {
                    elem.html('<i class="bi bi-exclamation-circle"></i> Network Error');
                }
            });
        });
    }
});
</script>
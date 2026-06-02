<?php
session_start();
require_once __DIR__ . '/../classes/GraphQLClient.php';

header('Content-Type: application/json');

// ===================================================================
// GLOBAL AUTH INTERCEPTOR
// If GraphQLClient detects an expired token, it sets lastError.
// We catch it here and return a standard auth_failed response.
// ===================================================================
if (!empty($client->lastError)) {
    $authKeywords = ['unauthenticated', 'not authenticated', 'jwt expired', 'invalid token', 'session expired'];
    $errorMsg = strtolower($client->lastError);
    
    foreach ($authKeywords as $keyword) {
        if (strpos($errorMsg, $keyword) !== false) {
            echo json_encode(['status' => 'auth_failed', 'message' => 'Session Expired. Please login again.']);
            exit;
        }
    }
}


 $client = new GraphQLClient($_SESSION['hrms_auth']);
 $action = $_REQUEST['action'] ?? '';

// ===================================================================
// ACTION: SEARCH EMPLOYEE
// ===================================================================
if ($action === 'search_employee') {
    $searchType  = $_POST['searchType'] ?? '';
    $searchValue = $_POST['searchValue'] ?? '';

    if ($searchType === 'empid') {
        $query = <<<'GQL'
        query getEmployeeServiceDetailsReportByEmployeeId($employee_id: ID!) {
            getEmployeeServiceDetailsReportByEmployeeId(employee_id: $employee_id)
        }
        GQL;
        $result = $client->execute($query, ["employee_id" => $searchValue], "getEmployeeServiceDetailsReportByEmployeeId");
        
        if (isset($result['errors']) || empty($result['data']['getEmployeeServiceDetailsReportByEmployeeId'])) {
            echo json_encode(['success' => false, 'message' => 'Employee not found']);
            exit;
        }

        $empData = json_decode($result['data']['getEmployeeServiceDetailsReportByEmployeeId'], true);
        
        $officeId = '';
        if (!empty($empData['salary_details'])) {
            $salArray = json_decode($empData['salary_details'], true);
            if (!empty($salArray[0]['office_id'])) {
                $officeId = $salArray[0]['office_id'];
            }
        }

        echo json_encode([
            'success'   => true,
            'employee'  => [
                'employee_id'        => $empData['exported_employee_id'] ?? $searchValue,
                'internal_emp_id'    => $searchValue,
                'full_name'          => trim(($empData['first_name'] ?? '') . ' ' . ($empData['last_name'] ?? '')),
                'designation_en'     => $empData['designation_en'] ?? '',
                'doj'                => $empData['doj'] ?? '',
                'gpf_pran_no'        => $empData['gpf_pran_no'] ?? '',
                'pan_no'             => $empData['pan_no'] ?? '',
                'bank_account_number'=> $empData['bank_account_number'] ?? '',
                'office_id'          => $officeId
            ]
        ]);
        exit;
    } 
    
    elseif ($searchType === 'pran') {
        $query = <<<'GQL'
        query searchEmployeeListByParameter($empGpfPran: String) {
            searchEmployeeListByParameter(empGpfPran: $empGpfPran) {
                employee_id
                office_id
                full_name
                designation_en
                gpf_pran_no
                pan_no
                __typename
            }
        }
        GQL;
        $result = $client->execute($query, ["empGpfPran" => $searchValue], "searchEmployeeListByParameter");

        if (isset($result['errors']) || empty($result['data']['searchEmployeeListByParameter'])) {
            echo json_encode(['success' => false, 'message' => 'PRAN not found']);
            exit;
        }

        $emp = $result['data']['searchEmployeeListByParameter'][0];
        
        $detailQuery = <<<'GQL'
        query getEmployeeServiceDetailsReportByEmployeeId($employee_id: ID!) {
            getEmployeeServiceDetailsReportByEmployeeId(employee_id: $employee_id)
        }
        GQL;
        $detailResult = $client->execute($detailQuery, ["employee_id" => $emp['employee_id']], "getEmployeeServiceDetailsReportByEmployeeId");
        $empData = json_decode($detailResult['data']['getEmployeeServiceDetailsReportByEmployeeId'], true);

        echo json_encode([
            'success'   => true,
            'employee'  => [
                'employee_id'        => $emp['exported_employee_id'] ?? $emp['employee_id'],
                'internal_emp_id'    => $emp['employee_id'],
                'full_name'          => $emp['full_name'] ?? '',
                'designation_en'     => $emp['designation_en'] ?? '',
                'doj'                => $empData['doj'] ?? '',
                'gpf_pran_no'        => $emp['gpf_pran_no'] ?? '',
                'pan_no'             => $emp['pan_no'] ?? '',
                'bank_account_number'=> $empData['bank_account_number'] ?? '',
                'office_id'          => $emp['office_id'] ?? ''
            ]
        ]);
        exit;
    }
}

// ===================================================================
// ACTION: GET FINANCIAL YEARS
// ===================================================================
elseif ($action === 'get_years') {
    $query = <<<'GQL'
    query getFinancialYearList {
        getFinancialYearList {
            financialYear
            financialYearId
        }
    }
    GQL;
    $result = $client->execute($query, [], "getFinancialYearList");
    
    if (isset($result['errors'])) {
        echo json_encode(['success' => false, 'message' => 'Failed to load years']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'years'   => $result['data']['getFinancialYearList']
    ]);
    exit;
}

// ===================================================================
// ACTION: GET SALARY DATA
// ===================================================================
elseif ($action === 'get_salary') {
    $employeeId      = $_POST['employeeId'] ?? '';
    $financialYearId = $_POST['financialYearId'] ?? '';

    if (!$employeeId || !$financialYearId) {
        echo json_encode(['success' => false, 'message' => 'Missing parameters']);
        exit;
    }

    $query = <<<'GQL'
    query getEmployeeYearlyBillStatment($employee_id: ID, $financial_year_id: ID) {
        getEmployeeYearlyDAArrearRecord(employee_id: $employee_id, financial_year_id: $financial_year_id) {
            current_month_no
            gpf
            nps
            gis
            it
            pt
            house_rent
            __typename
        }
        getEmployeeYearlyBillStatment(employee_id: $employee_id, financial_year_id: $financial_year_id) {
            current_month_no
            claim_type_id
            claim_description
            voucher_number
            utr_no
            gross_amt
            net_amt
            refference_number
            __typename
        }
        getEmployeeYearlypayBillRecord(employee_id: $employee_id, financial_year_id: $financial_year_id) {
            current_month_no
            pay_net_salary
            paid_days
            pay_head_code0 pay_head_type0 pay_head_value0
            pay_head_code1 pay_head_type1 pay_head_value1
            pay_head_code2 pay_head_type2 pay_head_value2
            pay_head_code3 pay_head_type3 pay_head_value3
            pay_head_code4 pay_head_type4 pay_head_value4
            pay_head_code5 pay_head_type5 pay_head_value5
            pay_head_code6 pay_head_type6 pay_head_value6
            pay_head_code7 pay_head_type7 pay_head_value7
            pay_head_code8 pay_head_type8 pay_head_value8
            pay_head_code9 pay_head_type9 pay_head_value9
            pay_head_code10 pay_head_type10 pay_head_value10
            pay_head_code11 pay_head_type11 pay_head_value11
            pay_head_code12 pay_head_type12 pay_head_value12
            pay_head_code13 pay_head_type13 pay_head_value13
            pay_head_code14 pay_head_type14 pay_head_value14
            pay_head_code15 pay_head_type15 pay_head_value15
            pay_head_code16 pay_head_type16 pay_head_value16
            pay_head_code17 pay_head_type17 pay_head_value17
            __typename
        }
    }
    GQL;

    $variables = [
        "employee_id"      => $employeeId,
        "financial_year_id"=> $financialYearId
    ];

    $result = $client->execute($query, $variables, "getEmployeeYearlyBillStatment");

    if (isset($result['errors'])) {
        echo json_encode(['success' => false, 'message' => 'API Error: ' . $result['errors'][0]['message']]);
        exit;
    }

    $bills    = $result['data']['getEmployeeYearlyBillStatment'] ?? [];
    $records  = $result['data']['getEmployeeYearlypayBillRecord'] ?? [];
    $daRecs   = $result['data']['getEmployeeYearlyDAArrearRecord'] ?? [];
    
    $formattedMonths = [];

    $billsByMonth = [];
    foreach ($bills as $bill) {
        $mNo = (int)$bill['current_month_no'];
        $billsByMonth[$mNo][] = $bill;
    }

    $recordsByMonth = [];
    foreach ($records as $rec) {
        $mNo = (int)$rec['current_month_no'];
        $recordsByMonth[$mNo] = $rec;
    }

    $daByMonth = [];
    foreach ($daRecs as $da) {
        $mNo = (int)$da['current_month_no'];
        $daByMonth[$mNo] = $da;
    }

    $allMonths = array_unique(array_merge(array_keys($billsByMonth), array_keys($recordsByMonth)));
    rsort($allMonths);

    foreach ($allMonths as $monthNo) {
        $monthBills = $billsByMonth[$monthNo] ?? [];
        $monthRec   = $recordsByMonth[$monthNo] ?? null;

        $heads      = [];
        $voucher    = null;
        $arrears    = []; 
        $netSalary  = 0;
        $paidDays   = 0;

        if ($monthRec) {
            $netSalary = $monthRec['pay_net_salary'] ?? 0;
            $paidDays  = $monthRec['paid_days'] ?? 0;

            for ($i = 0; $i <= 17; $i++) {
                $code  = $monthRec["pay_head_code{$i}"] ?? '';
                $type  = $monthRec["pay_head_type{$i}"] ?? '';
                $value = $monthRec["pay_head_value{$i}"] ?? 0;

                if ($code && $code !== 'null' && $value !== null) {
                    $heads[] = [
                        'code'  => $code,
                        'name'  => mapHeadCodeToName($code),
                        'type'  => $type,
                        'value' => $value
                    ];
                }
            }
        }

                foreach ($monthBills as $bill) {
            $billInfo = [
                'claim_type_id'   => $bill['claim_type_id'] ?? '', // CRITICAL FIX: Added for lazy load
                'claim_description' => $bill['claim_description'] ?? 'Other Bill',
                'gross_amt'        => $bill['gross_amt'] ?? 0,
                'net_amt'          => $bill['net_amt'] ?? 0,
                'refference_number'=> $bill['refference_number'] ?? '',
                'voucher_number'   => $bill['voucher_number'] ?? '-',
                'utr_no'           => $bill['utr_no'] ?? '-'
            ];

            if ($bill['claim_type_id'] === '17') { 
                $voucher = $billInfo;
                if (!$monthRec) {
                    $netSalary = $bill['net_amt'] ?? 0;
                }
            } else { 
                $billInfo['deductions'] = $daByMonth[$monthNo] ?? null;
                $arrears[] = $billInfo;
            }
        }

        $formattedMonths[] = [
            'monthNo'    => $monthNo,
            'netSalary'  => $netSalary,
            'paidDays'   => $paidDays,
            'heads'      => $heads,
            'voucher'    => $voucher,
            'arrears'    => $arrears
        ];
    }

    echo json_encode([
        'success' => true,
        'data'    => ['months' => $formattedMonths]
    ]);
    exit;
}

// ===================================================================
// ACTION: GET ARREAR PERIOD (Lazy Load)
// ===================================================================
// ===================================================================
// ACTION: GET ARREAR PERIOD (Lazy Load)
// ===================================================================
elseif ($action === 'get_arrear_period') {
    $refNo       = $_POST['refNo'] ?? '';
    $officeId    = $_POST['officeId'] ?? '';
    $claimTypeId = $_POST['claimTypeId'] ?? '';
    $employeeId  = $_POST['employeeId'] ?? '';
    
    if (!$refNo || !$officeId) {
        echo json_encode(['success' => false, 'message' => 'Missing refNo or officeId']);
        exit;
    }

    // Step 1: Get request_id from getIntegratedBill (using empty dates)
    $query1 = <<<'GQL'
    query getIntegratedBill($office_id: ID, $bill_from_date: String, $bill_to_date: String, $refNo: String, $offset: ID, $limit: ID) {
        getIntegratedBill(office_id: $office_id, bill_from_date: $bill_from_date, bill_to_date: $bill_to_date, refNo: $refNo, offset: $offset, limit: $limit) {
            list
            __typename
        }
    }
    GQL;
    
    $vars1 = [
        "office_id"      => $officeId,
        "bill_from_date" => "",
        "bill_to_date"   => "",
        "refNo"          => $refNo,
        "offset"         => 0,
        "limit"          => 10
    ];
    
    $res1 = $client->execute($query1, $vars1, "getIntegratedBill");
    
    $requestId = null;
    if (isset($res1['errors'])) {
        echo json_encode(['success' => false, 'message' => 'Search Failed: ' . $res1['errors'][0]['message']]);
        exit;
    }

    if (!empty($res1['data']['getIntegratedBill']['list'])) {
        $listArr = json_decode($res1['data']['getIntegratedBill']['list'], true);
        if (!empty($listArr)) {
            $requestId = $listArr[0]['request_id'] ?? null;
        }
    }

    if (!$requestId) {
        echo json_encode(['success' => false, 'message' => 'Bill request ID not found']);
        exit;
    }

    // Step 2: Fetch Period based on Claim Type
    $periodText = '';

    if ($claimTypeId === '19') {
        // --- DA ARREAR (Use getradxProcessDataforRedirectDA) ---
        $query2 = <<<'GQL'
        query getradxProcessDataforRedirectDA($process_id: ID) {
            getradxProcessDataforRedirectDA(process_id: $process_id) {
                from_month
                to_month
                year_name
                __typename
            }
        }
        GQL;
        
        $res2 = $client->execute($query2, ["process_id" => $requestId], "getradxProcessDataforRedirectDA");

        if (isset($res2['errors']) || empty($res2['data']['getradxProcessDataforRedirectDA'])) {
            echo json_encode(['success' => false, 'message' => 'DA period mapping not found']);
            exit;
        }

        $arrearData = $res2['data']['getradxProcessDataforRedirectDA'][0];
        $periodText = $arrearData['from_month'] . ' ' . $arrearData['year_name'] . ' to ' . $arrearData['to_month'] . ' ' . $arrearData['year_name'];

    } 
    
    elseif ($claimTypeId === '328') {
        // --- AUTOMATIC SALARY ARREAR (Use getSAEBillingReqDetailByItemId) ---
        $query2 = <<<'GQL'
        query getSAEBillingReqDetailByItemId($req_id: ID) {
            getSAEBillingReqDetailByItemId(req_id: $req_id) {
                from_period
                to_period
                empDetail
                __typename
            }
        }
        GQL;
        
        $res2 = $client->execute($query2, ["req_id" => $requestId], "getSAEBillingReqDetailByItemId");

        if (isset($res2['errors']) || empty($res2['data']['getSAEBillingReqDetailByItemId'])) {
            echo json_encode(['success' => false, 'message' => 'SAE period mapping not found']);
            exit;
        }

        $saeData = $res2['data']['getSAEBillingReqDetailByItemId'];
        
        $fromDate = $saeData['from_period'] ?? '';
        $toDate   = $saeData['to_period'] ?? '';

        // If top-level period is empty, parse the empDetail string to find the specific employee's dates
        if (empty($fromDate) && !empty($saeData['empDetail'])) {
            $empList = json_decode($saeData['empDetail'], true);
            if (is_array($empList)) {
                foreach ($empList as $emp) {
                    if (isset($emp['employee_id']) && (string)$emp['employee_id'] === (string)$employeeId) {
                        $fromDate = $emp['from_date'] ?? '';
                        $toDate   = $emp['to_date'] ?? '';
                        break;
                    }
                }
            }
        }

        if (empty($fromDate)) {
            echo json_encode(['success' => false, 'message' => 'Dates not found for this employee']);
            exit;
        }

        // Format dates nicely (e.g., "2025-04-17" -> "17 Apr 2025")
        try {
            $fDate = date_create($fromDate);
            $tDate = date_create($toDate);
            $fStr = $fDate ? $fDate->format('d M Y') : $fromDate;
            $tStr = $tDate ? $tDate->format('d M Y') : $toDate;
            
            $periodText = ($fStr === $tStr) ? $fStr : $fStr . ' to ' . $tStr;
        } catch (Exception $e) {
            $periodText = $fromDate . ' to ' . $toDate;
        }

    } else {
        echo json_encode(['success' => false, 'message' => 'Period lookup not supported for this bill type']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'period'  => $periodText
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid Action']);


// ===================================================================
// HELPER: Translate Pay Head Codes to Readable Names
// ===================================================================
function mapHeadCodeToName($code) {
    $map = [
        'Basic' => 'Basic Pay',
        'Band'  => 'Band Pay',
        'GP'    => 'Grade Pay',
        'DA'    => 'Dearness Allowance',
        'HRA'   => 'House Rent Allowance',
        'CTA'   => 'City Transport Allowance',
        'MA'    => 'Medical Allowance',
        'Special Pay' => 'Special Pay',
        'DP'    => 'Dearness Pay',
        'Other' => 'Other Allowances',
        'GPFS'  => 'GPF State Govt',
        'GISS'  => 'GIS State Govt',
        'HRRG'  => 'House Rent Deduction (General)',
        'HRRR'  => 'House Rent Deduction (Residential)',
        'ITX'   => 'Income Tax',
        'NPS'   => 'NPS Contribution',
        'PTX'   => 'Professional Tax',
        'GPF Recovery State Govt. Employees_1' => 'GPF Recovery 1',
        'GPF Recovery State Govt. Employees_2' => 'GPF Recovery 2',
    ];
    return $map[$code] ?? $code;
}
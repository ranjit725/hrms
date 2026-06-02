<?php
session_start();

header('Content-Type: application/json');

if (empty($_SESSION['hrms_auth']['bihx_token'])) {
    echo json_encode(['status' => false, 'message' => 'Session expired. Please login again.']);
    exit;
}

require_once __DIR__ . '/../classes/GraphQLClient.php';

 $client = new GraphQLClient($_SESSION['hrms_auth']);

 $userId = $_SESSION['hrms_auth']['userId'] ?? null;

if (is_numeric($userId)) {
    $userId = (int)$userId;
}

// STEP 1: Get User Data
 $userQuery = <<<'GQL'
query getUserDataList($userId: ID) {
  getUserDataList(userId: $userId) {
    user_name
    user_email
    user_mobile
    pan_number
    office_user_email
    off_land_number
    address_line1
    address_line2
    dob
    name_en
    aadhar_no
    effective_from
    __typename
  }
}
GQL;

 $userResult = $client->execute($userQuery, ["userId" => $userId], "getUserDataList");

if (isset($userResult['errors'])) {
    echo json_encode([
        'status' => false, 
        'message' => 'User Data Failed: ' . ($userResult['errors'][0]['message'] ?? 'Unknown')
    ]);
    exit;
}

 $userList = $userResult['data']['getUserDataList'] ?? null;
 $userData = is_array($userList) && isset($userList[0]) ? $userList[0] : null;

// STEP 2: Get Employee Detail 
 $employeeId = $userData['employee_id'] ?? $userData['user_id'] ?? $userId;

 $employeeData = null;
 $empErrors = null;

if ($employeeId) {
    $empQuery = <<<'GQL'
    query getEmployeeDetail($employeeId: ID!) {
        getEmployeeDetailByEmployeeIdQuery(employeeId: $employeeId) {
            employee_id
            full_name
            designation_name_en
            office_name_en
            department_name_en
            mobile_number
        }
    }
    GQL;
    
    $empVariables = ["employeeId" => (string)$employeeId];
    $empResult = $client->execute($empQuery, $empVariables, "getEmployeeDetail");
    
    if (isset($empResult['errors'])) {
        $empErrors = $empResult['errors'];
    } else {
        // ✅ FIX: API returns an array, extract first element
        $empList = $empResult['data']['getEmployeeDetailByEmployeeIdQuery'] ?? null;
        $employeeData = is_array($empList) && isset($empList[0]) ? $empList[0] : $empList;
    }
} else {
    $empErrors = [['message' => 'No employeeId found to query']];
}

echo json_encode([
    'status' => true,
    'employee' => $employeeData,
    'user_data' => $userData
]);
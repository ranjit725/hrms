<?php
session_start();

if (isset($_SESSION['hrms_auth']) && !empty($_SESSION['hrms_auth']['bihx_token'])) {
    header("Location: dashboard.php");
    exit;
}

 $error = '';

 if(isset($_GET['expired'])) {
    $error = 'Your session has expired. Please paste your cURL to login again.';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $curl_text = trim($_POST['curl_text']);

    if (empty($curl_text)) {
        $error = 'Please paste CURL / Copy As Fetch';
    } else {
        // Force clear old session data to prevent stale null values
        unset($_SESSION['hrms_auth']);
        unset($_SESSION['curl_text']);
        
        require_once 'classes/CurlParser.php';
        
        $parser = new CurlParser($curl_text);
        $authStatus = $parser->getAuthStatus();

        if ($authStatus['is_valid']) {
            $_SESSION['hrms_auth'] = [
                'base_url'      => $parser->getBaseUrl(),
                'bihx_token'    => $parser->getBihxToken(),
                'bihx_iv'       => $parser->getBihxIv(),
                'cookie_string' => $parser->getCookieString(),
                'origin'        => $parser->getOrigin(),
                'referer'       => $parser->getReferer(),
                'user_agent'    => $parser->getHeader('user-agent'),
                'userId'        => $parser->getUserId()
            ];
            
            header("Location: dashboard.php");
            exit;
        } else {
            $error = 'Authentication data missing: ' . implode(', ', $authStatus['issues']);
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>HRMS Portal Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="login-page">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card login-card shadow-lg">
                <div class="card-header text-center">
                    <h2 class="mb-2">HRMS Portal</h2>
                    <p class="text-light opacity-75 mb-0">Secure Employee Dashboard Access</p>
                </div>
                <div class="card-body">
                    <?php if ($error != ''): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    <form method="post">
                        <label class="form-label fw-bold">Paste Copy as Fetch / CURL</label>
                        <textarea name="curl_text" class="form-control mb-3" rows="12" 
                                  placeholder="Paste your Copy as Fetch or CURL request here..." required></textarea>
                        <button type="submit" class="btn btn-primary w-100 btn-lg">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
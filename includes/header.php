<!DOCTYPE html>
<html>

<head>

<meta charset="utf-8">

<meta name="viewport"
content="width=device-width, initial-scale=1">

<title><?= $page_title ?></title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<link href="assets/css/style.css" rel="stylesheet">

<script>
 $(document).ajaxError(function(event, jqXHR, ajaxOptions, thrownError) {
    // If any AJAX call returns 401 Unauthorized, session expired!
    if (jqXHR.status === 401) {
        alert('Your session has expired. Please login again.');
        window.location.href = 'index.php?expired=1';
    }
});
</script>

</head>

<body>

<div class="wrapper">
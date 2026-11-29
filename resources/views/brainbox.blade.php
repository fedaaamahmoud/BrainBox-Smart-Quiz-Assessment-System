
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BrainBox | Smart Quiz System</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --primary: #635bdb;
            --dark: #20213b;
            --light: #f5f6fc;
        }

        body {
            background: var(--light);
            font-family: "Segoe UI", sans-serif;
            color: var(--dark);
        }

        .sidebar {
            width: 250px;
            min-height: 100vh;
            background: var(--dark);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            padding: 25px 18px;
        }

        .sidebar h4 {
            font-weight: 800;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: #c9c9dc;
            text-decoration: none;
            padding: 13px;
            border-radius: 9px;
            margin-bottom: 8px;
            cursor: pointer;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: var(--primary);
            color: white;
        }

        .main {
            margin-left: 250px;
            padding: 30px;
        }

        .topbar {
            background: white;
            border-radius: 14px;
            padding: 18px 24px;
            margin-bottom: 25px;
            box-shadow: 0 3px 15px #20213b08;
        }

        .stat-card, .content-card {
            background: white;
            border: 0;
            border-radius: 15px;
            padding: 23px;
            box-shadow: 0 3px 15px #20213b08;
            height: 100%;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: #eeedff;
            color: var(--primary);
            display: grid;
            place-items: center;
            font-size: 22px;
        }

        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
        }

        .btn-primary:hover {
            background: #5149c4;
            border-color: #5149c4;
        }

        .form-control, .form-select {
            padding: 11px;
            border-radius: 9px;
        }

        .page-title {
            font-weight: 750;
            margin-bottom: 6px;
        }

        .muted {
            color: #88899d;
        }

        .auth-wrapper {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 20px;
            background: linear-gradient(135deg, #20213b, #635bdb);
        }

        .auth-card {
            width: 100%;
            max-width: 440px;
            background: white;
            border-radius: 18px;
            padding: 35px;
        }

        .option-row {
            border: 1px solid #e5e5ee;
            padding: 13px;
            border-radius: 9px;
            margin-bottom: 10px;
        }

        @media(max-width: 768px) {
            .sidebar {
                width: 70px;
                padding: 15px 8px;
            }

            .sidebar h4 {
                font-size: 0;
            }

            .sidebar h4:after {
                content: "B";
                font-size: 24px;
            }

            .sidebar a {
                font-size: 0;
                text-align: center;
            }

            .sidebar a i {
                font-size: 20px;
            }

            .main {
                margin-left: 70px;
                padding: 15px;
            }
        }
    </style>
</head>

<body>
    <div id="app"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/brainbox.js') }}"></script>
</body>
</html>

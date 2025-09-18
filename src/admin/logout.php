<?php
// Admin logout page with styled confirmation
session_start();

// Clear all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Clear session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logged Out - Admin Panel</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .logout-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            padding: 3rem;
            text-align: center;
            max-width: 500px;
            width: 100%;
            animation: slideIn 0.5s ease-out;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .logout-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3);
        }

        .logout-icon i {
            font-size: 2rem;
            color: white;
        }

        .logout-title {
            color: #1f2937;
            font-size: 1.75rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .logout-message {
            color: #6b7280;
            font-size: 1rem;
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-primary-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            color: white;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
            color: white;
            text-decoration: none;
        }

        .btn-secondary-custom {
            background: #f3f4f6;
            border: 1px solid #d1d5db;
            padding: 0.75rem 2rem;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            color: #374151;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-secondary-custom:hover {
            background: #e5e7eb;
            transform: translateY(-2px);
            text-decoration: none;
            color: #374151;
        }

        .security-info {
            background: #ecfdf5;
            border: 1px solid #d1fae5;
            border-radius: 10px;
            padding: 1rem;
            margin-top: 2rem;
            text-align: left;
        }

        .security-info h6 {
            color: #065f46;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .security-info p {
            color: #047857;
            font-size: 0.85rem;
            margin: 0;
            line-height: 1.5;
        }

        @media (max-width: 576px) {
            .logout-card {
                padding: 2rem 1.5rem;
                margin: 1rem;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn-primary-custom,
            .btn-secondary-custom {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <div class="logout-card">
                    <div class="logout-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>

                    <h2 class="logout-title">Successfully Logged Out</h2>

                    <p class="logout-message">
                        You have been securely logged out of the Admin Panel.
                        All your session data has been cleared for security.
                    </p>

                    <div class="action-buttons">
                        <a href="../index.php" class="btn-primary-custom">
                            <i class="fas fa-home"></i>
                            Go to Homepage
                        </a>
                        <a href="../login.php" class="btn-secondary-custom">
                            <i class="fas fa-sign-in-alt"></i>
                            Login Again
                        </a>
                    </div>

                    <div class="security-info">
                        <h6><i class="fas fa-lock me-2"></i>Security Information</h6>
                        <p>
                            Your session has been completely terminated and all temporary data has been cleared.
                            For maximum security, we recommend closing this browser window.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Auto redirect after 10 seconds -->
    <script>
        let countdown = 10;
        const countdownElement = document.createElement('div');
        countdownElement.innerHTML = `<small class="text-muted">Auto-redirecting to homepage in <span id="countdown">${countdown}</span> seconds...</small>`;
        countdownElement.style.textAlign = 'center';
        countdownElement.style.marginTop = '1rem';
        document.querySelector('.logout-message').appendChild(countdownElement);

        const countdownInterval = setInterval(() => {
            countdown--;
            document.getElementById('countdown').textContent = countdown;

            if (countdown <= 0) {
                clearInterval(countdownInterval);
                window.location.href = '../index.php';
            }
        }, 1000);
    </script>
</body>
</html>

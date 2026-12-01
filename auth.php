<?php
/* Guidance admin authentication endpoint (login + forgot password). */
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/helperFiles/controller_account.php';
require __DIR__ . '/helperFiles/session_handler.php';

function guidance_finish_admin_login(array $user)
{
    session_regenerate_id(true);
    $_SESSION['employeeID'] = $user['employeeID'];
    $_SESSION['email']      = $user['email'];
    $_SESSION['firstname']  = $user['firstname'];
    $_SESSION['middlename'] = $user['middlename'];
    $_SESSION['lastname']   = $user['lastname'];
    $_SESSION['username']   = trim($user['firstname'] . ' ' . $user['lastname']);
    $_SESSION['role']       = 'admin';

    echo 'admin';
    exit();
}

if (isset($_POST['action']) && $_POST['action'] === 'loginUser') {
    $input_identity = $_POST['email'] ?? '';
    $submittedPassword = $_POST['password'] ?? '';

    if (!is_string($input_identity) || trim($input_identity) === ''
        || !is_string($submittedPassword) || $submittedPassword === '') {
        echo 'invalid_credentials';
        exit();
    }
    $input_identity = trim($input_identity);

    if (guidance_is_controller_identity($input_identity)) {
        if (!password_verify($submittedPassword, GUIDANCE_CONTROLLER_PASSWORD_HASH)) {
            echo 'invalid_password';
            exit();
        }
        guidance_finish_admin_login(GUIDANCE_CONTROLLER);
    }

    require __DIR__ . '/../credentials/db_connection.php';
    require_once __DIR__ . '/helperFiles/admin_roles.php';

    /* Accept email or username; append the campus domain for bare names. */
    $is_email = strpos($input_identity, '@') !== false;
    $email_query = $is_email ? $input_identity : $input_identity . '@irc.pshs.edu.ph';

    $stmt = $conn->prepare("SELECT * FROM accounts WHERE email = ? AND status = 'active'");
    $stmt->bind_param('s', $email_query);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $stmt->close();
        echo 'invalid_email';
        exit();
    }

    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user['employeeID'] === GUIDANCE_CONTROLLER['employeeID']) {
        echo 'invalid_email';
        exit();
    }

    $storedPassword = $user['password'];
    if (!password_verify($submittedPassword, $storedPassword)
        && !hash_equals($storedPassword, md5($submittedPassword))) {
        echo 'invalid_password';
        exit();
    }

    if (!guidance_is_admin($conn, $user['employeeID'])) {
        /* A database problem is reported as such instead of a misleading "access denied". */
        if (guidance_admin_last_error() !== '') {
            echo 'Admin check failed: ' . guidance_admin_last_error();
        } else {
            echo 'access_denied';
        }
        exit();
    }

    guidance_finish_admin_login($user);
}

if (isset($_POST['action']) && $_POST['action'] === 'forgotPassword') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '') {
        echo 'Email not found.';
        exit();
    }

    if (guidance_is_controller_identity($email)) {
        echo 'The controller password is managed in the application configuration.';
        exit();
    }

    require __DIR__ . '/../credentials/db_connection.php';
    include __DIR__ . '/../scilab/helperFiles/variableDeclarations.php';
    require __DIR__ . '/PHPMailer/src/Exception.php';
    require __DIR__ . '/PHPMailer/src/PHPMailer.php';
    require __DIR__ . '/PHPMailer/src/SMTP.php';

    /* Locate an active account in the accounts table. */
    $stmt = $conn->prepare("SELECT firstname, lastname, email, password FROM accounts WHERE email = ? AND status = 'active'");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $res = $stmt->get_result();
    $user = $res->fetch_assoc();
    $stmt->close();

    if (!$user) {
        echo 'Email not found.';
        exit();
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $email_smtp_host;
        $mail->SMTPAuth   = true;
        $mail->Username   = $email_smtp_user;
        $mail->Password   = $email_smtp_password;
        $mail->SMTPSecure = $email_smtp_secure;
        $mail->Port       = $email_smtp_port;

        $mail->setFrom($email_sender, 'Guidance');
        $mail->addAddress($user['email']);

        $mail->isHTML(true);
        $mail->Subject = 'Password Reset Request';

        $timestamp = time();
        $token = md5($user['email'] . $user['password'] . 'SciLabSecretSalt2025' . $timestamp);
        $link = 'http://' . $_SERVER['HTTP_HOST'] . '/guidance/reset_password.php?email=' . urlencode($user['email']) . '&token=' . $token . '&ts=' . $timestamp;

        $mail->Body = 'Hello ' . $user['firstname'] . ',<br><br>You requested a password reset. Click the link below to proceed:<br><a href="' . $link . '">' . $link . '</a><br><br>If you did not request this, please ignore this email.';

        $mail->send();
        echo 'success';
    } catch (Exception $e) {
        echo 'Mailer Error: ' . $mail->ErrorInfo;
    }
    exit();
}

echo 'invalid_request';

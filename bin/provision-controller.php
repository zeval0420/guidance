<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$controllerPassword = rtrim((string) fgets(STDIN), "\r\n");
if (strlen($controllerPassword) < 8 || strlen($controllerPassword) > 72 || str_contains($controllerPassword, "\0")) {
    fwrite(STDERR, "Supply an 8–72 byte password on standard input.\n");
    exit(1);
}

const CONTROLLER_ID = 'GCU-CONTROLLER';
const CONTROLLER_USERNAME = 'admin.controller';
const CONTROLLER_EMAIL = 'admin.controller@irc.pshs.edu.ph';

require __DIR__ . '/../../credentials/db_connection.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $employeeID = CONTROLLER_ID;
    $username = CONTROLLER_USERNAME;
    $email = CONTROLLER_EMAIL;

    $conn->begin_transaction();
    $lookup = $conn->prepare(
        'SELECT a.employeeID, a.username, a.email, a.password, a.status, g.is_super
           FROM accounts a LEFT JOIN guidance_admins g ON a.employeeID = g.employeeID
          WHERE a.employeeID = ? OR a.username = ? OR a.email = ?
          FOR UPDATE'
    );
    $lookup->bind_param('sss', $employeeID, $username, $email);
    $lookup->execute();
    $matches = $lookup->get_result()->fetch_all(MYSQLI_ASSOC);
    $lookup->close();

    if ($matches) {
        $account = $matches[0];
        if (count($matches) !== 1 || $account['employeeID'] !== $employeeID
            || $account['username'] !== $username || $account['email'] !== $email
            || $account['status'] !== 'active' || $account['is_super'] === null
            || (int) $account['is_super'] !== 0 || !password_verify($controllerPassword, $account['password'])) {
            throw new DomainException('The controller identity is already in use or the account has changed.');
        }

        $conn->commit();
        echo "Controller account already provisioned.\n";
        exit;
    }

    $hash = password_hash($controllerPassword, PASSWORD_BCRYPT);
    $insert = $conn->prepare(
        "INSERT INTO accounts (employeeID, username, firstname, middlename, lastname, password, position, email, type, status)
         VALUES (?, ?, 'Admin', '', 'Controller', ?, 'Guidance Controller', ?, 'staff', 'active')"
    );
    $insert->bind_param('ssss', $employeeID, $username, $hash, $email);
    $insert->execute();
    $insert->close();

    $grant = $conn->prepare('INSERT INTO guidance_admins (employeeID, is_super) VALUES (?, 0)');
    $grant->bind_param('s', $employeeID);
    $grant->execute();
    $grant->close();

    $conn->commit();
    echo "Controller account provisioned as a guidance admin.\n";
} catch (DomainException $error) {
    $conn->rollback();
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
} catch (mysqli_sql_exception $error) {
    $conn->rollback();
    fwrite(STDERR, "Database error while provisioning the account (code " . $error->getCode() . ").\n");
    exit(1);
}

<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/mailer.php';

// Force errors to display so we can see the output in the browser
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>SMTP Diagnostic Test</h2>";
echo "<p><strong>Host:</strong> " . SMTP_HOST . "</p>";
echo "<p><strong>Port:</strong> " . SMTP_PORT . "</p>";
echo "<p><strong>Secure:</strong> " . SMTP_SECURE . "</p>";
echo "<p><strong>User:</strong> " . SMTP_USER . "</p>";
echo "<hr>";

echo "<pre>";
function logMsg($msg) {
    echo "[" . date('H:i:s') . "] " . htmlspecialchars($msg) . "\n";
}

try {
    logMsg("Opening socket to " . SMTP_HOST . ":" . SMTP_PORT . "...");
    $errno = 0; $errstr = '';
    
    if (SMTP_SECURE === 'ssl') {
        $socket = fsockopen("ssl://" . SMTP_HOST, SMTP_PORT, $errno, $errstr, 15);
    } else {
        $socket = fsockopen(SMTP_HOST, SMTP_PORT, $errno, $errstr, 15);
    }

    if (!$socket) {
        throw new Exception("Socket connect failed: $errstr ($errno). Your web host might be blocking outbound port " . SMTP_PORT . ".");
    }
    
    logMsg("Socket connected successfully!");
    stream_set_timeout($socket, 15);

    $read = function() use ($socket) {
        $out = '';
        while ($line = fgets($socket, 512)) {
            $out .= $line;
            if (substr($line, 4, 1) === '-' || substr($line, 3, 1) === ' ') {
                if (substr($line, 3, 1) === ' ') break;
            }
        }
        logMsg("SERVER: " . trim($out));
        return $out;
    };

    $cmd = function($c, $hide = false) use ($socket, $read) {
        logMsg("CLIENT: " . ($hide ? "[HIDDEN CREDENTIALS]" : $c));
        fwrite($socket, $c . "\r\n");
        return $read();
    };

    $read(); // Server greeting

    $cmd("EHLO " . (gethostname() ?: 'localhost'));

    if (SMTP_SECURE === 'tls') {
        logMsg("Upgrading to TLS...");
        $cmd("STARTTLS");
        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            throw new Exception("TLS encryption failed.");
        }
        logMsg("TLS enabled successfully.");
        $cmd("EHLO " . (gethostname() ?: 'localhost'));
    }

    logMsg("Authenticating...");
    $r = $cmd("AUTH LOGIN");
    if (strpos($r, '334') === false) throw new Exception("Server did not accept AUTH LOGIN.");
    
    $cmd(base64_encode(SMTP_USER), true);
    $r = $cmd(base64_encode(SMTP_PASS), true);
    
    if (strpos($r, '235') === false) {
        throw new Exception("Authentication failed! Check your email and password.");
    }
    
    logMsg("SUCCESS! Authentication passed!");
    $cmd("QUIT");
    fclose($socket);
    
    echo "\n<strong style='color:green;'>CONCLUSION: SMTP is working perfectly.</strong>";

} catch (Exception $e) {
    echo "\n<strong style='color:red;'>ERROR: " . $e->getMessage() . "</strong>\n";
    if (strpos($e->getMessage(), 'connect failed') !== false) {
        echo "\n💡 FIX: Your web hosting provider is blocking outbound connections on Port " . SMTP_PORT . ". You need to ask their support to 'Unblock outbound SMTP port " . SMTP_PORT . "'.";
    }
}
echo "</pre>";

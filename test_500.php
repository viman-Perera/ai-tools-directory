<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing login.php include...\n";
try { require_once 'login.php'; } catch (Throwable $e) { echo "FAILED: " . $e->getMessage() . "\n"; }

echo "Testing signup.php include...\n";
try { require_once 'signup.php'; } catch (Throwable $e) { echo "FAILED: " . $e->getMessage() . "\n"; }

echo "Testing forgot-password.php include...\n";
try { require_once 'forgot-password.php'; } catch (Throwable $e) { echo "FAILED: " . $e->getMessage() . "\n"; }

echo "Testing verify.php include...\n";
try { require_once 'verify.php'; } catch (Throwable $e) { echo "FAILED: " . $e->getMessage() . "\n"; }

echo "Testing unsubscribe.php include...\n";
try { require_once 'unsubscribe.php'; } catch (Throwable $e) { echo "FAILED: " . $e->getMessage() . "\n"; }

echo "Testing admin/login.php include...\n";
try { require_once 'admin/login.php'; } catch (Throwable $e) { echo "FAILED: " . $e->getMessage() . "\n"; }

echo "Testing admin/index.php include...\n";
try { require_once 'admin/index.php'; } catch (Throwable $e) { echo "FAILED: " . $e->getMessage() . "\n"; }

echo "\nDone.\n";

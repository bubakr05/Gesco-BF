<?php
header('Content-Type: text/plain');
echo "Current User: " . get_current_user() . "\n";
echo "CWD: " . getcwd() . "\n";

echo "\n--- Checking python ---\n";
exec("python --version 2>&1", $out1, $ret1);
echo "Command: python --version\n";
echo "Output: " . implode("\n", $out1) . "\n";
echo "Return Value: $ret1\n";

echo "\n--- Checking pip list ---\n";
exec("pip list 2>&1", $out2, $ret2);
echo "Command: pip list\n";
echo "Output: " . implode("\n", $out2) . "\n";
echo "Return Value: $ret2\n";

echo "\n--- Checking python (Absolute Path) ---\n";
$python_abs = 'python';
exec(escapeshellarg($python_abs) . " --version 2>&1", $out_abs, $ret_abs);
echo "Command: $python_abs --version\n";
echo "Output: " . implode("\n", $out_abs) . "\n";
echo "Return Value: $ret_abs\n";

echo "\n--- Checking environment variables ---\n";
print_r($_SERVER);
?>

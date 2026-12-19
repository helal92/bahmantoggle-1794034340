<?php
echo "=== list ===\n";
echo shell_exec('plesk ext git --list -domain bahman.ir 2>&1');
echo "=== info bahman.git ===\n";
echo shell_exec('plesk ext git --info -domain bahman.ir -name bahman.git 2>&1');
echo "=== last commit ===\n";
echo shell_exec('plesk ext git --get-last-commit -domain bahman.ir -name bahman.git 2>&1');
echo "=== info cms ===\n";
echo shell_exec('plesk ext git --info -domain bahman.ir -name baharcms_smarty_2025.git 2>&1');

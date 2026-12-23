@echo off
cd c:\xampp\php
php.exe "c:\xampp\htdocs\empower management-sys.live\insurance_diagnostic_local.php" > "c:\xampp\htdocs\empower management-sys.live\diagnostic_results.txt" 2>&1
echo Diagnostic complete! Results saved to diagnostic_results.txt
type "c:\xampp\htdocs\empower management-sys.live\diagnostic_results.txt"
pause

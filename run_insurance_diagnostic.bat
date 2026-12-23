@echo off
REM Run Insurance Fund Diagnostic SQL Script
REM Database: empowermanage_new

echo Running Insurance Fund Diagnostic...
echo =====================================
echo.

cd c:\xampp\mysql\bin

mysql -u empowermanage_new -pempowermanage_new empowermanage_new < "c:\xampp\htdocs\empower management-sys.live\insurance_fund_diagnostic.sql"

echo.
echo =====================================
echo Diagnostic Complete!
echo.
pause

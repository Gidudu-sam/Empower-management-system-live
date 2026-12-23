@echo off
echo ================================================================================
echo SHARE OWNERSHIP MIGRATION
echo ================================================================================
echo.
echo This will create individual GL accounts for all members with share ownership
echo.
echo Press Ctrl+C to cancel, or
pause
echo.

cd /d "%~dp0"
php migrate_share_ownership_to_gl.php

echo.
echo ================================================================================
echo Migration script finished. Check output above for results.
echo ================================================================================
echo.
pause

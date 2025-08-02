@echo off
echo MedsAssist Database Setup Launcher
echo ===================================
echo.
echo Checking if XAMPP services are running...
echo.

REM Check if MySQL is running
netstat -an | findstr :3306 >nul
if %errorlevel% == 0 (
    echo [OK] MySQL is running on port 3306
) else (
    echo [ERROR] MySQL is not running. Please start MySQL in XAMPP Control Panel
    pause
    exit /b 1
)

REM Check if Apache is running
netstat -an | findstr :80 >nul
if %errorlevel% == 0 (
    echo [OK] Apache is running on port 80
) else (
    echo [ERROR] Apache is not running. Please start Apache in XAMPP Control Panel
    pause
    exit /b 1
)

echo.
echo Opening database setup in your default browser...
echo URL: http://localhost/MedsAssist/config/setup_database.php
echo.

start http://localhost/MedsAssist/config/setup_database.php

echo.
echo If the browser doesn't open automatically, manually navigate to:
echo http://localhost/MedsAssist/config/setup_database.php
echo.
pause

@echo off

cd /d "%~dp0"

echo ====== KERBOL SYSTEM ======
echo.

REM Check PHP installation.

where php >nul 2>&1

if errorlevel 1 (
    echo [FAIL] PHP is not installed or is not in PATH.
    echo Opening the official PHP download page...

    start "" "https://www.php.net/downloads.php?os=windows"

    echo Install PHP and add its directory to PATH.
    echo Restart the terminal and run start.bat again.

    pause
    exit /b 1
)

echo [OK] PHP installation detected.

REM Prepare application environment.

php setup.php

if errorlevel 1 (
    echo [FAIL] Application setup did not complete.
    pause
    exit /b 1
)

REM Start PHP server.

echo.
echo ====== STARTING PHP SERVER ======
echo.

start "Kerbol PHP Server" php -S localhost:8000

timeout /t 3 /nobreak >nul

REM Execute automated tests.

echo.
echo ====== AUTOMATED TESTS ======
echo.

php Tests/run_tests.php

if errorlevel 1 (
    echo.
    echo [FAIL] Automated tests failed.
    echo Close the PHP server window before trying again.
    pause
    exit /b 1
)

REM Open application in browser.

echo.
echo ====== APPLICATION READY ======
echo.
echo [OK] All automated tests passed.
echo Website: http://localhost:8000/index.html

start "" "http://localhost:8000/index.html"

pause
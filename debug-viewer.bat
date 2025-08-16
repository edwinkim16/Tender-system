@echo off
echo === TENDER SYSTEM DEBUG VIEWER ===
echo Watching for debug messages...
echo Press Ctrl+C to stop
echo.

:loop
if exist debug.log (
    type debug.log
    echo.
    echo --- End of log ---
    echo.
) else (
    echo No debug log found yet...
    echo.
)

timeout /t 2 /nobreak >nul
goto loop

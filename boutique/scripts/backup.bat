@echo off
rem ------------------------------------------------------------------
rem Sauvegarde MIXORA locale (Windows/XAMPP) : base MySQL + uploads.
rem Double-cliquer ou planifier avec le Planificateur de taches Windows.
rem ------------------------------------------------------------------
setlocal

set "APP_DIR=%~dp0.."
set "BACKUP_DIR=%USERPROFILE%\mixora-backups"

rem Horodatage independant de la langue de Windows (PHP de XAMPP).
for /f %%i in ('C:\xampp\php\php.exe -r "echo date('Ymd-His');"') do set "STAMP=%%i"

if "%STAMP%"=="" (
    echo Impossible de generer l'horodatage.
    exit /b 1
)

if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"

C:\xampp\mysql\bin\mysqldump.exe --host=127.0.0.1 --port=3306 --user=root mixora > "%BACKUP_DIR%\db-%STAMP%.sql"
if errorlevel 1 (
    echo Erreur pendant la sauvegarde de la base.
    exit /b 1
)

tar czf "%BACKUP_DIR%\uploads-%STAMP%.tar.gz" -C "%APP_DIR%\storage\app" public

echo Sauvegarde terminee dans %BACKUP_DIR%
endlocal

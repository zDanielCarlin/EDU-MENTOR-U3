@echo off
setlocal
pushd "%~dp0" || exit /b 1
where php.exe >nul 2>&1
if errorlevel 1 (
    echo No se encuentra PHP. Agrega PHP 8.5 al PATH y consulta README.md.
    pause
    popd
    exit /b 1
)
php.exe "%~dp0iniciar_demo.php"
set "resultado=%errorlevel%"
if not "%resultado%"=="0" pause
popd
exit /b %resultado%

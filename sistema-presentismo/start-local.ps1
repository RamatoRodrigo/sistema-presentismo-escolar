param(
    [ValidateRange(1, 65535)]
    [int]$Port = 8000,
    [switch]$SkipDatabaseCheck,
    [switch]$NoBrowser
)

$ErrorActionPreference = 'Stop'
$projectRoot = $PSScriptRoot
$publicDir = Join-Path $projectRoot 'public'
$envFile = Join-Path $projectRoot '.env'

function Import-EnvFile {
    param([string]$Path)

    if (-not (Test-Path $Path)) {
        return
    }

    foreach ($line in Get-Content -LiteralPath $Path) {
        $line = $line.Trim()
        if (-not $line -or $line.StartsWith('#')) {
            continue
        }
        if ($line.StartsWith('export ')) {
            $line = $line.Substring(7).TrimStart()
        }

        $separator = $line.IndexOf('=')
        if ($separator -lt 1) {
            continue
        }

        $name = $line.Substring(0, $separator).Trim()
        if (-not [System.Text.RegularExpressions.Regex]::IsMatch($name, '^[A-Za-z_][A-Za-z0-9_]*$')) {
            continue
        }

        $value = $line.Substring($separator + 1).Trim()
        if ($value.Length -ge 2) {
            $first = $value[0]
            $last = $value[$value.Length - 1]
            if (($first -eq '"' -and $last -eq '"') -or ($first -eq "'" -and $last -eq "'")) {
                $value = $value.Substring(1, $value.Length - 2)
            }
        }

        $existing = [Environment]::GetEnvironmentVariable($name, 'Process')
        if ([string]::IsNullOrEmpty($existing)) {
            [Environment]::SetEnvironmentVariable($name, $value, 'Process')
        }
    }
}

Import-EnvFile -Path $envFile

function Find-PHP {
    $command = Get-Command php -ErrorAction SilentlyContinue
    if ($command) {
        return $command.Source
    }

    $candidates = @(
        (Join-Path $env:ProgramFiles 'PHP\php.exe'),
        (Join-Path ${env:ProgramFiles(x86)} 'PHP\php.exe'),
        (Join-Path $env:LocalAppData 'Microsoft\WinGet\Links\php.exe')
    )

    foreach ($candidate in $candidates) {
        if ($candidate -and (Test-Path $candidate)) {
            return (Resolve-Path $candidate).Path
        }
    }

    if (Test-Path (Join-Path $env:ProgramFiles 'PHP')) {
        $found = Get-ChildItem (Join-Path $env:ProgramFiles 'PHP') -Filter php.exe -Recurse -ErrorAction SilentlyContinue |
            Select-Object -First 1
        if ($found) {
            return $found.FullName
        }
    }

    return $null
}

function Install-PHP {
    $winget = Get-Command winget -ErrorAction SilentlyContinue
    if (-not $winget) {
        throw 'PHP no está instalado y winget no está disponible. Instalá PHP 8.1 o superior manualmente.'
    }

    Write-Host 'PHP no está instalado o no es compatible. Intentando instalar PHP 8.3 con winget...' -ForegroundColor Yellow
    & $winget.Source install --id PHP.PHP.8.3 --exact --accept-package-agreements --accept-source-agreements
    if ($LASTEXITCODE -ne 0) {
        throw 'No se pudo instalar PHP con winget.'
    }
}

if (-not (Test-Path $publicDir)) {
    throw "No se encontró el directorio público: $publicDir"
}

$php = Find-PHP
if (-not $php) {
    Install-PHP
    $php = Find-PHP
    if (-not $php) {
        throw 'PHP fue instalado, pero no quedó disponible en PATH. Reiniciá PowerShell y ejecutá este script nuevamente.'
    }
}

$phpVersion = (& $php -r 'echo PHP_VERSION;' 2>$null).Trim()
if (-not $phpVersion) {
    throw "No se pudo ejecutar PHP desde: $php"
}

$phpParts = $phpVersion.Split('.')
$phpMajor = [int]$phpParts[0]
$phpMinor = [int]$phpParts[1]
if ($phpMajor -lt 8 -or ($phpMajor -eq 8 -and $phpMinor -lt 1)) {
    Install-PHP
    $php = Find-PHP
    if (-not $php) {
        throw 'No se pudo encontrar una instalación compatible de PHP 8.1 o superior.'
    }
    $phpVersion = (& $php -r 'echo PHP_VERSION;' 2>$null).Trim()
}

Write-Host "PHP $phpVersion encontrado." -ForegroundColor Green

$phpArguments = @()
$loadedModules = (& $php -m 2>$null)
if ($loadedModules -notcontains 'pdo_mysql') {
    $extensionDir = (& $php -r 'echo ini_get("extension_dir");' 2>$null).Trim()
    if (-not [System.IO.Path]::IsPathRooted($extensionDir)) {
        $extensionDir = Join-Path (Split-Path $php -Parent) $extensionDir
    }
    $pdoDll = Join-Path $extensionDir 'pdo_mysql.dll'
    if (Test-Path $pdoDll) {
        Write-Host 'El controlador pdo_mysql se cargará solo para esta ejecución.' -ForegroundColor Yellow
        $phpArguments += '-d'
        $phpArguments += 'extension=pdo_mysql'
    } else {
        throw "PHP no tiene pdo_mysql disponible. Verificá que pdo_mysql.dll exista en: $extensionDir"
    }
}

if (-not $SkipDatabaseCheck) {
    $checkCode = @'
$host = getenv("DB_HOST") ?: "127.0.0.1";
$port = getenv("DB_PORT") ?: "3306";
$name = getenv("DB_NAME") ?: "presentismo_escolar";
$user = getenv("DB_USER") ?: "root";
$password = getenv("DB_PASSWORD") ?: "";
if (!preg_match("/^[a-zA-Z0-9_]+$/", $name)) {
    fwrite(STDERR, "DB_NAME solo puede contener letras, numeros y guion bajo.\n");
    exit(2);
}
try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    $required = [
        "alumnos" => ["id", "apellido", "nombre", "dni", "curso", "turno", "fecha_alta", "activo"],
        "presentismo" => ["id", "alumno_id", "fecha", "tipo_clase", "estado", "minutos_tarde", "justificada", "observaciones"]
    ];
    foreach ($required as $table => $columns) {
        $statement = $pdo->prepare(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = :database AND TABLE_NAME = :table"
        );
        $statement->execute(["database" => $name, "table" => $table]);
        $found = $statement->fetchAll(PDO::FETCH_COLUMN);
        $missing = array_values(array_diff($columns, $found));
        if ($missing) {
            fwrite(STDERR, "Faltan columnas en $table: " . implode(", ", $missing) . "\n");
            exit(3);
        }
    }
    echo "OK";
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}
'@


    Write-Host 'Verificando MySQL...' -ForegroundColor Yellow

    # Guardar el código PHP en un archivo temporal.
    # Esto evita problemas al pasar código multilínea mediante -r.
    $checkFile = Join-Path $env:TEMP (
        "presentismo-db-check-{0}.php" -f [guid]::NewGuid().ToString('N')
    )

    $checkFileContent = "<?php`r`n" + $checkCode

    [System.IO.File]::WriteAllText(
        $checkFile,
        $checkFileContent,
        [System.Text.UTF8Encoding]::new($false)
    )

    try {
        & $php @phpArguments $checkFile
        $checkExitCode = $LASTEXITCODE
    }
    finally {
        Remove-Item -LiteralPath $checkFile -Force -ErrorAction SilentlyContinue
    }

    if ($checkExitCode -ne 0) {
        throw 'No se pudo verificar MySQL. Revisá las variables DB_* y que existan las tablas requeridas.'
    }

    Write-Host 'MySQL y las tablas requeridas están disponibles.' -ForegroundColor Green

    Write-Host 'MySQL y las tablas requeridas están disponibles.' -ForegroundColor Green
} else {
    Write-Host 'Se omitió la comprobación de MySQL (-SkipDatabaseCheck).' -ForegroundColor Yellow
}

$address = "127.0.0.1:$Port"
$serverArguments = @($phpArguments + @('-S', $address, '-t', $publicDir))
$server = Start-Process -FilePath $php -ArgumentList $serverArguments -PassThru -WindowStyle Minimized

try {
    $ready = $false
    for ($attempt = 0; $attempt -lt 40; $attempt++) {
        Start-Sleep -Milliseconds 250
        if ($server.HasExited) {
            throw "El servidor PHP terminó inesperadamente con código $($server.ExitCode)."
        }
        try {
            $tcp = New-Object System.Net.Sockets.TcpClient
            $tcp.Connect('127.0.0.1', $Port)
            if ($tcp.Connected) {
                $tcp.Close()
                $ready = $true
                break
            }
        } catch {
            # El servidor todavía puede estar iniciando.
        }
    }

    if (-not $ready) {
        throw 'PHP no respondió a tiempo.'
    }

    $url = "http://$address/"
    Write-Host "Servidor iniciado en $url" -ForegroundColor Green
    if (-not $NoBrowser) {
        Start-Process $url
    }

    Write-Host 'Presioná Ctrl+C para detener el servidor.' -ForegroundColor Cyan
    Wait-Process -Id $server.Id
} finally {
    if ($null -ne $server -and -not $server.HasExited) {
        Stop-Process -Id $server.Id -Force
    }
}

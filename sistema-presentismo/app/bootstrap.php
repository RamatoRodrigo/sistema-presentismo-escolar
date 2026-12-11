<?php
declare(strict_types=1);

require_once __DIR__ . '/database/Connection.php';
require_once __DIR__ . '/models/StudentRepository.php';
require_once __DIR__ . '/models/AttendanceRepository.php';
require_once __DIR__ . '/services/ConfigService.php';
require_once __DIR__ . '/services/AttendanceCalculator.php';
require_once __DIR__ . '/controllers/PresentismoController.php';

function applicationConfiguration(): ConfigService
{
    return new ConfigService(dirname(__DIR__) . '/config/config.json');
}

function applicationController(): PresentismoController
{
    $database = Connection::create();
    return new PresentismoController(
        new StudentRepository($database),
        new AttendanceRepository($database),
        new AttendanceCalculator(),
        applicationConfiguration()
    );
}

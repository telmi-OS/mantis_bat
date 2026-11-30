<?php

declare(strict_types=1);

foreach (['Model', 'Input', 'Database', 'Records', 'Links', 'Crm', 'Ghost', 'Instance'] as $class) {
    require_once __DIR__ . '/' . $class . '.php';
}

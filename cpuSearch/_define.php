<?php

/**
 * cpuSearch : recherche insensible aux accents, classée par type de résultat, pour cpu.pm
 */

declare(strict_types=1);

if (isset($this) && is_object($this) && method_exists($this, 'registerModule')) {
    $this->registerModule(
        'CPU search',
        'Recherche insensible aux accents et classée : séries, émissions, autres billets et pages',
        'CPU',
        '1.0',
        [
            'requires'    => [['core', '2.40']],
            'permissions' => 'My',
            'type'        => 'plugin',
            // Après « pages » et « series »
            'priority'    => 1100,
        ]
    );
}

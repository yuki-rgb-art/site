<?php

return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'club',
        'user' => 'root',
        'pass' => '',
    ],
    'contacts' => [
        'address' => 'ул. Бирюзова, 2',
        'phone' => '+7 (000) 000-00-00',
        'hours' => 'Круглосуточно, 24/7',
    ],
    'socials' => ['vk' => '', 'telegram' => '', 'youtube' => ''],
    'games' => ['Counter-Strike 2', 'Dota 2', 'Valorant', 'Deadlock'],
    'map_embed' => '',
    'map_point' => [39.6445, 54.6758],
    'test_payments' => null,
    'admin' => ['email' => 'admin@club.local', 'name' => 'Администратор', 'password' => 'Admin12345'],
    'booking_hold_minutes' => 15,
    'bonuses' => [3 => 15, 4 => 30, 5 => 60],
    'timezone' => 'Europe/Moscow',
];

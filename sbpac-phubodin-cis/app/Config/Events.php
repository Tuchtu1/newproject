<?php

namespace Config;

use CodeIgniter\Events\Events;
use CodeIgniter\Exceptions\FrameworkException;
use CodeIgniter\HotReloader\HotReloader;

/*
 * --------------------------------------------------------------------
 * Application Events
 * --------------------------------------------------------------------
 * Events allow you to tap into the execution of the program without
 * modifying or extending core files. This file provides a central
 * location to define your events, though they can always be added
 * at run-time, also, if needed.
 *
 * You create code that can execute by subscribing to events with
 * the 'on()' method. This accepts any form of callable, including
 * Closures, that will be executed when the event is triggered.
 *
 * Example:
 *      Events::on('create', [$myInstance, 'myMethod']);
 */

Events::on('pre_system', static function (): void {
    if (ENVIRONMENT !== 'testing') {
        if (ini_get('zlib.output_compression')) {
            throw FrameworkException::forEnabledZlibOutputCompression();
        }

        while (ob_get_level() > 0) {
            ob_end_flush();
        }

        ob_start(static fn ($buffer) => $buffer);
    }

    /*
     * --------------------------------------------------------------------
     * Debug Toolbar Listeners.
     * --------------------------------------------------------------------
     * If you delete, they will no longer be collected.
     */
    if (CI_DEBUG && ! is_cli()) {
        Events::on('DBQuery', 'CodeIgniter\Debug\Toolbar\Collectors\Database::collect');
        service('toolbar')->respond();
        // Hot Reload route - for framework use on the hot reloader.
        if (ENVIRONMENT === 'development') {
            service('routes')->get('__hot-reload', static function (): void {
                (new HotReloader())->run();
            });
        }
    }
});

/*
 * อีเมลแจ้งเตือนผู้บริหาร: ส่งหลังตอบกลับผู้ใช้แล้ว (ไม่ทำให้การบันทึกข้อมูลช้า)
 * และตรวจรอบสรุปรายวัน/รายสัปดาห์แบบ pseudo-cron (ทุก 30 นาทีเมื่อมีผู้ใช้งาน)
 */
Events::on('post_system', static function (): void {
    if (is_cli()) {
        return;
    }
    // CI 4.6 เรียก post_system "ก่อน" ส่ง response จึงต้องเลื่อนไปทำตอน shutdown (หลังส่งหน้าเว็บแล้ว)
    // ถ้าเรียก fastcgi_finish_request() ที่นี่ บน PHP-FPM ผู้ใช้จะได้หน้าว่าง (ส่งแต่ header)
    register_shutdown_function(static function (): void {
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        \App\Libraries\Notifier::flush();
    });
});

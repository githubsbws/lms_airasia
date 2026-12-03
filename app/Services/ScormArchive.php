<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

/**
 * ตรวจและแตกไฟล์แพ็กเกจ SCORM (.zip) — แทน PclZip + preImportCallBack ของ Yii
 *
 * - ปฏิเสธ path ที่หลุดออกนอกโฟลเดอร์ (../, path เต็ม) และ zip ที่แตกแล้วใหญ่เกินกำหนด
 * - ข้ามไฟล์สคริปต์ฝั่งเซิร์ฟเวอร์ (.php, .phtml, .phar, .htaccess ฯลฯ) เหมือนตัวกรองเดิม
 */
class ScormArchive
{
    private const BLOCKED_EXTENSIONS = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'phps', 'pht', 'pgif',
        'cgi', 'pl', 'py', 'sh', 'asp', 'aspx', 'jsp', 'exe', 'bat', 'cmd',
    ];

    private const BLOCKED_NAMES = ['.htaccess', '.htpasswd', '.user.ini', 'web.config'];

    /** คืนข้อความ error (ภาษาตาม locale) ถ้าไฟล์ใช้ไม่ได้, null ถ้าผ่าน */
    public function validate(string $zipPath): ?string
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return __('admin/lesson.upload.scorm_invalid');
        }

        try {
            if ($zip->numFiles === 0) {
                return __('admin/lesson.upload.scorm_empty');
            }

            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if ($stat === false || ! $this->isSafePath($stat['name'])) {
                    return __('admin/lesson.upload.scorm_unsafe');
                }
                $total += $stat['size'];
            }

            if ($total > config('lesson.scorm_max_extracted_mb') * 1024 * 1024) {
                return __('admin/lesson.upload.scorm_too_big', ['mb' => config('lesson.scorm_max_extracted_mb')]);
            }
        } finally {
            $zip->close();
        }

        return null;
    }

    /** แตกไฟล์ลง $destination (ต้องผ่าน validate() มาก่อน) คืนจำนวนไฟล์ที่แตก */
    public function extract(string $zipPath, string $destination): int
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException("Cannot open SCORM package {$zipPath}");
        }

        if (! is_dir($destination) && ! mkdir($destination, 0775, true) && ! is_dir($destination)) {
            throw new RuntimeException("Cannot create {$destination}");
        }

        $count = 0;
        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = str_replace('\\', '/', $zip->getNameIndex($i));
                if (! $this->isSafePath($name)) {
                    throw new RuntimeException("Unsafe path in SCORM package: {$name}");
                }
                if (str_ends_with($name, '/') || $this->isBlocked($name)) {
                    continue;
                }

                $target = $destination.'/'.$name;
                if (! is_dir(dirname($target))) {
                    mkdir(dirname($target), 0775, true);
                }

                $in = $zip->getStream($zip->getNameIndex($i));
                $out = fopen($target, 'wb');
                if ($in === false || $out === false) {
                    throw new RuntimeException("Cannot extract {$name}");
                }
                stream_copy_to_stream($in, $out);
                fclose($in);
                fclose($out);
                $count++;
            }
        } finally {
            $zip->close();
        }

        return $count;
    }

    private function isSafePath(string $name): bool
    {
        $name = str_replace('\\', '/', $name);

        if ($name === '' || str_starts_with($name, '/') || preg_match('#^[A-Za-z]:#', $name) || str_contains($name, "\0")) {
            return false;
        }

        foreach (explode('/', $name) as $segment) {
            if ($segment === '..') {
                return false;
            }
        }

        return true;
    }

    private function isBlocked(string $name): bool
    {
        $base = strtolower(basename($name));

        return in_array($base, self::BLOCKED_NAMES, true)
            || in_array(strtolower(pathinfo($base, PATHINFO_EXTENSION)), self::BLOCKED_EXTENSIONS, true)
            || preg_match('/\.(php\d?|phtml|phar)\./', $base) === 1; // เช่น shell.php.jpg
    }
}

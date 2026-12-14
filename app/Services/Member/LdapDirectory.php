<?php

namespace App\Services\Member;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ค้นผู้ใช้ใน Active Directory ด้วยอีเมล (MB-23) — แทน Helpers::ldapTms()
 *
 * ต่างจาก Yii:
 * - ค่าเชื่อมต่ออยู่ใน .env (Yii เขียน host / บัญชี / รหัสผ่านไว้ในโค้ด)
 * - escape อีเมลก่อนใส่ใน filter (กัน LDAP injection)
 * - AD ติดต่อไม่ได้ / ไม่มี extension = ถือว่าไม่พบ + เขียน warning ลง log (Yii ใช้ die หยุดทั้งหน้า)
 * - ค้นรอบเดียว (Yii ค้น DN เดิมซ้ำ 2 รอบ)
 */
class LdapDirectory
{
    private bool $warned = false;

    public function enabled(): bool
    {
        return (bool) config('member.ldap.enabled') && filled(config('member.ldap.host'));
    }

    /**
     * @return array{email: ?string, station: ?string, department: ?string, division: ?string}|null
     */
    public function findByEmail(string $email): ?array
    {
        $email = trim($email);
        if (! $this->enabled() || $email === '') {
            return null;
        }

        if (! function_exists('ldap_connect')) {
            $this->warn('PHP extension ldap is not installed');

            return null;
        }

        $config = config('member.ldap');
        $attributes = $config['attributes'] ?? [];

        try {
            $host = (string) $config['host'];
            $uri = str_contains($host, '://') ? $host : 'ldap://'.$host.':'.((int) ($config['port'] ?? 389));
            $ldap = @ldap_connect($uri);
            if ($ldap === false) {
                $this->warn('ldap_connect failed');

                return null;
            }

            ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
            ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);
            ldap_set_option($ldap, LDAP_OPT_NETWORK_TIMEOUT, max(1, (int) ($config['timeout'] ?? 5)));

            if (! @ldap_bind($ldap, (string) $config['username'], (string) $config['password'])) {
                $this->warn('ldap_bind failed: '.ldap_error($ldap));

                return null;
            }

            $filter = '('.($attributes['email'] ?? 'mail').'='.ldap_escape($email, '', LDAP_ESCAPE_FILTER).')';
            $search = @ldap_search($ldap, (string) $config['base_dn'], $filter, array_values($attributes), 0, 1);
            if ($search === false) {
                $this->warn('ldap_search failed: '.ldap_error($ldap));

                return null;
            }

            $entries = ldap_get_entries($ldap, $search);
            @ldap_unbind($ldap);
        } catch (Throwable $e) {
            $this->warn($e->getMessage());

            return null;
        }

        if (! is_array($entries) || ($entries['count'] ?? 0) < 1) {
            return null;
        }

        $entry = $entries[0];
        $value = static function (string $key) use ($entry, $attributes): ?string {
            $name = strtolower($attributes[$key] ?? $key);
            $raw = $entry[$name][0] ?? null;
            $raw = is_string($raw) ? trim($raw) : null;

            return $raw === '' ? null : $raw;
        };

        return [
            'email' => $value('email'),
            'station' => $value('station'),
            'department' => $value('department'),
            'division' => $value('division'),
        ];
    }

    private function warn(string $message): void
    {
        if (! $this->warned) {
            $this->warned = true;
            Log::warning('admin.member.ldap', ['message' => $message]);
        }
    }
}

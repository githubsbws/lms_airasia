<?php

namespace App\Services\Tracking;

/**
 * ตัวกรองของหน้ารายการ — TR-01
 * ค่าแปลก ๆ ใน URL (array, ตัวเลขติดลบ, จำนวนแถวที่ไม่มีในตัวเลือก) ตัดทิ้งเงียบ ๆ ไม่ error
 */
final class TrackingFilters
{
    /**
     * @param  list<string>  $terms  คำค้นที่แยกด้วยช่องว่างแล้ว (ทุกคำต้องเจอ)
     */
    public function __construct(
        public readonly string $q,
        public readonly array $terms,
        public readonly int $perPage,
        public readonly int $page,
        public readonly bool $perPageChosen,
    ) {}

    /**
     * @param  array<string, mixed>  $query  เช่น $request->query()
     * @param  array<string, mixed>  $config  config('tracking')
     */
    public static function fromArray(array $query, array $config): self
    {
        $options = array_values(array_map('intval', $config['per_page_options'] ?? [10, 20, 50, 100]));
        $default = (int) ($config['per_page'] ?? 20);
        $maxLength = max(1, (int) ($config['search_max_length'] ?? 100));
        $maxTerms = max(1, (int) ($config['search_max_terms'] ?? 5));

        $q = is_string($query['q'] ?? null) ? $query['q'] : '';
        $q = trim((string) preg_replace('/\s+/u', ' ', $q));
        $q = mb_substr($q, 0, $maxLength);

        $terms = [];

        foreach ($q === '' ? [] : explode(' ', $q) as $term) {
            $key = mb_strtolower($term);

            if ($term !== '' && ! isset($terms[$key])) {
                $terms[$key] = $term;
            }
        }

        $perPage = self::positiveInt($query['per_page'] ?? null);
        $chosen = $perPage !== null && in_array($perPage, $options, true);

        return new self(
            q: $q,
            terms: array_slice(array_values($terms), 0, $maxTerms),
            perPage: $chosen ? $perPage : $default,
            page: self::positiveInt($query['page'] ?? null) ?? 1,
            perPageChosen: $chosen,
        );
    }

    /** ค่าที่ส่งต่อในลิงก์แบ่งหน้า / ปุ่มกลับ (เฉพาะช่องที่กรอก; $withPage = ใส่หน้าปัจจุบันด้วยถ้าไม่ใช่หน้า 1) */
    public function toQuery(bool $withPage = false): array
    {
        return array_filter([
            'q' => $this->q !== '' ? $this->q : null,
            'per_page' => $this->perPageChosen ? $this->perPage : null,
            'page' => $withPage && $this->page > 1 ? $this->page : null,
        ], fn ($value) => $value !== null);
    }

    public function searching(): bool
    {
        return $this->terms !== [];
    }

    private static function positiveInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (! is_string($value) || ! preg_match('/^\d{1,9}$/', $value)) {
            return null;
        }

        $int = (int) $value;

        return $int > 0 ? $int : null;
    }
}

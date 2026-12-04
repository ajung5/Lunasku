<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use JsonException;

/** Read-only presentation of immutable audit snapshots; never consult live reference data. */
final class AuditPresenter
{
    private const LABELS = [
        'name' => 'Nama hutang', 'creditor' => 'Platform', 'creditor_id' => 'ID platform',
        'channel' => 'Jenis transaksi', 'category_id' => 'Kategori hutang (ID)',
        'debt_type_id' => 'Jenis hutang (ID)', 'principal' => 'Nilai transaksi / plafond',
        'monthly_installment' => 'Cicilan per bulan', 'total' => 'Total seluruh cicilan',
        'tenor' => 'Tenor', 'first_due' => 'Jatuh tempo pertama',
        'archived_at' => 'Waktu pengarsipan', 'deleted_at' => 'Waktu penghapusan',
        'installment_id' => 'ID cicilan', 'number' => 'Nomor cicilan', 'amount' => 'Nominal pembayaran',
        'due_on' => 'Jatuh tempo', 'payment_id' => 'ID pembayaran', 'paid_on' => 'Tanggal bayar',
    ];
    private const MONTHS = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public static function present(?string $before, ?string $after): array
    {
        $left = self::decode($before);
        $right = self::decode($after);
        $a = self::flatten($left['data'] ?? []);
        $b = self::flatten($right['data'] ?? []);
        $keys = array_unique(array_merge(array_keys($a), array_keys($b)));
        $order = array_flip(array_keys(self::LABELS));
        usort($keys, static fn ($x, $y) => ($order[$x] ?? PHP_INT_MAX) <=> ($order[$y] ?? PHP_INT_MAX) ?: strcmp((string) $x, (string) $y));
        $changed = $unchanged = [];
        foreach ($keys as $key) {
            $hasA = array_key_exists($key, $a);
            $hasB = array_key_exists($key, $b);
            $old = $hasA ? self::format((string) $key, $a[$key]) : self::missing($left);
            $new = $hasB ? self::format((string) $key, $b[$key]) : self::missing($right);
            $entry = ['label' => self::label((string) $key), 'before' => $old, 'after' => $new];
            if ($hasA !== $hasB || $old !== $new || ($hasA && $hasB && !self::equivalent((string) $key, $a[$key], $b[$key]))) {
                $changed[] = $entry;
            } else {
                $unchanged[] = $entry;
            }
        }
        $schedule = self::schedule($left, $right);
        return ['changed' => $changed, 'unchanged' => $unchanged, 'schedule' => $schedule,
            'before_status' => $left['status'], 'after_status' => $right['status'],
            'has_reference_ids' => count(array_intersect($keys, ['category_id', 'debt_type_id', 'creditor_id'])) > 0];
    }

    private static function decode(?string $snapshot): array
    {
        if ($snapshot === null) {
            return ['status' => 'absent', 'data' => []];
        }
        try {
            $value = json_decode($snapshot, true, 64, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
            if (!is_array($value) || ($value !== [] && array_is_list($value))) {
                return ['status' => 'invalid', 'data' => []];
            }
            return ['status' => 'present', 'data' => $value];
        } catch (JsonException) {
            return ['status' => 'invalid', 'data' => []];
        }
    }

    private static function missing(array $snapshot): string
    {
        return match ($snapshot['status']) {
            'absent' => 'Tidak ada data', 'invalid' => 'Data tidak dapat dibaca', default => 'Tidak tercatat',
        };
    }

    private static function label(string $key): string
    {
        return self::LABELS[$key] ?? ucfirst(str_replace(['_', '.'], [' ', ' / '], $key));
    }

    private static function flatten(array $data, string $prefix = ''): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            if ($prefix === '' && $key === 'schedule' && is_array($value)) {
                continue;
            }
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;
            if (is_array($value) && $value !== []) {
                foreach (self::flatten($value, $path) as $child => $item) {
                    $out[$child] = $item;
                }
            } else {
                $out[$path] = $value;
            }
        }
        return $out;
    }

    private static function equivalent(string $key, mixed $a, mixed $b): bool
    {
        if ($a === $b) {
            return true;
        }
        // DB drivers can serialize monetary values and IDs as integer strings.
        if (in_array($key, ['principal', 'monthly_installment', 'total', 'amount', 'tenor', 'number', 'category_id', 'debt_type_id', 'creditor_id'], true)
            && (is_int($a) || is_string($a)) && (is_int($b) || is_string($b))
            && preg_match('/^-?\d+$/D', (string) $a) && preg_match('/^-?\d+$/D', (string) $b)) {
            return (string) $a === (string) $b;
        }
        return false;
    }

    private static function format(string $key, mixed $value): string
    {
        if ($value === null) {
            return match ($key) {
                'archived_at' => 'Tidak diarsipkan', 'deleted_at' => 'Tidak dihapus', default => 'Belum tercatat',
            };
        }
        if (is_bool($value)) return $value ? 'Ya' : 'Tidak';
        if (is_array($value)) return 'Tidak ada rincian';
        if ($value === '') return 'Kosong';
        if (in_array($key, ['principal', 'monthly_installment', 'total', 'amount'], true)
            && (is_string($value) || is_int($value)) && preg_match('/^-?\d{1,15}$/D', (string) $value)) {
            return 'Rp'.number_format((int) $value, 0, ',', '.');
        }
        if ($key === 'tenor' && is_numeric($value)) return $value.' bulan';
        if ($key === 'number' && is_numeric($value)) return 'Ke-'.$value;
        if (in_array($key, ['first_due', 'due_on', 'paid_on', 'archived_at', 'deleted_at'], true) && is_string($value)) {
            return self::date($value, in_array($key, ['archived_at', 'deleted_at'], true));
        }
        return (string) $value;
    }

    private static function date(string $value, bool $time = false): string
    {
        // Date-only values are calendar dates, not UTC instants. Never shift their day.
        if (!preg_match('/^\d{4}-\d{2}-\d{2}(?:$|[T ])/', $value)) return $value;
        try {
            $zone = new DateTimeZone('Asia/Jakarta');
            $date = new DateTimeImmutable($time ? $value : substr($value, 0, 10), $zone);
            $errors = DateTimeImmutable::getLastErrors();
            if ($errors !== false && ($errors['warning_count'] || $errors['error_count'])) return $value;
            if ($time) $date = $date->setTimezone($zone);
            return $date->format('j').' '.self::MONTHS[(int) $date->format('n')].' '.$date->format('Y').($time ? ' · '.$date->format('H:i:s').' WIB' : '');
        } catch (\Exception) {
            return $value;
        }
    }

    private static function schedule(array $left, array $right): array
    {
        $a = self::scheduleRows($left['data']['schedule'] ?? null);
        $b = self::scheduleRows($right['data']['schedule'] ?? null);
        if ($a === null && $b === null) return ['available' => false, 'changed' => [], 'unchanged' => []];
        $keys = array_unique(array_merge(array_keys($a ?? []), array_keys($b ?? [])));
        natsort($keys);
        $changed = $unchanged = [];
        foreach ($keys as $key) {
            $old = $a[$key] ?? null;
            $new = $b[$key] ?? null;
            $entry = ['label' => $old['label'] ?? $new['label'], 'before' => $old['values'] ?? [self::scheduleMissing($left, $a)], 'after' => $new['values'] ?? [self::scheduleMissing($right, $b)]];
            if ($old !== null && $new !== null && $old['values'] === $new['values']) $unchanged[] = $entry;
            else $changed[] = $entry;
        }
        return ['available' => true, 'changed' => $changed, 'unchanged' => $unchanged];
    }

    private static function scheduleMissing(array $state, ?array $rows): string
    {
        if ($rows !== null) return 'Tidak ada cicilan';
        if ($state['status'] === 'present') return 'Jadwal tidak tercatat';
        return self::missing($state);
    }

    private static function scheduleRows(mixed $schedule): ?array
    {
        if (!is_array($schedule)) return null;
        $out = [];
        $seen = [];
        foreach ($schedule as $index => $row) {
            if (!is_array($row)) $row = ['rincian' => $row];
            $number = $row['number'] ?? null;
            $valid = (is_int($number) || is_string($number)) && preg_match('/^\d+$/D', (string) $number);
            $base = $valid ? 'n'.(string) $number : 'x'.(string) $index;
            $seen[$base] = ($seen[$base] ?? 0) + 1;
            $key = $base.':'.$seen[$base];
            $values = [];
            foreach (['due_on', 'amount', 'id'] as $field) {
                if (array_key_exists($field, $row)) {
                    $values[] = ($field === 'id' ? 'ID cicilan' : ($field === 'amount' ? 'Nominal cicilan' : 'Jatuh tempo')).': '.self::format($field, $row[$field]);
                }
            }
            foreach (self::flatten(array_diff_key($row, array_flip(['number', 'due_on', 'amount', 'id'])), 'rincian') as $field => $value) {
                $values[] = self::label($field).': '.self::format($field, $value);
            }
            $out[$key] = ['label' => ($valid ? 'Cicilan ke-'.$number : 'Baris '.((int) $index + 1)).($seen[$base] > 1 ? ' ('.$seen[$base].')' : ''), 'values' => $values ?: ['Tidak ada rincian']];
        }
        return $out;
    }
}

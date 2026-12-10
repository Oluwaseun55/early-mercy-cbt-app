<?php
namespace App\Support;

/**
 * Tiny CSV reader used by the student and question imports.
 * Works offline (no libraries). Handles Excel files saved as "CSV UTF-8" (with BOM).
 */
class Csv
{
    /**
     * Read a CSV file.
     * Returns ['header' => [...lowercase column names...], 'rows' => [ [col => value], ... ]]
     * Every row is an associative array keyed by the header names.
     */
    public static function read(string $path, int $maxRows = 1000): array
    {
        $handle = fopen($path, 'r');
        $header = null;
        $rows = [];
        $raw = file_get_contents($path);
        $encoding = mb_detect_encoding($raw, ['UTF-8', 'Windows-1252', 'ISO-8859-1'], true) ?: 'UTF-8';
        $normalized = mb_convert_encoding($raw, 'UTF-8', $encoding);
        $normalized = preg_replace('/^\xEF\xBB\xBF/', '', $normalized);
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $normalized);
        rewind($stream);
        fclose($handle);
        $handle = $stream;

        while (($line = fgetcsv($handle)) !== false) {
            // Skip completely empty lines
            if (count($line) === 1 && trim((string)$line[0]) === '') continue;

            if ($header === null) {
                // First non-empty line is the header. Remove the Excel BOM and make names lowercase.
                $line[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$line[0]);
                $header = array_map(fn ($h) => strtolower(trim((string)$h)), $line);
                continue;
            }

            if (count($rows) >= $maxRows) break; // safety limit

            // Pad/trim the row so it always matches the header length, then name each column
            $line = array_slice(array_pad($line, count($header), ''), 0, count($header));
            $rows[] = array_combine($header, array_map(fn ($v) => trim((string)$v), $line));
        }
        fclose($handle);

        return ['header' => $header ?? [], 'rows' => $rows];
    }

    /** Normalise a class label so "JSS 1 A", "jss1a" and "JSS1  A" all match. */
    public static function key(string $text): string
    {
        return preg_replace('/\s+/', '', strtolower($text));
    }
}

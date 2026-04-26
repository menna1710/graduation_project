<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Department;
use App\Models\Group;
use App\Models\Level;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use ZipArchive;

class BaseDataImportController extends Controller
{
    public function store(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'type' => ['required', Rule::in(['departments', 'levels', 'rooms', 'groups', 'courses', 'users'])],
            'file' => 'required|file|mimes:xlsx,csv',
        ]);

        $rows = $this->loadSpreadsheetRows($request->file('file'));

        if (empty($rows)) {
            return response()->json(['message' => 'No rows were found in the uploaded file.'], 422);
        }

        $report = $this->importRows($data['type'], $rows);

        return response()->json([
            'message' => ucfirst(str_replace('-', ' ', $data['type'])) . ' imported successfully.',
            'report' => $report,
        ]);
    }

    private function loadSpreadsheetRows($file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'csv') {
            return $this->loadCsvRows($file);
        }

        if ($extension === 'xlsx') {
            return $this->loadXlsxRows($file);
        }

        return [];
    }

    private function loadCsvRows($file): array
    {
        $rows = [];

        if (($handle = fopen($file->path(), 'rb')) === false) {
            return [];
        }

        $headers = null;
        while (($row = fgetcsv($handle)) !== false) {
            if ($headers === null) {
                $headers = array_map(fn($header) => $this->normalizeHeader($header), $row);
                continue;
            }

            if (count($row) === 0) {
                continue;
            }

            $rows[] = array_combine($headers, array_map(fn($value) => trim($value), $row));
        }

        fclose($handle);

        return array_filter($rows, fn($row) => array_filter($row, fn($value) => $value !== ''));
    }

    private function loadXlsxRows($file): array
    {
        if (! extension_loaded('zip')) {
            return [];
        }

        $zip = new ZipArchive();
        if ($zip->open($file->path()) !== true) {
            return [];
        }

        $sharedStrings = [];
        if (($index = $zip->locateName('xl/sharedStrings.xml')) !== false) {
            $xml = simplexml_load_string($zip->getFromIndex($index));
            foreach ($xml->si as $item) {
                if (isset($item->t)) {
                    $sharedStrings[] = (string) $item->t;
                } else {
                    $sharedStrings[] = trim(preg_replace('/\s+/', ' ', strip_tags($item->asXML())));
                }
            }
        }

        $sheetIndex = $zip->locateName('xl/worksheets/sheet1.xml');
        if ($sheetIndex === false) {
            $zip->close();
            return [];
        }

        $xml = simplexml_load_string($zip->getFromIndex($sheetIndex));
        $zip->close();

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $rowData = [];
            foreach ($row->c as $cell) {
                $cellReference = (string) $cell['r'];
                preg_match('/^([A-Z]+)/', $cellReference, $matches);
                $column = $matches[1] ?? null;
                if (! $column) {
                    continue;
                }

                $value = '';
                if (isset($cell->v)) {
                    $value = (string) $cell->v;
                    if ((string) $cell['t'] === 's') {
                        $value = $sharedStrings[intval($value)] ?? $value;
                    }
                }

                $rowData[$column] = trim($value);
            }

            if (! empty($rowData)) {
                $rows[] = $rowData;
            }
        }

        if (empty($rows)) {
            return [];
        }

        $headers = [];
        foreach ($rows[0] as $column => $value) {
            $headers[$column] = $this->normalizeHeader($value);
        }

        $result = [];
        for ($index = 1; $index < count($rows); $index++) {
            $rawRow = $rows[$index];
            $row = [];
            foreach ($headers as $column => $field) {
                $row[$field] = isset($rawRow[$column]) ? trim($rawRow[$column]) : null;
            }
            if (array_filter($row, fn($value) => $value !== '')) {
                $result[] = $row;
            }
        }

        return $result;
    }

    private function normalizeHeader(string $header): string
    {
        return strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $header), '_'));
    }

    private function importRows(string $type, array $rows): array
    {
        $report = [
            'imported' => 0,
            'updated' => 0,
            'errors' => [],
        ];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            try {
                switch ($type) {
                    case 'departments':
                        $this->importDepartment($row);
                        break;
                    case 'levels':
                        $this->importLevel($row);
                        break;
                    case 'rooms':
                        $this->importRoom($row);
                        break;
                    case 'groups':
                        $this->importGroup($row);
                        break;
                    case 'courses':
                        $this->importCourse($row);
                        break;
                    case 'users':
                        $this->importUser($row);
                        break;
                }

                $report['imported']++;
            } catch (\Exception $exception) {
                Log::error('Base data import error: ' . $exception->getMessage(), ['row' => $rowNumber, 'data' => $row]);
                $report['errors'][] = "Row {$rowNumber}: {$exception->getMessage()}";
            }
        }

        return $report;
    }

    private function importDepartment(array $row): void
    {
        if (empty($row['name'])) {
            throw new \RuntimeException('Missing department name.');
        }

        Department::updateOrCreate([
            'name' => $row['name'],
        ], [
            'name' => $row['name'],
        ]);
    }

    private function importLevel(array $row): void
    {
        if (empty($row['name'])) {
            throw new \RuntimeException('Missing level name.');
        }

        Level::updateOrCreate([
            'name' => $row['name'],
        ], [
            'name' => $row['name'],
        ]);
    }

    private function importRoom(array $row): void
    {
        if (empty($row['name'])) {
            throw new \RuntimeException('Missing room name.');
        }

        Room::updateOrCreate([
            'name' => $row['name'],
        ], [
            'name' => $row['name'],
        ]);
    }

    private function importGroup(array $row): void
    {
        if (empty($row['name'])) {
            throw new \RuntimeException('Missing group name.');
        }

        Group::updateOrCreate([
            'name' => $row['name'],
        ], [
            'department_id' => $this->resolveReferenceId($row, 'department_id', Department::class),
            'level_id' => $this->resolveReferenceId($row, 'level_id', Level::class),
            'students_count' => isset($row['students_count']) ? (int) $row['students_count'] : null,
        ]);
    }

    private function importCourse(array $row): void
    {
        if (empty($row['name'])) {
            throw new \RuntimeException('Missing course name.');
        }

        Course::updateOrCreate([
            'name' => $row['name'],
        ], [
            'code' => $row['code'] ?? null,
            'credit_hours' => isset($row['credit_hours']) ? (int) $row['credit_hours'] : null,
            'department_id' => $this->resolveReferenceId($row, 'department_id', Department::class),
            'level_id' => $this->resolveReferenceId($row, 'level_id', Level::class),
        ]);
    }

    private function importUser(array $row): void
    {
        if (empty($row['email']) || empty($row['name'])) {
            throw new \RuntimeException('Missing user name or email.');
        }

        if (empty($row['role'])) {
            $row['role'] = 'student';
        }

        if (! in_array($row['role'], ['admin', 'doctor', 'student'], true)) {
            throw new \RuntimeException('Invalid user role: ' . $row['role']);
        }

        $userData = [
            'name' => $row['name'],
            'email' => $row['email'],
            'role' => $row['role'],
            'department_id' => $this->resolveReferenceId($row, 'department_id', Department::class),
            'level_id' => $this->resolveReferenceId($row, 'level_id', Level::class),
            'group_id' => $this->resolveReferenceId($row, 'group_id', Group::class),
        ];

        if (! empty($row['password'])) {
            $userData['password'] = Hash::make($row['password']);
        }

        User::updateOrCreate([
            'email' => $row['email'],
        ], $userData);
    }

    private function resolveReferenceId(array $row, string $field, string $modelClass): ?int
    {
        $value = $row[$field] ?? null;
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (int) $value;
        }

        $record = $modelClass::where('name', $value)->first();
        return $record ? $record->id : null;
    }
}

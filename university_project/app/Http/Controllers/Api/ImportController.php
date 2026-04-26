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
use ZipArchive;

class ImportController extends Controller
{
    public function importDepartments(Request $request)
    {
        return $this->handleImport($request, 'departments');
    }

    public function importLevels(Request $request)
    {
        return $this->handleImport($request, 'levels');
    }

    public function importRooms(Request $request)
    {
        return $this->handleImport($request, 'rooms');
    }

    public function importGroups(Request $request)
    {
        return $this->handleImport($request, 'groups');
    }

    public function importCourses(Request $request)
    {
        return $this->handleImport($request, 'courses');
    }

    public function importUsers(Request $request)
    {
        return $this->handleImport($request, 'users');
    }

    protected function handleImport(Request $request, string $type)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $request->validate([
            'file' => 'required|file|max:5120',
        ]);

        $extension = strtolower($request->file('file')->getClientOriginalExtension());
        if (! in_array($extension, ['xlsx', 'xls', 'csv'], true)) {
            return response()->json([
                'message' => 'Invalid file type. Allowed types: xlsx, xls, csv.',
                'imported_count' => 0,
                'errors' => ['Invalid file type. Allowed types: xlsx, xls, csv.'],
            ], 422);
        }

        $rows = $this->loadSpreadsheetRows($request->file('file'));

        if (empty($rows)) {
            return response()->json([
                'message' => 'No rows found in the uploaded file.',
                'imported_count' => 0,
                'errors' => ['No rows found in the uploaded file.'],
            ], 422);
        }

        $report = $this->importRows($type, $rows);

        return response()->json([
            'message' => ucfirst($type) . ' imported successfully.',
            'imported_count' => $report['imported'],
            'errors' => $report['errors'],
        ]);
    }

    private function importRows(string $type, array $rows): array
    {
        $report = [
            'imported' => 0,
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
                Log::error('Import error: ' . $exception->getMessage(), [
                    'row' => $rowNumber,
                    'type' => $type,
                    'data' => $row,
                ]);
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
            'capacity' => isset($row['capacity']) ? (int) $row['capacity'] : null,
        ]);
    }

    private function importGroup(array $row): void
    {
        if (empty($row['name'])) {
            throw new \RuntimeException('Missing group name.');
        }

        $departmentId = $this->resolveReferenceId($row, ['department_name'], Department::class);
        if ($departmentId === null) {
            throw new \RuntimeException('Missing or invalid department_name for group.');
        }

        $levelId = $this->resolveReferenceId($row, ['level_name'], Level::class);
        if ($levelId === null) {
            throw new \RuntimeException('Missing or invalid level_name for group.');
        }

        Group::updateOrCreate([
            'name' => $row['name'],
        ], [
            'department_id' => $departmentId,
            'level_id' => $levelId,
        ]);
    }

    private function importCourse(array $row): void
    {
        if (empty($row['name'])) {
            throw new \RuntimeException('Missing course name. Row: ' . json_encode($row));
        }

        if (empty($row['code'])) {
            throw new \RuntimeException('Missing course code. Row: ' . json_encode($row));
        }

        $departmentId = $this->resolveReferenceId($row, ['department_name'], Department::class);
        if ($departmentId === null) {
            throw new \RuntimeException('Invalid department_name: ' . ($row['department_name'] ?? 'NULL'));
        }

        $levelId = $this->resolveReferenceId($row, ['level_name'], Level::class);
        if ($levelId === null) {
            throw new \RuntimeException('Invalid level_name: ' . ($row['level_name'] ?? 'NULL'));
        }

        Course::updateOrCreate(
            ['code' => $row['code']],
            [
                'name' => $row['name'],
                'code' => $row['code'],
                'credit_hours' => isset($row['credit_hours']) ? (int) $row['credit_hours'] : 3,
                'department_id' => $departmentId,
                'level_id' => $levelId,
                'semester' => $row['semester'] ?? null,
            ]
        );
    }

    private function importUser(array $row): void
    {
        if (empty($row['email']) || empty($row['name']) || empty($row['password']) || empty($row['role'])) {
            throw new \RuntimeException('Missing user name, email, password, or role.');
        }

        $role = strtolower(trim($row['role']));
        if (! in_array($role, ['admin', 'doctor', 'student'], true)) {
            throw new \RuntimeException('Invalid user role: ' . $row['role']);
        }

        $userData = [
            'name' => $row['name'],
            'role' => $role,
            'password' => Hash::make($row['password']),
        ];

        User::updateOrCreate([
            'email' => $row['email'],
        ], $userData);
    }

    private function resolveReferenceId(array $row, array $keys, string $modelClass): ?int
    {
        foreach ($keys as $key) {
            if (! isset($row[$key]) || $row[$key] === '') {
                continue;
            }

            $value = $row[$key];
            if (is_numeric($value)) {
                return (int) $value;
            }

            $record = $modelClass::where('name', $value)->first();
            if ($record) {
                return $record->id;
            }
        }

        return null;
    }

    private function loadSpreadsheetRows($file): array
    {
        if (class_exists('Maatwebsite\\Excel\\Facades\\Excel') && class_exists('Maatwebsite\\Excel\\Excel')) {
            try {
                $sheets = \Maatwebsite\Excel\Facades\Excel::toArray([], $file);
                $rows = $sheets[0] ?? [];
                return $this->normalizeRows($rows);
            } catch (\Throwable $exception) {
                Log::warning('Excel package load failed: ' . $exception->getMessage());
            }
        }

        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'csv') {
            return $this->loadCsvRows($file);
        }

        if (in_array($extension, ['xlsx', 'xls'], true)) {
            return $this->loadXlsxRows($file);
        }

        return [];
    }

    private function normalizeRows(array $rows): array
    {
        if (empty($rows)) {
            return [];
        }

        $headers = array_map(fn($header) => $this->normalizeHeader((string) $header), $rows[0]);
        $result = [];

        for ($index = 1; $index < count($rows); $index++) {
            $row = [];
            foreach ($headers as $column => $field) {
                $row[$field] = isset($rows[$index][$column]) ? trim((string) $rows[$index][$column]) : null;
            }

            if (array_filter($row, fn($value) => $value !== '')) {
                $result[] = $row;
            }
        }

        return $result;
    }

    private function loadCsvRows($file): array
    {
        $rows = [];

        if (($handle = fopen($file->getRealPath(), 'r')) === false) {
            return [];
        }

        $headers = null;

        while (($data = fgetcsv($handle, 1000, ',')) !== false) {
            if ($headers === null) {
                $headers = array_map(function ($header) {
                    $header = preg_replace('/^\xEF\xBB\xBF/', '', $header);
                    return $this->normalizeHeader((string) $header);
                }, $data);

                continue;
            }

            if (count(array_filter($data, fn($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $row = [];

            foreach ($headers as $index => $header) {
                $row[$header] = isset($data[$index]) ? trim((string) $data[$index]) : null;
            }

            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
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
        $sharedStringIndex = $zip->locateName('xl/sharedStrings.xml');
        if ($sharedStringIndex !== false) {
            $sharedStringXml = simplexml_load_string($zip->getFromIndex($sharedStringIndex));
            if ($sharedStringXml instanceof \SimpleXMLElement && isset($sharedStringXml->si)) {
                foreach ($sharedStringXml->si as $item) {
                    if (isset($item->t)) {
                        $sharedStrings[] = (string) $item->t;
                    } else {
                        $sharedStrings[] = trim(preg_replace('/\s+/', ' ', strip_tags($item->asXML())));
                    }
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

        if (! $xml instanceof \SimpleXMLElement || ! isset($xml->sheetData) || ! isset($xml->sheetData->row)) {
            return [];
        }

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
                $type = (string) ($cell['t'] ?? '');
                if ($type === 's' && isset($cell->v)) {
                    $index = intval((string) $cell->v);
                    $value = $sharedStrings[$index] ?? '';
                } elseif ($type === 'inlineStr' && isset($cell->is->t)) {
                    $value = (string) $cell->is->t;
                } elseif (isset($cell->v)) {
                    $value = (string) $cell->v;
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
            $headers[$column] = $this->normalizeHeader((string) $value);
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
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header);

        return strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $header), '_'));
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ActivityImport\ActivityImporter;
use App\Services\ActivityImport\ImportException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ActivityImportController extends Controller
{
    public function store(Request $request, ActivityImporter $importer): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|max:102400', // 100MB
            'offset' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        @set_time_limit(300);

        $file = $request->file('file');

        try {
            $result = $importer->import(
                $request->user(),
                $file->getRealPath(),
                $file->getClientOriginalName(),
                (int) $request->input('offset', 0),
            );
        } catch (ImportException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => ['file' => [$e->getMessage()]],
            ], 422);
        }

        $counts = array_count_values(array_column($result['items'], 'status'));

        $response = [
            'success' => true,
            'imported' => $counts['imported'] ?? 0,
            'skipped' => $counts['skipped'] ?? 0,
            'failed' => $counts['failed'] ?? 0,
            'items' => $result['items'],
        ];
        if ($result['truncated']) {
            $response['truncated'] = true;
            $response['next_offset'] = $result['next_offset'];
        }

        return response()->json($response);
    }
}

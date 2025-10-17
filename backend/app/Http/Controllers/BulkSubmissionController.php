<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Models\Partner;
use App\Models\BulkSubmission;
use App\Models\Application;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class BulkSubmissionController extends Controller
{
    /**
     * Handle the bulk file upload.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function upload(Request $request)
    {
        // Validate the incoming request
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:csv,txt|max:20480', // Max 20MB, allow csv and txt
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first('file')], 400);
        }

        $file = $request->file('file');
        if (!$file) {
            Log::error('No file received in request');
            return response()->json(['error' => 'No file received'], 400);
        }
        
        $fileName = time() . '_' . $file->getClientOriginalName();
        $filePath = 'bulk_uploads/' . $fileName;
        
        Log::info('Processing file upload', [
            'originalName' => $file->getClientOriginalName(),
            'fileName' => $fileName,
            'filePath' => $filePath
        ]);

        // Store the file
        try {
            Storage::disk('local')->put($filePath, file_get_contents($file));
        } catch (\Exception $e) {
            Log::error("Failed to store uploaded file: " . $e->getMessage());
            return response()->json(['error' => 'Failed to store uploaded file.'], 500);
        }

        // Process the file
        $fileContent = Storage::disk('local')->get($filePath);
        $lines = explode(PHP_EOL, $fileContent);

        // Assuming CSV format with header row
        $header = str_getcsv(array_shift($lines)); // Get and remove header row

        // Log the original header for debugging
        Log::info('Original CSV header:', $header);

        // Normalize header keys to lowercase and snake_case for easier matching
        $normalizedHeader = array_map(function($h) {
            return Str::snake(strtolower(trim($h)));
        }, $header);

        // Log the normalized header for debugging
        Log::info('Normalized header:', $normalizedHeader);

        $applicationsData = [];
        $errors = [];
        $processedCount = 0;
        $failedCount = 0;

        // Get authenticated user ID (assuming auth is set up, otherwise use a placeholder)
        // For now, let's use a placeholder user_id = 1. This needs to be replaced with actual authenticated user.
        $userId = auth()->check() ? auth()->id() : 1; // Placeholder for now

        // Start a database transaction
        DB::beginTransaction();

        try {
            // Create a bulk submission record
            $bulkSubmission = BulkSubmission::create([
                'user_id' => $userId,
                'status' => 'processing',
                'submission_ref' => 'BULK_' . Str::random(10) . '_' . Carbon::now()->format('YmdHis'),
                'payload' => json_encode(['original_filename' => $fileName, 'processed_lines' => count($lines)]),
            ]);

            foreach ($lines as $line) {
                if (empty(trim($line))) continue; // Skip empty lines

                $data = str_getcsv($line);
                if (count($data) !== count($normalizedHeader)) {
                    $errors[] = "Skipping malformed row: " . implode(',', $data);
                    $failedCount++;
                    continue;
                }

                // Map CSV data to normalized header keys
                $rowData = array_combine($normalizedHeader, $data);

                // Log the row data for debugging
                Log::info('Processing row:', $rowData);

                // --- Partner Lookup ---
                $partnerName = $rowData['partner_name'] ?? $rowData['partner'] ?? null;
                if (empty($partnerName)) {
                    $errors[] = "Skipping row due to missing partner name: " . implode(',', $data);
                    $failedCount++;
                    continue;
                }

                $partner = Partner::firstOrCreate(
                    ['name' => $partnerName],
                    ['name' => $partnerName] // Default values if creating
                );
                $partnerId = $partner->id;

                // --- Application Data ---
                $applicantName = $rowData['name'] ?? null;
                $applicantEmail = $rowData['email'] ?? null;
                $status = $rowData['status'] ?? 'new';
                $remarks = $rowData['remark'] ?? $rowData['remarks'] ?? null;

                // Basic validation for required fields
                if (empty($applicantName) || empty($applicantEmail)) {
                    $errors[] = "Skipping row due to missing applicant name or email: " . implode(',', $data);
                    $failedCount++;
                    continue;
                }

                // Create Application record
                $application = Application::create([
                    'bulk_id' => $bulkSubmission->id,
                    'user_id' => $userId,
                    'partner_id' => $partnerId,
                    'applicant_name' => $applicantName,
                    'applicant_email' => $applicantEmail,
                    'status' => in_array($status, ['new', 'verified', 'rejected', 'approved']) ? $status : 'new', // Ensure valid status
                    'remarks' => $remarks,
                ]);

                $processedCount++;
            }

            // Update bulk submission status
            if ($failedCount > 0) {
                $bulkSubmission->status = 'failed'; // Changed from 'partially_completed' to 'failed'
            } else {
                $bulkSubmission->status = 'completed';
            }
            $bulkSubmission->payload = json_encode(array_merge(json_decode($bulkSubmission->payload, true), [
                'processed_count' => $processedCount,
                'failed_count' => $failedCount,
                'errors' => $errors
            ]));
            $bulkSubmission->save();

            DB::commit();

            $responseMessage = "Bulk submission processed. {$processedCount} applications created.";
            if ($failedCount > 0) {
                $responseMessage .= " {$failedCount} rows failed to process. See logs or bulk submission payload for details.";
            }

            return response()->json([
                'message' => $responseMessage,
                'bulk_submission_id' => $bulkSubmission->id,
                'errors' => $errors // Optionally return errors for user feedback
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Bulk submission processing failed: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            // Update bulk submission status to failed if it was created
            if (isset($bulkSubmission) && $bulkSubmission) {
                $bulkSubmission->status = 'failed';
                $bulkSubmission->payload = json_encode(array_merge(json_decode($bulkSubmission->payload, true), [
                    'error' => $e->getMessage()
                ]));
                $bulkSubmission->save();
            }
            return response()->json(['error' => 'An error occurred during bulk submission processing.'], 500);
        }
    }
}

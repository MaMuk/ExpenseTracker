<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Receipt;
use App\Services\OCRService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReceiptController extends Controller
{
    /**
     * List all receipts
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $query = Receipt::where('owner_id', $request->user()->id);

        if ($request->has('merchant')) {
            $query->where('merchant', 'like', '%' . $request->merchant . '%');
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->boolean('has_filename')) {
            $query->whereNotNull('filename');
        }

        $sort = $request->input('sort', 'receipt_date');
        $order = $request->input('order', 'desc');

        $receipts = $query->orderBy($sort, $order)->paginate($request->input('limit', 10));

        if (!$request->boolean('with_data_field')) {
            $receipts->through(fn ($receipt) => $receipt->makeHidden('data'));
        }

        return response()->json($receipts);
    }
    /**
     * Store a new receipt
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $request->validate([
            'receipt_image' => 'required_without_all:merchant_name,total_amount|nullable|image|max:10240', // 10MB max
            'merchant_name' => 'required_without:receipt_image|nullable|string',
            'total_amount' => 'required_without:receipt_image|nullable|numeric',
        ]);

        $filename = null;
        if ($request->hasFile('receipt_image')) {
            $uuid = Str::uuid()->toString();
            $uuidClean = str_replace('-', '', $uuid);
            $subfolder = substr($uuidClean, 0, 2);
            $extension = $request->file('receipt_image')->getClientOriginalExtension();

            $filename = $uuidClean . '.' . $extension;

            $storagePath = $this->getStoragePath($filename);
            Storage::put($storagePath, file_get_contents($request->file('receipt_image')));
        }
        
        $receipt = Receipt::create([
            'filename' => $filename,
            'status' => 1,
            'owner_id' => $request->user()->id,
            'merchant' => $request->merchant_name ?? null,
            'total_amount' => $request->total_amount ?? null,
            'receipt_date' => $request->receipt_date ?? null,
            'data' => null,
        ]);

        return response()->json($receipt);
    }
    /**
     * Show a receipt
     * 
     * @param Request $request
     * @param Receipt $receipt
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Request $request, Receipt $receipt)
    {
        if ($receipt->owner_id !== $request->user()->id) {
            abort(403);
        }
        return response()->json($receipt);
    }
    /**
     * Update a receipt
     * 
     * @param Request $request
     * @param Receipt $receipt
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, Receipt $receipt)
    {
        if ($receipt->owner_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'merchant' => 'nullable|string',
            'total_amount' => 'nullable|integer',
            'receipt_date' => 'nullable|date',
            'status' => 'nullable|integer',
        ]);

        $receipt->update($validated);

        return response()->json($receipt);
    }
    /**
     * Delete a receipt
     * 
     * @param Request $request
     * @param Receipt $receipt
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(Request $request, Receipt $receipt)
    {
        if ($receipt->owner_id !== $request->user()->id) {
            abort(403);
        }

        // Delete file
        if ($receipt->filename) {
            $path = $this->getStoragePath($receipt->filename);
            
            if (Storage::exists($path)) {
                Storage::delete($path);
            }
        }

        $receipt->delete();

        return response()->json(['message' => 'Receipt deleted']);
    }
    /**
     * Download the receipt image
     * 
     * @param Request $request
     * @param Receipt $receipt
     * @return \Illuminate\Http\Response
     */
    public function image(Request $request, Receipt $receipt)
    {
        if ($receipt->owner_id !== $request->user()->id) {
            abort(403);
        }

        $path = $this->getStoragePath($receipt->filename);

        if (!Storage::exists($path)) {
            abort(404);
        }

        return Storage::download($path);
    }
    /**
     * Process OCR for a receipt
     * 
     * @param Request $request
     * @param Receipt $receipt
     * @param OCRService $ocrService
     * @return \Illuminate\Http\JsonResponse
     */
    public function ocrProcessReceipt(Request $request, Receipt $receipt, OCRService $ocrService) {

        if ($receipt->owner_id !== $request->user()->id) {
            abort(403);
        }

        $relativePath = $this->getStoragePath($receipt->filename);
        $fullPath = Storage::path($relativePath);
        
        $ocrResult = $ocrService->scan($fullPath ,' de');

        if (isset($ocrResult['error'])) {
            $receipt->update(['status' => -1, 'data' => ['error' => $ocrResult['error']]]);
            return response()->json(['error' => $ocrResult['error']], 500);
        }

        // Update receipt with data
        $receipt->update([
            'merchant' => $ocrResult['Merchant'] ?? null,
            'total_amount' => isset($ocrResult['Total']) ? (int)round((float)$ocrResult['Total'] * 100) : null,
            'receipt_date' => isset($ocrResult['Date']) ? $this->parseDate($ocrResult['Date']) : null,
            'data' => $ocrResult,
            'status' => 2, // Processed
        ]);

        return response()->json($receipt);
    }

    /**
     * Get the storage path for a receipt filename
     * 
     * @param string $filename The filename (e.g., f81d4fae7dec11d0a76500a0c91e6bf6.jpg)
     * @return string The full storage path (e.g., receipts/f8/f81d4fae7dec11d0a76500a0c91e6bf6.jpg)
     */
    private function getStoragePath($filename)
    {
        // Extract first two characters for subfolder (without extension)
        $filenameWithoutExt = pathinfo($filename, PATHINFO_FILENAME);
        $subfolder = substr($filenameWithoutExt, 0, 2);
        
        return 'receipts/' . $subfolder . '/' . $filename;
    }

    private function parseDate($dateString)
    {
        try {
            return \Carbon\Carbon::createFromFormat('d.m.Y', $dateString);
        } catch (\Exception $e) {
            return null;
        }
    }
}

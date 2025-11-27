<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class OCRService
{
    public function scan(string $filepath, string $lang = 'en'): array
    {
        $ocrDir = base_path('scripts');
        $wrapperScript = "./ocr_wrapper.sh";
        
        $filepath = realpath($filepath);

        if (!$filepath || !file_exists($filepath)) {
            return ['error' => "File not found: $filepath"];
        }

        $command = "cd " . escapeshellarg($ocrDir) . " && " .
                   escapeshellcmd($wrapperScript) . " " . 
                   escapeshellarg($filepath) . " --lang " . 
                   escapeshellarg($lang) . " 2>&1";

        Log::info("Running OCR command: $command");

        $output = shell_exec($command);
        
        $parts = explode("###OUTPUT###", $output);
        if (count($parts) > 1) {
            $jsonPart = end($parts);
            $result = json_decode($jsonPart, true);
            
            if (json_last_error() === JSON_ERROR_NONE) {
                return $result;
            } else {
                return [
                    "error" => "Invalid JSON after delimiter: " . json_last_error_msg(), 
                    "raw_output" => $output
                ];
            }
        }
        
        return [
            "error" => "Delimiter ###OUTPUT### not found in OCR output", 
            "raw_output" => $output
        ];
    }
}

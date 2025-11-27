"""
Receipt OCR Scanner using PaddleOCR.

This script processes receipt images to extract key information:
- Merchant name
- Date
- Total amount

Supports both English and German text recognition.
"""

import sys
import json
import re
import logging
import os
from typing import Dict, List, Any, Optional, Tuple

import cv2
import numpy as np
import psutil
from paddleocr import PaddleOCR

# Configuration constants
SUPPORTED_LANGUAGES = ["en", "german"]
TOTAL_KEYWORDS = ["summe", "total", "amount due", "gesamt", "hofer preis"]
DATE_KEYWORDS = ["date", "datum"]
DATE_PATTERN = r"(?:date|datum)[:\s]*?(\d{1,2}[./-]\d{1,2}[./-]\d{2,4})"
DATE_PATTERN_SIMPLE = r"(\d{1,2}[./-]\d{1,2}[./-]\d{2,4})"
AMOUNT_PATTERN = r"(\d+,\d{2}|\d+\.\d{2})"

# Suppress PaddleOCR verbose logging
logging.getLogger().setLevel(logging.ERROR)



# Global OCR instances (lazy initialization to reduce memory if not needed)
_ocr_en: Optional[PaddleOCR] = None
_ocr_de: Optional[PaddleOCR] = None


def get_ocr_engine(lang: str = "en") -> PaddleOCR:
    """
    Get or initialize OCR engine for specified language.
    
    Args:
        lang: Language code ('en' or 'german')
        
    Returns:
        Initialized PaddleOCR instance
    """
    global _ocr_en, _ocr_de
    
    if lang == "en":
        if _ocr_en is None:
            _ocr_en = PaddleOCR(use_angle_cls=True, lang="en")
        return _ocr_en
    elif lang == "german":
        if _ocr_de is None:
            _ocr_de = PaddleOCR(use_angle_cls=True, lang="german")
        return _ocr_de
    else:
        raise ValueError(f"Unsupported language: {lang}")


def extract_key_values(ocr_result) -> Dict[str, Any]:
    """
    Extract structured key-value data from OCR output.
    
    Args:
        ocr_result: Raw OCR result from PaddleOCR (list containing OCRResult objects)
        
    Returns:
        Dictionary containing:
            - Merchant: str (first text found, usually merchant name)
            - Date: str (extracted date in original format)
            - Total: str (total amount with decimal)
            - data: list (all detected text boxes with coordinates and confidence)
    """
    extracted_data: Dict[str, Any] = {
        "Merchant": "",
        "Date": "",
        "Total": "",
        "data": []
    }
    
    # PaddleOCR v3.3+ returns OCRResult objects
    # Extract the first result page
    result_page = ocr_result[0]
    
    # Get texts, scores, and polygons from OCRResult object
    texts = result_page.get('rec_texts', [])
    scores = result_page.get('rec_scores', [])
    polys = result_page.get('rec_polys', result_page.get('dt_polys', []))
    
    found_summe = False  # Flag: looking for total amount on next line
    date_found = False   # Flag: prevent date from being overwritten
    
    # Iterate through detected text
    for i, text in enumerate(texts):
        confidence = scores[i] if i < len(scores) else 0.0
        box = polys[i] if i < len(polys) else []
        
        # Convert numpy arrays to lists for JSON serialization
        if hasattr(box, 'tolist'):
            box = box.tolist()
        
        # Store all detected text with metadata
        extracted_data["data"].append({
            "box": box,
            "text": text,
            "confidence": float(confidence)
        })
        
        text_lower = text.lower()
        
        # Extract total amount (looking after 'Summe'/'Total' keyword)
        if found_summe:
            total_match = re.search(AMOUNT_PATTERN, text)
            if total_match:
                extracted_data["Total"] = total_match.group(1)
                found_summe = False 
            continue
        
        # Check if current line contains total keyword
        if any(keyword in text_lower for keyword in TOTAL_KEYWORDS):
            found_summe = True  # Stop looking after finding the amount
        
        # Extract date (only if not already found)
        if not date_found and any(keyword in text_lower for keyword in DATE_KEYWORDS):
            # Try pattern with 'date'/'datum' prefix
            date_match = re.search(DATE_PATTERN, text, re.IGNORECASE)
            
            #Fallback: try standalone date pattern
            if not date_match:
                date_match = re.search(DATE_PATTERN_SIMPLE, text)
            
            if date_match:
                extracted_data["Date"] = date_match.group(1)
                date_found = True
        
        # First text is usually the merchant name
        if not extracted_data["Merchant"]:
            extracted_data["Merchant"] = text
    
    return extracted_data


def preprocess_image(image_path: str) -> str:
    """
    Preprocess image to enhance text visibility for OCR.
    
    Applies:
    - Grayscale conversion
    - Adaptive histogram equalization (CLAHE)
    - Brightness capping
    - Text dilation
    
    Args:
        image_path: Path to input image
        
    Returns:
        Path to processed image
        
    Raises:
        FileNotFoundError: If image file doesn't exist
        ValueError: If image cannot be read
    """
    if not os.path.exists(image_path):
        raise FileNotFoundError(f"Image not found: {image_path}")
    
    # Read the image
    image = cv2.imread(image_path)
    if image is None:
        raise ValueError(f"Cannot read image: {image_path}")
    
    # Convert to grayscale
    gray_image = cv2.cvtColor(image, cv2.COLOR_BGR2GRAY)
    
    # Apply CLAHE to enhance text visibility
    clahe = cv2.createCLAHE(clipLimit=2.0, tileGridSize=(8, 8))
    enhanced_image = clahe.apply(gray_image)
    
    # Cap bright areas to prevent overpowering text
    enhanced_image[enhanced_image > 230] = 230
    
    # Slight dilation to thicken text
    kernel = np.ones((2, 2), np.uint8)
    final_image = cv2.dilate(enhanced_image, kernel, iterations=1)
    
    # Generate output path
    file_name, file_extension = os.path.splitext(os.path.basename(image_path))
    output_path = os.path.join(
        os.path.dirname(image_path),
        f"{file_name}_processed{file_extension}"
    )
    
    # Save processed image
    cv2.imwrite(output_path, final_image)
    
    return output_path


def run_ocr(image_path: str, enable_preprocessing: bool = False, languages: List[str] = None) -> Dict[str, Any]:
    """
    Run OCR on image and extract structured receipt data.
    
    Runs OCR with specified language models. If multiple languages are specified,
    uses whichever produces more text detections.
    
    Args:
        image_path: Path to receipt image
        enable_preprocessing: Whether to preprocess image before OCR
        languages: List of language codes to use (e.g., ['en'], ['german'], or ['en', 'german'])
                  Defaults to ['en'] if None
        
    Returns:
        Dictionary with extracted merchant, date, total, and raw data
        
    Raises:
        FileNotFoundError: If image doesn't exist
        ValueError: If image format is invalid or unsupported language specified
    """
    # Default to English if no languages specified
    if languages is None:
        languages = ['en']
    
    # Validate languages
    for lang in languages:
        if lang not in SUPPORTED_LANGUAGES:
            raise ValueError(
                f"Unsupported language: {lang}. "
                f"Supported: {', '.join(SUPPORTED_LANGUAGES)}"
            )
    
    # Validate input
    if not os.path.exists(image_path):
        raise FileNotFoundError(f"Image file not found: {image_path}")
    
    # Check if file is an image (basic check)
    valid_extensions = {'.jpg', '.jpeg', '.png', '.bmp', '.tiff', '.webp'}
    file_ext = os.path.splitext(image_path)[1].lower()
    if file_ext not in valid_extensions:
        raise ValueError(
            f"Invalid image format: {file_ext}. "
            f"Supported: {', '.join(valid_extensions)}"
        )
    
    # Optionally preprocess image
    processing_path = image_path
    if enable_preprocessing:
        processing_path = preprocess_image(image_path)

    # Define process for memory tracking
    process = psutil.Process(os.getpid())

    mem_before = process.memory_info().rss / (1024 * 1024)
    print(f"Memory before OCR: {mem_before:.2f} MB", file=sys.stderr)
    print(f"Using language(s): {', '.join(languages)}", file=sys.stderr)
    
    # Run OCR with specified language models
    results = []
    for lang in languages:
        ocr_engine = get_ocr_engine(lang)
        result = ocr_engine.ocr(processing_path)
        results.append(result)
    
    # If multiple languages, use result with more detections
    if len(results) > 1:
        result = max(results, key=lambda r: len(r[0]))
    else:
        result = results[0]
    
    # Extract structured data
    structured_data = extract_key_values(result)
    
    # Track memory after OCR
    mem_after = process.memory_info().rss / (1024 * 1024)
    print(f"Memory after OCR: {mem_after:.2f} MB", file=sys.stderr)
    
    return structured_data


def main() -> None:
    """Main entry point for the script."""
    import argparse
    
    # Parse command line arguments
    parser = argparse.ArgumentParser(
        description="Receipt OCR Scanner using PaddleOCR"
    )
    parser.add_argument(
        "image_path",
        help="Path to the receipt image to process"
    )
    parser.add_argument(
        "--lang",
        default="en",
        help="Language(s) to use for OCR (e.g., 'en', 'de', or 'en,de'). Default: 'en'"
    )
    parser.add_argument(
        "--preprocess",
        action="store_true",
        help="Enable image preprocessing (grayscale, CLAHE, dilation) before OCR"
    )
    
    args = parser.parse_args()
    
    # Parse language parameter
    # Map 'de' to 'german' for PaddleOCR compatibility
    lang_mapping = {
        'en': 'en',
        'de': 'german',
        'german': 'german'
    }
    
    # Split comma-separated languages and map them
    lang_codes = [lang.strip() for lang in args.lang.split(',')]
    languages = []
    
    for code in lang_codes:
        if code not in lang_mapping:
            print(
                f"Error: Unsupported language '{code}'. "
                f"Supported: en, de (or german)",
                file=sys.stderr
            )
            sys.exit(1)
        languages.append(lang_mapping[code])
    
    try:
        # Run OCR
        structured_data = run_ocr(
            args.image_path,
            enable_preprocessing=args.preprocess,
            languages=languages
        )
        
        # Output JSON with marker for parsing (robust against noisy logs)
        print("###OUTPUT###")
        print(json.dumps(structured_data, indent=2))
        
    except FileNotFoundError as e:
        print(f"Error: {e}", file=sys.stderr)
        sys.exit(1)
    except ValueError as e:
        print(f"Error: {e}", file=sys.stderr)
        sys.exit(1)
    except Exception as e:
        print(f"Unexpected error: {e}", file=sys.stderr)
        sys.exit(1)


if __name__ == "__main__":
    main()

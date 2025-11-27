# Receipt OCR Scanner - Usage Guide

A Python-based OCR tool that extracts key information from receipt images using PaddleOCR.

## Features

- **Multi-language Support**: Processes receipts in English and German
- **Smart Extraction**: Automatically identifies:
  - Merchant/Store name
  - Purchase date
  - Total amount
- **Dual OCR Engines**: Runs either English or German models or both, whichever produces more results is returned
- **Structured Output**: Returns data in JSON format for easy integration

## System Requirements

- Python 3.7+
- OpenCV
- PaddleOCR
- PaddlePaddle
- NumPy
- psutil

## Installation

### 1. Create Virtual Environment

```bash
python -m venv env
source env/bin/activate  # On Linux/Mac
# env\Scripts\activate  # On Windows
```

### 2. Install Dependencies

```bash
python -m pip install -r requirements.txt
```

**Note**: On first run, PaddleOCR will download language models (~100MB each for English and German).

### 3. Make Wrapper Script Executable (Linux/Mac)

```bash
chmod +x ocr_wrapper.sh
```

## Usage

### Method 1: Using the Wrapper Script (Recommended)

The wrapper script automatically handles virtual environment activation:

```bash
./ocr_wrapper.sh /path/to/receipt.jpg
```

### Method 2: Direct Python Execution

```bash
source env/bin/activate
python ocr_script.py /path/to/receipt.jpg
```

### Command Line Arguments

- **Required**: `<image_path>` - Path to the receipt image file

**Supported image formats**: `.jpg`, `.jpeg`, `.png`, `.bmp`, `.tiff`, `.webp`

## Output Format

The script outputs JSON to stdout with the following structure:

```json
{
  "Merchant": "Store Name",
  "Date": "25.11.2025",
  "Total": "42,99",
  "data": [
    {
      "box": [[x1, y1], [x2, y2], [x3, y3], [x4, y4]],
      "text": "Detected text",
      "confidence": 0.98
    }
    // ... more detected text boxes
  ]
}
```

### Output Fields

- **Merchant**: The first text detected (typically the store name at the top)
- **Date**: Extracted date in its original format (e.g., `DD.MM.YYYY` or `DD/MM/YYYY`)
- **Total**: Total amount with decimal separator (`,` or `.`)
- **data**: Array of all detected text with bounding boxes and confidence scores

### Parsing the Output

The script prints `###OUTPUT###` before the JSON to help parse mixed output:

```python
import subprocess
import json

result = subprocess.run(
    ['./ocr_wrapper.sh', 'receipt.jpg'],
    capture_output=True,
    text=True
)

# Split by marker and get JSON part
output_parts = result.stdout.split('###OUTPUT###')
if len(output_parts) > 1:
    receipt_data = json.loads(output_parts[1].strip())
    print(f"Merchant: {receipt_data['Merchant']}")
    print(f"Date: {receipt_data['Date']}")
    print(f"Total: {receipt_data['Total']}")
```

## Configuration

You can modify constants at the top of `ocr_script.py`:

```python
# Recognized total amount keywords (case-insensitive)
TOTAL_KEYWORDS = ["summe", "total", "amount due", "gesamt", "hofer preis"]

# Recognized date keywords (case-insensitive)
DATE_KEYWORDS = ["date", "datum"]
```

### Enable Image Preprocessing (Optional)

By default, images are processed as-is. To enable preprocessing (grayscale, CLAHE, dilation), modify line in `run_ocr()`:

```python
structured_data = run_ocr(image_path, enable_preprocessing=True)
```

Preprocessing can improve OCR accuracy on low-quality images but increases processing time.

## Examples

### Basic Usage

```bash
# Process a receipt
./ocr_wrapper.sh ~/receipts/grocery_2025-11-25.jpg
```

## Troubleshooting

### Issue: "Virtual environment 'env' not found"

**Solution**: Create the virtual environment first:
```bash
python -m venv env
source env/bin/activate
pip install paddleocr opencv-python-headless numpy psutil
```

### Issue: "Invalid image format" error

**Solution**: Ensure the file extension is one of: `.jpg`, `.jpeg`, `.png`, `.bmp`, `.tiff`, `.webp`

### Issue: No merchant/date/total extracted

**Possible causes**:
- Image quality is too low (blurry, dark, skewed)
- Receipt uses non-standard format or language
- Keywords not recognized (add them to `TOTAL_KEYWORDS` or `DATE_KEYWORDS`)

**Solutions**:
1. Try enabling preprocessing: `enable_preprocessing=True`
2. Check the `data` array in output to see what text was detected
3. Add custom keywords for your receipt format
4. Improve image quality (higher resolution, better lighting, straighten image)

### Issue: High memory usage

**Expected behavior**: PaddleOCR models use ~500MB-1GB of RAM. The script prints memory usage before and after OCR.

**Solutions**:
- Close other applications
- Run on a machine with more RAM
- Consider running only one language model

### Issue: Slow first run

**Expected behavior**: First run downloads OCR models (~100-200MB). Subsequent runs are faster.

## License

This script uses:
- **PaddleOCR** (Apache 2.0) - https://github.com/PaddlePaddle/PaddleOCR?tab=Apache-2.0-1-ov-file#readme
- **OpenCV** (Apache 2.0) - https://github.com/opencv/opencv?tab=Apache-2.0-1-ov-file#readme
- **psutil** (BSD 3-Clause License) - https://github.com/giampaolo/psutil?tab=BSD-3-Clause-1-ov-file#readme
- **numpy** - https://github.com/numpy/numpy?tab=License-1-ov-file#readme
- **python** (PSF License Version 2) - https://github.com/python/cpython?tab=License-1-ov-file#readme

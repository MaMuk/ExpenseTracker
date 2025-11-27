#!/bin/bash

# OCR Wrapper Script
# Activates virtual environment and runs the Python OCR script

set -e  # Exit on error

# Get the directory of the script
SCRIPT_DIR=$(dirname "$(readlink -f "$0")")

# Check if image path argument is provided
if [ -z "$1" ]; then
    echo "Error: Missing image path argument" >&2
    echo "Usage: $0 <image_path> [--lang <language>] [--preprocess]" >&2
    echo "  Languages: en, de, or en,de (default: en)" >&2
    echo "  --preprocess: Enable image preprocessing" >&2
    exit 1
fi

# Check if virtual environment exists
if [ ! -d "$SCRIPT_DIR/env" ]; then
    echo "Error: Virtual environment 'env' not found at $SCRIPT_DIR/env" >&2
    echo "Please create it with: python -m venv $SCRIPT_DIR/env" >&2
    echo "Then install dependencies: source $SCRIPT_DIR/env/bin/activate && pip install -r $SCRIPT_DIR/requirements.txt" >&2
    exit 1
fi

# Check if activation script exists
if [ ! -f "$SCRIPT_DIR/env/bin/activate" ]; then
    echo "Error: Virtual environment activation script not found at $SCRIPT_DIR/env/bin/activate" >&2
    exit 1
fi

# Activate the virtual environment
source "$SCRIPT_DIR/env/bin/activate"

# Run the Python OCR script with the provided arguments
# Pass all arguments to the Python script (image path and optional --lang parameter)
python "$SCRIPT_DIR/ocr_script.py" "$@"

# Capture exit code
EXIT_CODE=$?

# Deactivate the virtual environment
deactivate

# Exit with the same code as the Python script
exit $EXIT_CODE
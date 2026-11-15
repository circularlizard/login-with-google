#!/usr/bin/env bash

# Exit immediately if a command fails
set -e

# Ensure the script is executed from the project root
SCRIPT_DIR=$(dirname "$0")
cd "$SCRIPT_DIR/.." || exit 1

# Validate version consistency before building
echo "Validating version consistency..."
if ! ./bin/validate-version.sh; then
    echo ""
    echo "❌ Build aborted: Version mismatch detected"
    exit 1
fi
echo ""

# Define environment variables
PLUGIN_SLUG="oauth-login"

# Extract version from readme.txt
VERSION=$(grep -m1 "Stable tag:" readme.txt | grep -o "[0-9]\+\.[0-9]\+\.[0-9]\+")
if [[ -z "$VERSION" ]]; then
    echo "Error: Unable to determine the version from readme.txt"
    exit 1
fi

# Store the root directory path
ROOT_DIR=$(pwd)
DIST_DIR="${ROOT_DIR}/dist"
TEMP_DIR="${DIST_DIR}/${PLUGIN_SLUG}-${VERSION}-temp"
FINAL_DIR="${DIST_DIR}/${PLUGIN_SLUG}-${VERSION}"
ZIP_FILE="${DIST_DIR}/${PLUGIN_SLUG}-${VERSION}.zip"

# Ensure the dist directory exists and clean any previous temp/final dirs
mkdir -p "$DIST_DIR"
rm -rf "$TEMP_DIR" "$FINAL_DIR"

# Copy files to the temp directory, excluding unwanted files
echo "Copying project files to temporary dist directory..."
rsync -av --exclude='temp' --exclude='dist' --exclude='release' --exclude='node_modules' --exclude='vendor' --exclude='.git' --exclude='.idea' ./ "$TEMP_DIR/"

# Change to temp directory
cd "$TEMP_DIR" || exit 1

# Ensure PHP is installed
echo "Checking PHP installation..."
if ! command -v php &> /dev/null; then
    echo "Error: PHP is not installed. Please install PHP 7.4 or higher."
    exit 1
fi

# Run build assets script
echo "Running build-assets script..."
if [[ -x "./bin/build-assets.sh" ]]; then
    ./bin/build-assets.sh
else
    echo "Error: build-assets.sh not found or not executable"
    exit 1
fi

# Create the final dist directory and copy files using .distignore
echo "Creating final dist directory..."
cd "$DIST_DIR" || exit 1
mkdir -p "$FINAL_DIR"

rsync -av --exclude-from="$ROOT_DIR/.distignore" "$TEMP_DIR/" "$FINAL_DIR/"

# Verify exclusions worked
echo "Checking for excluded files in final directory..."
if [ -d "$FINAL_DIR/.agents" ]; then
    echo "⚠️  WARNING: .agents directory still present!"
fi
if [ -d "$FINAL_DIR/.windsurf" ]; then
    echo "⚠️  WARNING: .windsurf directory still present!"
fi
if [ -f "$FINAL_DIR/.DS_Store" ]; then
    echo "⚠️  WARNING: .DS_Store file still present!"
fi

# Create release zip with version
echo "Creating release zip..."
zip -r "$ZIP_FILE" "$(basename "$FINAL_DIR")"

# Create non-versioned zip for manual WordPress server uploads
echo "Creating non-versioned release zip..."
NON_VERSIONED_ZIP="${DIST_DIR}/${PLUGIN_SLUG}.zip"

# Rename directory temporarily for non-versioned zip
FINAL_DIR_NAME=$(basename "$FINAL_DIR")
cd "$DIST_DIR" || exit 1
mv "$FINAL_DIR_NAME" "$PLUGIN_SLUG"
zip -r "$NON_VERSIONED_ZIP" "$PLUGIN_SLUG"
mv "$PLUGIN_SLUG" "$FINAL_DIR_NAME"

# Clean up temporary directories
echo "Cleaning up..."
rm -rf "$TEMP_DIR"
rm -rf "$FINAL_DIR"

echo "✅ Release zips created:"
echo "   Versioned:     $ZIP_FILE"
echo "   Non-versioned: $NON_VERSIONED_ZIP"

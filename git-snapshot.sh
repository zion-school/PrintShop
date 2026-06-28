#!/bin/bash

# Exit on error
set -e

# Default commit message
TIMESTAMP=$(date +"%Y-%m-%d %H:%M:%S")
COMMIT_MSG="Snapshot commit - $TIMESTAMP"

# Add all changes (including new files)
git add -A

# Check if there is anything to commit
if git diff --cached --quiet; then
    echo "Nothing to commit. Working directory is clean."
    exit 0
fi

# Create the commit
git commit -m "$COMMIT_MSG"
echo "Snapshot commit created: $COMMIT_MSG"

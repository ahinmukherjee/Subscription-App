# Run this from the project root to commit FEAT-002 changes
# PowerShell: .\commit-feat-002.ps1

$root = $PSScriptRoot

git -C $root add "PROJECT_PROGRESS.md" "backend/.agents/tasks/features/FEAT-002.json"
git -C $root commit -m "docs: FEAT-002 — TC-01..TC-10 code-review results, PROJECT_PROGRESS.md updated"

Write-Host "Done. FEAT-002 committed."

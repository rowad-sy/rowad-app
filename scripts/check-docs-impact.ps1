param(
    [string]$BaseRef = "HEAD"
)

$ErrorActionPreference = "Stop"
$repoRoot = (git rev-parse --show-toplevel 2>$null)
if (-not $repoRoot) {
    Write-Error "This command must run inside a Git repository."
    exit 2
}

Push-Location $repoRoot
try {
    $mapPath = "docs/docs-map.json"
    if (-not (Test-Path $mapPath)) {
        Write-Error "Missing $mapPath"
        exit 2
    }

    git rev-parse --verify $BaseRef *> $null
    if ($LASTEXITCODE -ne 0) {
        Write-Error "Unknown Git base reference: $BaseRef"
        exit 2
    }

    $changed = @(
        git diff --name-only --diff-filter=ACMR $BaseRef --
        git ls-files --others --exclude-standard
    ) | Where-Object { $_ } | ForEach-Object { $_.Replace("\", "/") } | Sort-Object -Unique

    if ($changed.Count -eq 0) {
        Write-Host "Docs impact: no changed files."
        exit 0
    }

    $map = Get-Content $mapPath -Raw | ConvertFrom-Json
    $impacted = [System.Collections.Generic.List[object]]::new()

    foreach ($area in $map.areas) {
        $matches = @($changed | Where-Object {
            $path = $_
            @($area.code | Where-Object {
                $pattern = [System.Management.Automation.WildcardPattern]::new($_, [System.Management.Automation.WildcardOptions]::IgnoreCase)
                $pattern.IsMatch($path)
            }).Count -gt 0
        })

        if ($matches.Count -gt 0) {
            $impacted.Add([pscustomobject]@{ Area = $area; Files = $matches })
        }
    }

    if ($impacted.Count -eq 0) {
        Write-Host "Docs impact: changed files do not match a documented area."
        exit 0
    }

    $changedFragments = @($changed | Where-Object { $_ -like "docs/changes/*.md" -or $_ -like "docs/changes/**/*.md" })
    $fragmentAreas = [System.Collections.Generic.HashSet[string]]::new([System.StringComparer]::OrdinalIgnoreCase)

    foreach ($fragment in $changedFragments) {
        if (-not (Test-Path $fragment)) { continue }
        $content = Get-Content $fragment -Raw
        $areaMatch = [regex]::Match($content, "(?mi)^areas:\s*([^\r\n]+)$")
        $impactMatch = [regex]::Match($content, "(?mi)^impact:\s*(docs|none)\s*$")
        if (-not $areaMatch.Success -or -not $impactMatch.Success) {
            Write-Error "Invalid change fragment metadata: $fragment"
            exit 1
        }
        foreach ($id in $areaMatch.Groups[1].Value.Split(",")) {
            $null = $fragmentAreas.Add($id.Trim())
        }
    }

    $missing = [System.Collections.Generic.List[object]]::new()
    foreach ($item in $impacted) {
        $mappedDocChanged = @($item.Area.docs | Where-Object { $changed -contains $_ }).Count -gt 0
        $fragmentCoversArea = $fragmentAreas.Contains([string]$item.Area.id)
        if (-not $mappedDocChanged -and -not $fragmentCoversArea) {
            $missing.Add($item)
        }
    }

    if ($missing.Count -gt 0) {
        Write-Host "Documentation impact is not recorded for:" -ForegroundColor Red
        foreach ($item in $missing) {
            Write-Host "  - $($item.Area.id): $($item.Files -join ', ')" -ForegroundColor Red
        }
        Write-Host "Update a mapped document or add a fragment from docs/templates/change-fragment.md."
        exit 1
    }

    Write-Host "Docs impact check passed for: $((@($impacted | ForEach-Object { $_.Area.id })) -join ', ')" -ForegroundColor Green
    exit 0
}
finally {
    Pop-Location
}

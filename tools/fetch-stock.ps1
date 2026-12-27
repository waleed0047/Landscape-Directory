# Downloads free-licence Pixabay photos into uploads\stock\ (hero, services, blog, inspiration, before/after).
# Usage (from the site folder):  powershell -ExecutionPolicy Bypass -File tools\fetch-stock.ps1 -Key YOUR_PIXABAY_API_KEY
param([Parameter(Mandatory = $true)][string]$Key)
$ErrorActionPreference = 'Stop'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
$root = Split-Path -Parent $PSScriptRoot
$dir = Join-Path $root 'uploads\stock'
New-Item -ItemType Directory -Force -Path $dir | Out-Null
$slots = [ordered]@{
  'hero' = 'garden house lawn landscaping'
  'svc-landscape-design' = 'garden design landscape'
  'svc-landscape-installation' = 'planting shrubs garden'
  'svc-lawn-maintenance' = 'lawn mowing grass'
  'svc-garden-maintenance' = 'gardener pruning flowers'
  'svc-tree-trimming' = 'tree trimming'
  'svc-tree-removal' = 'tree cutting chainsaw'
  'svc-irrigation-systems' = 'lawn sprinkler watering'
  'svc-sod-installation' = 'sod turf grass rolls'
  'svc-hardscaping' = 'paver patio stone path'
  'svc-outdoor-living' = 'backyard patio pergola'
  'svc-mulching' = 'mulch garden bed'
  'svc-yard-cleanup' = 'raking leaves yard'
  'insp-0' = 'native plants garden flowers'
  'insp-1' = 'front yard house garden'
  'insp-2' = 'backyard garden lawn'
  'insp-3' = 'patio pergola outdoor living'
  'insp-4' = 'palm trees tropical garden'
  'ba-before' = 'overgrown lawn weeds'
  'ba-after' = 'green lawn house garden'
}
$map = @{ 'florida-friendly' = 'tropical native plants garden'; 'lawn' = 'lawn mowing grass'; 'front-yard' = 'front yard house garden'; 'choose' = 'gardener landscaping work'; 'backyard' = 'backyard patio garden'; 'irrigation' = 'sprinkler irrigation lawn' }
$bf = Join-Path $root 'data\blogs.json'
if (Test-Path $bf) {
  foreach ($p in (Get-Content $bf -Raw -Encoding UTF8 | ConvertFrom-Json)) {
    $q = 'landscaped garden'
    foreach ($m in $map.Keys) { if ($p.slug -like "*$m*") { $q = $map[$m]; break } }
    $slots["post-$($p.slug)"] = $q
  }
}
$used = @{}; $credits = @{}
foreach ($slot in @($slots.Keys)) {
  $out = Join-Path $dir "$slot.jpg"
  if (Test-Path $out) { Write-Host "skip $slot (already there)"; continue }
  $query = $slots[$slot]
  $uri = "https://pixabay.com/api/?key=$Key&q=" + [uri]::EscapeDataString($query) + "&image_type=photo&orientation=horizontal&safesearch=true&min_width=1000&per_page=20"
  try { $r = Invoke-RestMethod -Uri $uri }
  catch { Write-Error "Pixabay request failed for '$slot'. Check that your API key is correct. $($_.Exception.Message)"; exit 1 }
  $words = $query.ToLower().Split(' ')
  $best = $null; $bs = -1
  foreach ($h in $r.hits) {
    if ($used.ContainsKey([string]$h.id)) { continue }
    $tags = ('' + $h.tags).ToLower(); $s = 0
    foreach ($w in $words) { if ($tags.Contains($w)) { $s++ } }
    if ($s -gt $bs) { $bs = $s; $best = $h }
  }
  if (-not $best) { Write-Warning "no photo found for $slot"; continue }
  $src = if ($slot -like 'svc-*') { $best.webformatURL } else { $best.largeImageURL }
  Invoke-WebRequest -Uri $src -OutFile $out -UseBasicParsing -UserAgent 'Mozilla/5.0'
  $used[[string]$best.id] = 1
  $credits[$slot] = @{ photographer = $best.user; page = $best.pageURL }
  Write-Host "ok   $slot  <-  $($best.user)  [$($best.tags)]"
  Start-Sleep -Milliseconds 500
}
$cf = Join-Path $root 'data\stock-credits.json'
$all = @{}
if (Test-Path $cf) { (Get-Content $cf -Raw | ConvertFrom-Json).PSObject.Properties | ForEach-Object { $all[$_.Name] = $_.Value } }
foreach ($k in $credits.Keys) { $all[$k] = $credits[$k] }
$all | ConvertTo-Json -Depth 4 | Set-Content -Path $cf -Encoding UTF8
Write-Host "Done. Open the site and press Ctrl+F5."

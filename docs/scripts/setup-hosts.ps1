# 以管理员身份运行：为 mallnav.test 写入 hosts 记录
# 用法：右键本文件 → 使用 PowerShell 运行；或管理员 PowerShell 执行本脚本
$hostsPath = "$env:SystemRoot\System32\drivers\etc\hosts"
$entry = "127.0.0.1 mallnav.test"

$content = Get-Content $hostsPath -ErrorAction Stop
if ($content -match [regex]::Escape($entry)) {
    Write-Host "hosts 中已存在: $entry"
} else {
    Add-Content -Path $hostsPath -Value $entry -Encoding ASCII
    Write-Host "已写入: $entry"
}
Write-Host "完成。浏览器访问 http://mallnav.test 验证。"

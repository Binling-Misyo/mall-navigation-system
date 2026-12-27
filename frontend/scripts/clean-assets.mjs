// 构建前清理上一次构建遗留的 hashed 资源目录（backend/public/assets）。
// 说明：vite.config.js 里 outDir 指向 backend/public 且 emptyOutDir=false（为了保护 uploads），
// 若不先清理，多轮构建会在 assets 下持续累积旧的 index-*.js 与页面 chunk。
// 本脚本只删除 assets 目录，不触碰 uploads 等运行期文件，由 package.json 的 build 脚本在 vite build 前执行。
import { rmSync, existsSync } from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'

const here = path.dirname(fileURLToPath(import.meta.url))
const assetsDir = path.resolve(here, '../../backend/public/assets')

if (existsSync(assetsDir)) {
  rmSync(assetsDir, { recursive: true, force: true })
  console.log('[build] 已清理旧构建资源:', assetsDir)
}
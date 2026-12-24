# 本草索引｜中药学学习网站

这是一个可直接放到 Windows + PHP + nginx 环境的中药学学习站点。项目不依赖 Composer、数据库或构建工具，所有站内链接和资源路径均为相对路径。

## 运行要求

- PHP 8.1 或更高版本，启用常规内置扩展即可
- nginx 已将该文件夹配置为站点根目录，并将 `.php` 请求转发给 PHP-FPM/FastCGI
- 推荐使用 UTF-8 编码

把整个文件夹复制到 nginx 的站点根目录，访问 `index.php` 即可。开发时也可在项目目录运行 `php -S 127.0.0.1:8080` 预览。

## 主要功能

- 140 余味临床常用核心中药首批库，包含性味、归经、功效、主治、用量、配伍、方剂、炮制、来源、现代药理和注意事项，数据文件可继续追加
- 按功效分类、关键词检索、收藏、本地随机小测验
- 每味药都有项目内置的 SVG 本草示意图。浏览器联网时会按需尝试加载中文维基百科缩略图，失败时继续使用本地示意图
- 详情页提供中文维基百科和 Wikimedia Commons 延伸阅读入口
- 提供 `api/herbs.php` JSON 接口，可按 `q`、`category`、`meridian` 和 `limit` 查询同一份资料
- 提供独立方剂库、方剂详情页和 `api/formulas.php` JSON 接口
- 响应式布局，手机和桌面浏览器均可使用

## 文件结构

```text
index.php              首页、检索、分类、药材详情
api/herbs.php          中药资料 JSON 接口
api/formulas.php       方剂资料 JSON 接口
start-local.bat        Windows 双击启动本地 PHP 服务
scripts/validate.php   数据字段与版本文件自检脚本
includes/functions.php 公共函数与相对路径工具
data/herbs.php         站内中药学习数据
data/herb_details.php  方剂、炮制、来源和现代药理扩展资料
assets/herb-image.php  离线 SVG 本草示意图接口
assets/css/app.css     样式
assets/js/app.js       搜索、收藏、测验和维基图片增强
```

## 资料与使用边界

内容是面向学习的整理摘要，用于建立中药学知识框架。剂量、炮制、配伍、禁忌和临床应用仍应以教材、药典和执业医师辨证为准，不能替代诊断或处方。图片增强使用中文维基百科公开接口，外部图片的版权与署名以原页面说明为准。

## 版本迭代

当前版本号记录在 `VERSION`，变更摘要记录在 `CHANGELOG.md`。每次功能或资料扩充后可以递增版本号并提交到同一个 GitHub 仓库，保留可回滚的版本标签。

### 推送到 GitHub

先在 GitHub 创建一个空仓库，然后在项目目录运行 `.\publish.ps1 -RemoteUrl "https://github.com/你的账号/你的仓库.git"`。脚本会读取 `VERSION`，创建对应的版本标签并推送到 `main`。如果 PowerShell 阻止脚本运行，可在当前窗口使用 `Set-ExecutionPolicy -Scope Process Bypass` 后重试。

扩充 `data/herbs.php` 后，可以运行 `php scripts/validate.php` 检查字段完整性、slug 唯一性和版本文件。

## 本地双击启动

在 Windows 上直接双击 `start-local.bat`。它会以项目目录为站点根目录启动 `php -S 127.0.0.1:8099`，等待服务可访问后打开浏览器。该文件只用于本地开发，不会改变 Nginx、PHP-FPM 或服务器部署方式。停止服务时关闭自动打开的 PHP 服务窗口即可。


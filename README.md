# 本草索引｜中药学学习网站

这是一个可直接放到 Windows + PHP + nginx 环境的中药学学习站点。项目不依赖 Composer、数据库或构建工具，所有站内链接和资源路径均为相对路径。

## 运行要求

- PHP 8.1 或更高版本，启用常规内置扩展即可
- nginx 已将该文件夹配置为站点根目录，并将 `.php` 请求转发给 PHP-FPM/FastCGI
- 推荐使用 UTF-8 编码

把整个文件夹复制到 Nginx 的站点根目录。配置 `index index.php index.html` 后访问站点目录即可，`index.html` 会用相对路径跳转到 `index.php`。如果你的 Nginx 已将 PHP 请求转发给 PHP-FPM 或 PHP-CGI，项目不需要额外安装依赖。开发时也可在项目目录运行 `php -S 127.0.0.1:8080` 预览。

## 主要功能

- 140 余味临床常用核心中药首批库，包含性味、归经、功效、主治、用量、配伍、方剂、炮制、来源、现代药理和注意事项，数据文件可继续追加
- 432 张本地药材图片，覆盖 119 味药材，保存饮片、原植物、作者、许可和来源链接，离线也能查看
- 按功效分类、关键词检索、收藏、本地随机小测验
- 每味药都有本地图片或项目内置 SVG 本草示意图，页面不会把同名但不确定的远程图片自动替换进来
- 详情页提供中文维基百科和 Wikimedia Commons 延伸阅读入口
- 提供 `api/herbs.php` JSON 接口，可按 `q`、`category`、`meridian` 和 `limit` 查询同一份资料
- 提供独立方剂库、方剂详情页和 `api/formulas.php` JSON 接口
- 药材详情页提供本地图片图谱和放大查看，方剂详情页展示组成药材图片
- 界面采用 Material Design 3，图标使用项目内置 Material Symbols，解释性文字通过 info 图标按需展开
- 响应式布局，手机和桌面浏览器均可使用

## 文件结构

```text
index.php              首页、检索、分类、药材详情
index.html             Nginx 默认首页的相对跳转入口
api/herbs.php          中药资料 JSON 接口
api/formulas.php       方剂资料 JSON 接口
start-local.bat        Windows 双击启动本地 PHP 服务
scripts/validate.php   数据字段与版本文件自检脚本
includes/functions.php 公共函数与相对路径工具
data/herbs.php         站内中药学习数据
data/herb_details.php  方剂、炮制、来源和现代药理扩展资料
data/herb_photos.php   本地图片、作者、许可和来源索引
assets/images/herbs/   随项目部署的本地药材图片
assets/fonts/          本地 Material Symbols 字体
HANDOVER.md            后续代理的界面和部署交接规则
assets/herb-image.php  离线 SVG 本草示意图接口
assets/css/app.css     样式
assets/js/app.js       搜索、收藏、测验和维基图片增强
```

## 资料与使用边界

内容是面向学习的整理摘要，用于建立中药学知识框架。剂量、炮制、配伍、禁忌和临床应用仍应以教材、药典和执业医师辨证为准，不能替代诊断或处方。本地图片主要来自 Wikimedia Commons 和 iNaturalist 的开放许可条目，页面保存作者、许可和来源链接。Material Symbols 字体按其开源许可随项目提供。外部图片和字体的版权与署名以原页面说明为准。

## 版本迭代

当前版本号记录在 `VERSION`，变更摘要记录在 `CHANGELOG.md`。每次功能或资料扩充后可以递增版本号并提交到同一个 GitHub 仓库，保留可回滚的版本标签。

### 推送到 GitHub

先在 GitHub 创建一个空仓库，然后在项目目录运行 `.\publish.ps1 -RemoteUrl "https://github.com/你的账号/你的仓库.git"`。脚本会读取 `VERSION`，创建对应的版本标签并推送到 `main`。如果 PowerShell 阻止脚本运行，可在当前窗口使用 `Set-ExecutionPolicy -Scope Process Bypass` 后重试。

扩充 `data/herbs.php` 后，可以运行 `php scripts/validate.php` 检查字段完整性、slug 唯一性和版本文件。

### Nginx 配置检查

项目内的 `nginx.conf.example` 是可合并到现有 `server` 块的片段。应用代码没有写入本机固定盘符或用户目录。PHP 文件使用 `__DIR__` 定位项目内文件，这会随项目目录自动变化。`fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name` 使用 Nginx 当前站点根目录，不是本机固定路径。

如果拖入后访问目录出现 403，通常是 Nginx 没有把 `index.php` 或 `index.html` 列为首页。把 `index index.php index.html;` 加进对应的 `server` 块，或者先访问 `/index.php` 检查 PHP 转发是否正常。

## 本地双击启动

在 Windows 上直接双击 `start-local.bat`。它会以项目目录为站点根目录启动 PHP 内置服务，默认从 8099 端口开始，发现端口被占用时自动尝试下一个端口，等待服务可访问后打开浏览器。该文件只用于本地开发，不会改变 Nginx、PHP-FPM 或服务器部署方式。停止服务时关闭自动打开的 PHP 服务窗口即可。


# 本草索引

面向中西医临床医学专业的离线中药与方剂学习网站。v0.8.0 收录 368 味中药、26 首方剂、394 首原创七言助记歌诀。所有药材均有可打开的本地图像。首页每天展示一首方和其中一味药，支持随机换组、组合检索、图片对照、收藏、打印和不记进度的小测。

## Windows 本机

在项目根目录双击 `start-local.bat`。脚本使用系统 PATH 中的 PHP CLI，从 8099 到 8199 选择空闲端口，只监听回环地址。检测到网站响应后自动打开浏览器，关闭标题为 Zhongyao local preview 的窗口即可停止。仅在本机预览时用它。直接双击 PHP 文件或用浏览器打开 file URL 不能运行 PHP。

## 已配置 PHP 的 Windows Nginx

推荐使用受支持的 PHP 8.x 和标准 JSON 扩展。已在 PHP 8.5.11 与 Nginx 1.30.9 上运行。无需数据库、Composer、Node、FFmpeg、写入权限或服务器外网访问。

1. 使用部署包 `zhongyao-v0.8.0.zip`。解压后将里面的 `zhongyao` 文件夹整体拖进现有站点目录，可改名。若部署到站点根目录，复制该文件夹内的所有文件，注意已有的默认首页。
2. 访问对应的目录网址，末尾保留斜线。例如子目录入口为 `zhongyao/`，也可直接访问 `zhongyao/index.php`。修改服务器上的文件前保留旧版副本。
3. 已配置 PHP FastCGI 的站点通常无需改动。服务器以 `index.html` 为首页时，兼容入口会保留查询参数和锚点。PHP 页使用相对资源链接，程序不依赖重写、固定盘符或站点域名。

部署包仅收录运行文件。若从 GitHub 下载源码，运行目录需保留 `index.php`、`index.html`、`VERSION` 和 `api`、`assets`、`data`、`includes` 四个文件夹。不要将 .git、日志、发布脚本或压缩包暴露到站点。程序不自动修改 Nginx，已有站点的 FastCGI 监听地址由服务器管理。

### 常见故障

| 现象 | 检查方式 |
| --- | --- |
| 目录 403，显式 index.php 正常 | 检查实际访问目录和首页列表。推荐 `index index.php index.html;` |
| 目录或 index.php 返回 404 | 检查是否解压了两层同名目录，确认站点 root 和 FastCGI 实际脚本文件指向同一个目录 |
| 下载 PHP 文件或看到 PHP 源码 | 立即停止公开访问并检查站点的 PHP 处理规则 |
| 502 | 检查服务器上的 PHP-CGI 进程、监听地址和 Nginx 错误日志 |
| 白屏或 500 | 检查 PHP 错误日志、JSON 扩展和四个运行目录是否齐全，确认根目录的 VERSION 也已拷贝 |
| 图片或图标丢失 | 核对 `assets/images`、`assets/fonts` 已完整传输，Nginx 正确返回 JPEG、WebP、WOFF2 和 CSS |

`nginx.conf.example` 是独立站点的可选示例，示例端口仅供参考。已有托管面板时无需覆盖原配置。多应用共享一个 server 块时要按当前项目目录限定保护规则的范围。

## 资料、图片与授权

按教材常见分类整理，未按某一院校或某个版本药典进行逐项合规审定。剂型、基原和历史方名可能有异文。用量为教材复习参考，有毒药、特殊制剂等不统一给出克数。资料不得用作处方、诊断、采集鉴定或自行炮制指引。研究关键词是查阅线索，基原和单体研究不能证明具体饮片的人体疗效。页面按条目标注参考页或论文链接，未收录整本教材。

- [长江大学中西医临床医学专业教学大纲](https://med.yangtzeu.edu.cn/__local/E/D9/1B/5058A4FB437D18624213806818E_1B940AC8_1BEAC8.pdf#page=78)
- [浙江中医药大学《中药应知应会手册》试用版](https://jjzx.zcmu.edu.cn/__local/9/CD/72/AB29963E6A1EF586DAAF27F8E9E_8CC4BE6E_182936.pdf?e=.pdf)
- [2020 年版药典资料](https://www.ynxzy.com/temp/1686884123423.pdf)与[2025 年版药典公告](https://app.www.gov.cn/govdata/gov/202503/26/525844/article.html)
- [香港浸会大学中医药图书馆](https://library.hkbu.edu.hk/cml/)与[香港理工大学中药资料库](https://herbaltcm.sn.polyu.edu.hk/sc)
- [含乌头类生物碱中药材的安全使用](https://www.cmro.gov.hk/html/gb/useful_information/public_health/exhibit_boards/The_Safe_Use_of_Chinese_Medicines_Containing_Aconitum_Alkaloids.html)

996 个不同的图文件对应 1,070 条图像引用，352 个首图缩略文件另计。药材页按图注明药材、基原、标本、矿物、古籍或对照图。相同来源生物可以对应不同入药部位。资料包含 Wikimedia Commons、iNaturalist、GBIF 馆藏和开放论文图片。详见 `data/photos.json` 和各药材页的图片来源与授权。列表封面为等比例缩放、转码的 WebP 版本，保留各自的原始许可，转发须附相应署名、来源、许可与改动说明。地龙图见 [Huang 等，2019，图 1](https://pmc.ncbi.nlm.nih.gov/articles/PMC6386763/#F1)，神曲图见 [Du 等，2026，图 1](https://doi.org/10.3389/fphar.2026.1934298)。标志为本项目生成，Material Symbols 按 assets/fonts/LICENSE.txt 所附许可分发。

## 开发和验证

- 路由包括 `index.php?herb=huangqi`、`index.php?view=formulas`、`index.php?formula=sijunzi-tang`、`index.php?view=verses` 和 `index.php?view=verses&kind=formula`。
- `api/herbs.php` 与 `api/formulas.php` 可传 `slug`、`q`、`category`、`sort`、`limit` 和 `offset`。药材还支持 `meridian`。每页默认 100 条，最多 200 条。跟随 `meta.next_offset` 读取下一页，空值表示结束。照片 src 相对当前接口地址解析。
- 维护数据和界面的规则见 [HANDOVER.md](HANDOVER.md)。执行 `php scripts/validate.php` 检查数据、关联、歌诀和图片。执行 `node --check assets/js/app.js` 检查脚本语法。
- 在开发机执行 `./scripts/package.ps1` 可生成服务器压缩包。已存在同名包时会中止，避免覆盖。只有更换封面时才需要用本机的 FFmpeg 运行 `./scripts/thumbnails.ps1` 更新缩略图。

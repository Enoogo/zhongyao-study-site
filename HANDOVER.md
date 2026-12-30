# 本草索引交接说明

## 当前版本

版本由 `VERSION` 维护。项目是纯 PHP + 原生 JavaScript + CSS，部署时由 Nginx 转发 PHP 请求。应用内部不保存本机盘符，PHP 使用 `__DIR__` 定位项目内文件，页面链接使用相对路径。

## 设计规则

- 整个界面使用 Material Design 3 的颜色、表面层级、圆角和按钮形态。
- 所有界面图标使用项目内的 Material Symbols Outlined 字体，字体文件在 `assets/fonts/`。
- 解释性文字默认隐藏。需要解释时使用一个 Material Symbols `info` 图标按钮，文字放在 `data-info-text`，点击后显示 `.info-popover`。
- 以后新增的帮助文案、资料说明、功能提示、版权说明和使用边界都必须遵守上一条规则。
- 药材事实、方剂组成、主治、炮制、来源和注意事项属于学习资料内容，可以直接展示。说明这些内容的补充文字仍使用 `info` 图标。
- 新增图标不要使用 Unicode 箭头、星号、爱心、关闭符号或手工 SVG。使用 Material Symbols，例如 `info`、`open_in_new`、`arrow_back`、`favorite`、`favorite_border`、`close`。

## 图片规则

- 本地图库在 `assets/images/herbs/`，索引在 `data/herb_photos.php`。
- 每条图片记录必须保留作者、许可和来源链接。
- 新图加入前确认许可允许再使用，并运行 `php scripts/validate.php`。
- 无本地图片的药材继续使用本地 SVG 兜底，避免自动替换成同名但不确定的远程图片。

## 部署规则

- `index.html` 用相对脚本跳转到 `index.php`，兼容 Nginx 只把 `index.html` 设为首页的旧配置。
- `nginx.conf.example` 要和站点现有 `server` 块合并，站点 `root` 和 `fastcgi_pass` 由服务器配置决定。
- `start-local.bat` 只用于本机预览。它会从 8099 开始寻找空闲端口，不参与服务器部署。

## 发布前检查

```text
php scripts/validate.php
php -l index.php
node --check assets/js/app.js
```

还要用 PHP 内置服务器和 Windows Nginx + PHP-CGI 访问首页、药材详情、方剂详情、API、图片和默认首页入口。

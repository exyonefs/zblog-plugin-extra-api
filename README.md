# Extra API

Z-BlogPHP 超级工具箱，单一内核 + 13 个能力域模块：数据库控制台、文件管理、Feed 中心、站点地图、内容洞察、文本排版、输出优化、缩略图、灯箱、站点身份、编辑助手、ID 回收、API 网关。

## 基本信息

| 项目 | 内容 |
| --- | --- |
| 插件 ID | `exyone_extra_api` |
| 名称 | Extra API |
| 版本 | 1.0.0 |
| 作者 | exyone |
| 邮箱 | exyone.dev@icloud.com |
| 网站 | https://blog.exyon.ee |
| 开源地址 | https://github.com/exyonefs/zblog-plugin-extra-api |
| 价格 | 免费（0） |
| PHP 版本 | 7.4 |
| 发布日期 | 2026-12-09 |
| 最后修改 | 2026-12-09 |
| 入口文件 | `main.php`（包含 `include.php`） |
| 级别 | 1 |

## 说明

代码参考规范：Z-BlogPHP 插件 API（plugin.xml / RegisterPlugin / Add_Filter_Plugin / Config / CheckRights / CheckPlugin / Rss2 / VerifyWebToken / MakeTopMenu / MakeLeftMenu / JsonReturn）；Halo 2.26+ Plugin API（Finder API、ReactivePostContentHandler、TemplateHeadProcessor、AdditionalWebFilter、FormKit settings schema）；Pangu.java 1.1.0 中英文混排规则；Shiki + Javet 代码高亮方案（PHP 侧降级实现）；minify-html 0.18.1 压缩选项（PHP 侧降级实现）；sitemap.org XML 协议；RSS 2.0 与 XSLT 规范；fancyBox 3.1.20；Tiny File Manager；Adminer 官方单文件引擎；WeAvatar / Gravatar 头像服务约定。采用 PHP 7.4 语法标准，统一配置、统一钩子、统一资源注入、统一后台与统一 API；旧配置迁移后清理。项目在 https://github.com/exyonefs/zblog-plugin-extra-api 完全开源、免费使用；如果在 Z-BlogPHP 官方应用商店购买，则视为对作者的支持和鼓励，两个版本完全一致。作者：exyone；网站：https://blog.exyon.ee（或 https://exyon.ee）；邮箱：exyone.dev@icloud.com。

## 整合来源

adminer（Adminer 4.17.1 / 5.5.1 单文件引擎）、cmt2rss（RSS 获取评论通知）、erx_Favicon（Favicon 站标设置）、fancybox（fancyBox 3.1.20 图片灯箱）、HTML_Compression（HTML 代码压缩）、mo_sitemap（sitemap 网站地图生成器）、mz_AutoAlias（「水水」文章自动别名）、mz_PrettyFeed（「水水」Feed / RSS 美化）、sf_img1（缩略图插件）、TinyFileManager（迷你文件管理器）、usebreakid（使用空缺 ID）、WeAvatar（头像服务）；以上原插件全部可以在 Z-BlogPHP 官方应用商店搜索到。除此之外，参考了 Halo 的 extra-api 插件 v3.1.11 源码与 Finder API 设计。

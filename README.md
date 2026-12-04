# FOURWARD 2026 世界杯课程设计

《互联网数据库开发》课程团队项目，包含团队门户和世界杯资料查询。数据库版使用 PHP MVC、PDO MySQL 和 ECharts；静态版可预览团队主页和离线赛事资料，不提供登录、正式留言或作业下载。

- [代码仓库](https://github.com/ACobayashi/WorldCup2026DB)
- [团队用户手册](data/team/FOURWARD_用户手册%282410936_2413682_2410933_2410673%29.pdf)
- [团队部署文档](data/team/FOURWARD_部署文档%282410936_2413682_2410933_2410673%29.pdf)
- [PowerPoint 放映版](data/team/FOURWARD_项目展示%282410936_2413682_2410933_2410673%29.pptx) · [原始 PDF](data/team/FOURWARD_项目展示%282410936_2413682_2410933_2410673%29.pdf)
- [世界杯页面说明](docs/worldcup-pages.md) · [数据导入与来源](data/worldcup/IMPORT.md)

## 云端演示

项目已部署至阿里云 ECS，可通过 HTTPS 公网入口访问：[团队首页](https://59.110.21.95/) · [世界杯页面](https://59.110.21.95/worldcup/) · [登录入口](https://59.110.21.95/account.php)。首次打开建议等待约 **15 秒**，等图片、图表和数据资源加载完毕后再操作。

测试管理员账号为 `lin-ziyuan`，密码2410936。登录后可下载已发布的作业，并在内容工作台体验成员资料编辑、个人作业上传、发布和撤回。团队资料与作业管理、留言审核仅管理员账号可用。

## 目录

```text
WorldCup2026DB/
├── README.md
├── app/
│   ├── common/            # PDO、Session、权限、CSRF
│   ├── team/              # 团队门户 MVC
│   └── worldcup/          # 世界杯资料 MVC
├── config/
├── public/                # 唯一 Web 根目录
├── data/
│   ├── install.sql        # 20 张表及初始资料
│   ├── migrations/        # 现有数据库升级
│   ├── worldcup/          # 导入数据、快照、来源说明
│   ├── team/              # 团队成品 PDF、PPT、录屏
│   └── personal/
│       ├── 林子媛/
│       ├── 严苑毓/
│       ├── 马禹翔/
│       └── 韩羽宸/
├── docs/                  # 数据说明和界面截图
└── scripts/               # 初始化、导入和本地启动
```

## 部署与启动

1. 准备 PHP 8.2+（PDO MySQL、mbstring、fileinfo、ZipArchive）和 MySQL 或 MariaDB，创建项目数据库。
  
2. 将 `.env.example` 复制为 `.env`，配置数据库连接和至少 32 字符的随机 `APP_KEY`。首次部署时，用有建表权限的数据库账号初始化并导入随附赛果：
  
  ```sh
  php scripts/install.php
  php scripts/import-worldcup.php data/worldcup/full/complete.json
  ```
  
3. 云端使用 Nginx + PHP-FPM，站点根目录只指向 `public/`，并启用 HTTPS。正式环境的权限、升级和备份步骤见[团队部署文档](data/team/FOURWARD_部署文档%282410936_2413682_2410933_2410673%29.pdf)。
  

仅在本机预览数据库版时，可在仓库根目录运行下列命令，打开 [本地首页](http://127.0.0.1:8088/)：

```sh
php -d upload_max_filesize=50M -d post_max_size=55M -S 127.0.0.1:8088 -t public public/router.php
```

## 作业浏览、发布和下载

| 入口  | 用途  |
| --- | --- |
| `index.php` | 团队介绍、成员档案、留言和课程作业入口 |
| `account.php` | 注册、登录、个人中心。公开注册只创建普通用户 |
| `coursework.php` | 团队和个人作业目录；未发布项显示“待提交” |
| `download.php?id=…` | 登录后下载已发布文件或跳转至已发布链接 |
| `workspace.php` | 资料编辑、草稿、发布、撤回和作业统计 |
| `admin.php` | 留言审核；管理员可通过、拒绝或移回待审核 |

## 静态预览

```sh
python3 scripts/serve-prototype.py
```

打开 [静态首页](http://127.0.0.1:5173/)。脚本使用 Node.js 从已提交数据构建世界杯快照。使用其他静态服务时可先运行 `node scripts/build-worldcup-snapshot.mjs`。GitHub Pages 同样只发布 `public/`，不会公开数据库、账号或作业原件。世界杯入口提供赛程、阵容、球员、积分与对比；`worldcup/demo.html` 是单独的合成比分和本地支持演示。

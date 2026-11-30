# FOURWARD 2026 世界杯课程设计

《互联网数据库开发》团队项目，包含团队门户和世界杯资料查询。数据库版使用 PHP MVC、PDO MySQL 和 ECharts；静态版可预览团队主页和离线赛事资料，不提供登录、正式留言或作业下载。

- [代码仓库](https://github.com/ACobayashi/WorldCup2026DB)
- [团队用户手册](data/team/FOURWARD_用户手册%282410936_2413682_2410933_2410673%29.pdf)
- [团队部署文档](data/team/FOURWARD_部署文档%282410936_2413682_2410933_2410673%29.pdf)
- 团队项目展示：[PowerPoint 放映版](data/team/FOURWARD_项目展示%282410936_2413682_2410933_2410673%29.pptx) · [原始 PDF](data/team/FOURWARD_项目展示%282410936_2413682_2410933_2410673%29.pdf)
- [世界杯页面说明](docs/worldcup-pages.md) · [数据导入与来源](data/worldcup/IMPORT.md)

## 目录

```text
WorldCup2026DB/
├── README.md
├── .env.example          # 配置示例，不含实际密码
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

个人作业归档名为 `作业N(学号_姓名).zip`。作业 1 为 Web 前端初探，作业 2 为 Web 前端设计，作业 3 为开源建站工具初试。团队材料名为 `FOURWARD_材料名(2410936_2413682_2410933_2410673).扩展名`。六项为需求文档、设计文档、实现文档、用户手册、部署文档和项目展示 PPT，录屏讲解单独归档，不替代 PPT。

项目展示的 PowerPoint 版按原始 PDF 逐页转换，保留原有 20 页的内容和顺序。每页为一张图片，页内文字和图形不可单独编辑。

## 数据库版启动

准备 PHP 8.2+（PDO MySQL、mbstring、fileinfo、ZipArchive）与 MySQL 或 MariaDB。创建数据库，复制 `.env.example` 为 `.env`，填写数据库连接和至少 32 字符的随机 `APP_KEY`，不要提交真实配置。

```sh
php scripts/install.php
python3 scripts/worldcup_full.py --details
php scripts/import-worldcup.php data/worldcup/full/complete.json
php -d upload_max_filesize=50M -d post_max_size=55M -S 127.0.0.1:8088 -t public public/router.php
```

打开 [本地首页](http://127.0.0.1:8088/) 或 [世界杯资料页](http://127.0.0.1:8088/worldcup/)。初始化 SQL 只建表并补充初始资料；导入脚本从随附快照加载比赛数据，不要求联网。扩展指标及可选照片的导入见[球员数据面板](docs/worldcup-player-board.md)和[照片说明](docs/worldcup-player-photos.md)。

- 已有数据库可执行 `php scripts/migrate-team-workspace.php`，升级时保留记录。
- 已有 MariaDB 的 macOS / Unix 本地开发环境可使用 `php scripts/setup-local-unix.php /实际/mysql.sock`。Windows / XAMPP 可运行 `powershell -ExecutionPolicy Bypass -File scripts/start-local.ps1 -XamppRoot E:\XAMPP`，用同目录的 `stop-local.ps1` 停止。上述命令只用于本地开发。
- Web 服务仅暴露 `public/`，不要将仓库根目录设成站点根目录。服务器部署、PHP-FPM、反向代理与备份步骤见部署文档。本项目当前使用轻量 PHP MVC，不要求安装 Yii2 或 Docker。

## 作业浏览、发布和下载

| 入口 | 用途 |
| --- | --- |
| `index.php` | 团队介绍、成员档案、留言和课程作业入口 |
| `account.php` | 注册、登录、个人中心。公开注册只创建普通用户 |
| `coursework.php` | 团队和个人作业目录；未发布项显示“待提交” |
| `download.php?id=…` | 登录后下载已发布文件或跳转至已发布链接 |
| `workspace.php` | 资料编辑、草稿、发布、撤回和作业统计 |
| `admin.php` | 留言审核；管理员可通过、拒绝或移回待审核 |

仓库里有作业文件不等于数据库已有发布记录。部署或还原后，先核对本次随包材料，再用已存在的管理员账号登记空缺目录项：

```sh
php scripts/publish-bundled-coursework.php --check
php scripts/publish-bundled-coursework.php --admin 管理员用户名
```

首条命令只检查文件、不连接数据库，发现缺项返回非零。第二条只为已有文件建立发布记录，保留已登记的草稿、外链和发布状态，跳过缺失的文件。命令不会迁移或修改线上站点，除非运维人员明确在目标部署上执行。没有管理员时，可按部署文档使用 `scripts/create-user.php` 创建；CLI 账号密码仍为 12–72 字节，与当前普通用户网页注册规则不同。

网站支持 PDF、ZIP、DOCX、PPTX、MP4，上传单文件上限为 50 MiB。成员可维护自己的个人作业，团队作业由管理员维护。新上传的文件位于 `data/team/uploads/` 或 `data/personal/<中文姓名>/uploads/`，不纳入提交。旧的个人作业记录仍可读取拼音目录下的原有文件；原路径不存在时，读取中文目录下的对应文件。备份数据库时应一并备份运行时上传，另行保管配置和密码。

## 静态预览

```sh
python3 scripts/serve-prototype.py
```

打开 [静态首页](http://127.0.0.1:5173/)。脚本使用 Node.js 从已提交数据构建世界杯快照。使用其他静态服务时可先运行 `node scripts/build-worldcup-snapshot.mjs`。GitHub Pages 同样只发布 `public/`，不会公开数据库、账号或作业原件。世界杯入口提供赛程、阵容、球员、积分与对比；`worldcup/demo.html` 是单独的合成比分和本地支持演示。

## MVC 文件举例

下表以现有文件头署名和模块职责核对。世界杯部分有协作文件，两位作者的署名均保留。

| 成员 | Model | Controller | View |
| --- | --- | --- | --- |
| 林子媛 2410936 | `app/team/models/UserAccount.php` | `app/team/controllers/AccountController.php` | `app/team/views/portal/account.php` |
| 严苑毓 2413682 | `app/team/models/GuestbookMessage.php` | `app/team/controllers/GuestbookAdminController.php` | `app/team/views/guestbook/admin.php` |
| 马禹翔 2410933 | `app/worldcup/models/MatchModel.php` | `app/worldcup/controllers/PageController.php` | `app/worldcup/views/matches.php` |
| 韩羽宸 2410673 | `app/worldcup/models/Standings.php` | `app/worldcup/controllers/StandingsController.php` | `app/worldcup/views/groups.php` |

**文档更正：**需求文档中的普通用户注册密码 12 字节下限为旧规则。当前网页注册要求密码非空、不超过 72 字节、不含空字符，且两次输入一致。

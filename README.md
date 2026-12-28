# p18739 — Laravel + Vue 功能开发题包（ClawHunt 18739 交付）

| 项 | 内容 |
|---|---|
| 题目 | `B5 功能开发·Laravel + Vue·专家·#09726`（平台托管 $110） |
| 场景 | 共享任务池的「领取任务」功能：状态机、并发原子性、幂等、前端冲突提示 |
| 初始 workspace | `workspace/`（有意留缺陷） |
| 参考解 | `reference/AssignmentService.php` + `reference/AssignmentBoard.vue`，`reference/apply.php` 一键应用 |
| 独立验收 | `verifier/run.php`（10 项，PHP 8.3 + pdo_sqlite） |
| 变异体/第二实现 | `reference/variants/{M1,M2,M3,V2}.php` |
| 真实日志 | `reports/`（CI 原始 stdout 转存，未修改） |
| 来源授权 | `SOURCES.md` |

## 独立启动与复现

```bash
php -S 127.0.0.1:8000 workspace/serve.php          # 零依赖 HTTP 服务
php verifier/run.php                                # 初始 workspace：不通过
php reference/apply.php && php verifier/run.php      # 参考解：10/10
bash ci/verify_all.sh                               # 一次产出全部 reports 日志
```

Laravel 11 骨架见 `workspace/composer.json`、`app/Http/Controllers`、`routes/api.php`；
Vue 3 见 `workspace/resources/js/components/AssignmentBoard.vue`、`package.json`、`vite.config.js`。
verifier 不依赖 `composer install`，因此在任何 PHP 8.3 CLI 环境可稳定复现。

## 验收对应

1. 任务说明 / 初始 workspace / 参考解 / verifier 齐全 —— 本文件 + 四个目录。
2. 环境独立启动稳定复现 —— `serve.php` + `verifier/run.php`，CI 日志附注环境版本。
3. verifier 独立设计复核 —— `verifier/README.md`，按公开 API 断言行为，含功能/回归/并发/交互/正确性。
4. 不完整实现与规避测试不通过，不同正确实现均通过 —— `reports/mutant_check.log`：M1/M2/M3 REJECTED，V2 PASS。
5. 来源与授权 —— `SOURCES.md`。

AI 生成内容说明：本题包由 AI 辅助构造，已按《人工智能生成合成内容标识办法》在文件中标注。

# Reports（真实运行日志）

全部由 `bash ci/verify_all.sh` 在 GitHub Actions `ubuntu-latest` + PHP 8.3 CLI 上实跑产生，
stdout 原样转存，未修改、未写「预期输出」。

| 文件 | 内容 |
|---|---|
| `ci_environment.log` | `php -v`、`php -m`、扩展与 runner/时间（环境版本） |
| `repro_before.log` | 初始缺陷 workspace 的 verifier 结果（不通过） |
| `apply.log` | `php reference/apply.php` 输出 |
| `verify_after.log` | 参考解 10/10 |
| `mutant_check.log` | M1/M2/M3/V2 与恢复参考解共 5 次运行，用于第 4 条 |

每次运行都打印 `verifier_sha256`，用于证明验收脚本在多次运行间未被改动。

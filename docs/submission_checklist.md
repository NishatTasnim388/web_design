# Submission Checklist (Day 60)

## 1. Source code
- [ ] Everything is committed and pushed (`git status` is clean except local files); branch merged into `main` or a pull request is open: https://github.com/NishatTasnim388/web_design
- [ ] `php artisan test` is green (241 tests) and `npm run build` works.
- [ ] No secrets in the folder: `.env` is not committed (only `.env.example` and `.env.production.example`).
- [ ] A clean copy for the university: `git archive --format=zip -o web_design_source.zip HEAD` (no `vendor`, `node_modules` or `.env`; the README tells how to install them).
- [ ] `database/webdesign_company_ms.sql` is the current database with the demo data.

## 2. Report (10 chapters)
- [ ] One document, one template, table of contents, list of figures, list of tables, references.
- [ ] Chapter 8 (Testing) uses `docs/software_test_cases.md`, `manual_test_and_bug_report.md`, `security_report.md`.
- [ ] Chapter 10: Limitations = the Out of Scope list; Future Plan = one answer to each limitation.
- [ ] Printed copy and a digital copy (PDF).

## 3. Presentation
- [ ] Slides finished; the demo follows `docs/demo_script.md`; Plan B ready (seeded orders).
- [ ] Demo video `demo_full_workflow.mp4` recorded and a copy outside the project folder.
- [ ] Answers ready: `docs/walkthrough_and_qa.md`.

## 4. Forms and sign-offs
- [ ] Signed Daily Evaluation forms (Day 1 to 60).
- [ ] Supervisor sign-off.

## 5. Last run on the day
1. `git pull`, `php artisan migrate`, `npm run build`.
2. Log in as the admin, the customer and the team member: each dashboard opens.
3. Run the demo once from step 1 to step 11 and close all other windows.

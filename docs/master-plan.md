# Bali Scenic MQARP plan

Phase 01 is an evidence-only audit of the existing Public, Customer and Admin applications. [DESIGN.md](../DESIGN.md) defines the design target. [Master audit](master-audit.md) records findings and [master progress](master-progress.md) records coverage and checkpoints.

| Phase | Scope | Exit gate |
| --- | --- | --- |
| 01. Comprehensive Master Audit | Establish the Git, runtime, database and test baseline. Trace payment, authorization, data and user journeys first. Cover design, cleanup, performance and operations in subsequent audit batches. | Every requested domain has an evidence or verification status. Confirmed defects have a source, impact, root cause and verification path. Document the limitations and preserve the audited working tree. |
| 02. Security & Functional Stabilization | Resolve approved security, payment, data integrity, and availability findings. | Review and sign off P0/P1. Exercise ownership, authorization, suspension, provider status mapping, retries, and financial reconciliation on isolated MySQL with mocked provider responses. Establish a rollback path. |
| 03. Deep Cleaning & Simplification | Address approved dead code, redundant assets and architecture debt. | Each removal has static and runtime reference evidence. Route names, public URLs, data compatibility and regression checks pass. |
| 04. UI/UX & Design Refinement | Refine agreed journeys against DESIGN.md and EN/ID terminology. | Verify desktop, tablet and mobile task flows, accessible names, keyboard focus, reflow, and critical states. Compare with the approved design. |
| 05. iOS-inspired Motion Design | Review and refine agreed interaction feedback and transitions. | Motion remains interruptible and reduced-motion states function. Confirm the approved home intro and task-page behavior on WebKit and Chromium. |
| 06. Performance & Operational Optimization | Target measured bottlenecks, release procedure and recovery. | Agree budgets from repeatable measurements. Verify scheduler, queue/mail behavior, diagnostics, and a restore rehearsal in staging. |
| 07. Final QA & Release | Validate release candidate and operational sign-off. | Run the complete automated suite, production build and signed-off browser matrix. Confirm migrations, recovery, privacy and delivery monitoring. Record accepted residual risk and obtain release approval. |

Phase 03 was authorized after Phase 02 acceptance. Its checks use the 408 PHP and 14 JavaScript test baseline, an identical Laravel route manifest, and rendered evidence for the affected views. The [Phase 03 checkpoint](master-progress.md#phase-03-deep-cleaning-and-simplification) records the local acceptance evidence and items requiring deployment or ownership evidence. Phase 04 requires explicit approval.

## Phase 01 evidence rules

- P0 critical, P1 high, P2 medium, P3 low and P4 improvement. Severity describes impact. Verification is PASS, FAIL, PARTIAL, NOT VERIFIED or NOT APPLICABLE.
- Capture baseline before state-changing tests. Use synthetic fixtures, isolated SQLite or MySQL, local browser profiles, array mail, and mocked payments. Record source review, tests, direct observation, and inference distinctly.
- Log each batch in the progress document. Promote prior audit observations only after confirming current behavior. Keep open release risks visible for the eventual approval decision.
- Phase 02 requires explicit approval.

## Release evidence to collect in later approved phases

- Phase 02 final stabilization checks the late-settlement and voucher-reuse lifecycle, replay, and structured verify/resolve logging in `AdminReconciliationSafetyTest`. See the [final verification checkpoint](master-progress.md#phase-02-final-stabilization-checkpoint). Staging verification still covers merchant settings, real log collection and retention.

- Security and privacy sign-off covers privileged access, customer suspension, credential handling, processing disclosures, account and booking ownership, and private exports.
- The financial fixture ledger includes quoted amount, voucher reservation, the provider order, verified settlement or reversal, ticket visibility and matching admin totals. Include timeout, delayed events, repeats and concurrent writers.
- MySQL recovery evidence includes a representative pre-migration state, a reversible rehearsal or a tested restore route, matching booking and review totals, and confirmed upload recovery.
- The operational handoff identifies who monitors scheduler, queues, payment reconciliation, delivery and storage. Verify timestamps around WITA midnight and compare application, database and provider representations.
- Release evidence includes the complete automated suite, production build, devices and browsers tested, EN/ID route and state coverage, proxy and cache behavior, performance evidence, and explicit acceptance of unresolved items.

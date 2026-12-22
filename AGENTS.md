<!-- ryux-rules:start -->
## RYUX

RYUX is installed as one skill, `ryux`, in this project's agent skills folder. Load it before any
UI, UX, copy, frontend, or product visual work (illustration, 3D, imagery, motion), even when the
request does not mention RYUX. Say what you are doing (analyze, design, build, critique, or QA); RYUX
picks the knowledge it needs and ends with the Delivery Gate. Reference screens and structured review come
from the ryux MCP when it is connected (early access, by key); RYUX works fully without it.
<!-- ryux-rules:end -->

## UI verification

For any UI fix, trace the shared component and responsive overrides first. Verify rendered screenshots
across every affected page and interaction state at 320, 360, 375, 390, 414, 430, 768, 1024, 1280,
1440, and 1920 CSS pixels where applicable. Check neighboring layouts that share the component and
record the results before marking the fix complete.

## graphify

This project has a knowledge graph at graphify-out/ with god nodes, community structure, and cross-file relationships.

When the user types `/graphify`, use the installed graphify skill or instructions before doing anything else.

Rules:
- When graphify-out/graph.json exists, run `graphify query "<question>"` before your first grep, search or source-file read for a codebase question, and put this rule in every subagent prompt that explores code. Read raw files only for lines the graph or an earlier read already located. Use `graphify path "<A>" "<B>"` for relationships and `graphify explain "<concept>"` for focused concepts. When the answer is under a Markdown heading, `graphify section "<heading>"` prints that section's text, so the .md need not be opened. These return a scoped subgraph, usually much smaller than GRAPH_REPORT.md or raw grep output.
- Dirty graphify-out/ files are expected after hooks or incremental updates; dirty graph files are not a reason to skip graphify. Only skip graphify if the task is about stale or incorrect graph output, or the user explicitly says not to use it.
- If graphify-out/wiki/index.md exists, use it for broad navigation instead of raw source browsing.
- Read graphify-out/GRAPH_REPORT.md only for broad architecture review or when query/path/explain do not surface enough context.
- After modifying code, run `graphify update .` to keep the graph current (AST-only, no API cost).
- A committed graphify-out/graph.json is rewritten whole on every build, so a large diff to it in a pull request is expected. Do not flag it as churn or suggest skipping the graph rebuild or its hooks.

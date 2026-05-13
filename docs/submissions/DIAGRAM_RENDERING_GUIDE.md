# Diagram Rendering Guide

Mermaid source files are present:

- `docs/database/erd/edustock_erd.mmd`
- `docs/submissions/architecture_diagram.mmd`

PNG files were not generated automatically because no local Mermaid renderer was found on PATH.

## Option 1: Mermaid Live Editor

1. Open <https://mermaid.live/>.
2. Paste the contents of `docs/database/erd/edustock_erd.mmd`.
3. Export as PNG to `docs/database/erd/edustock_erd.png`.
4. Repeat for `docs/submissions/architecture_diagram.mmd`.
5. Export as PNG to `docs/submissions/architecture_diagram.png`.

## Option 2: VS Code Extension

1. Install a Mermaid preview/export extension.
2. Open each `.mmd` file.
3. Preview and export as PNG.
4. Save using the paths above.

## Option 3: Mermaid CLI

Only if Node tooling is already approved for the machine:

```bash
mmdc -i docs/database/erd/edustock_erd.mmd -o docs/database/erd/edustock_erd.png
mmdc -i docs/submissions/architecture_diagram.mmd -o docs/submissions/architecture_diagram.png
```

Do not install heavy tooling immediately before defense if it risks breaking the Laravel project.

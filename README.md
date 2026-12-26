# Orbit Mission (v3.0)

**Interactive Space Physics & Orbital Mechanics Lab**  
Authors: **Fabrizio and Irene Pivari** · Publisher: **Math Fest** ([orbit-mission.html](https://mathfest.it/orbit-mission.html)) · License: **MIT**

Orbit Mission is an open educational resource (OER) and browser-based physics lab for exploring Newtonian gravitation:

```math
$$F = G \cdot M / r^2$$
```

It features a deterministic 4-level rocket mass rotation (`0.78x` → `1.00x` → `1.32x` → `1.65x`), launch trajectories, progressive planetary mass scaling (`1.0x`–`2.2x`), a 3-miss-per-level Game Over rule, a Game Over record-saving flow, and an optional PHP/SQLite leaderboard.

## Repository Contents

- `orbit-mission.html` — Standalone HTML5 Canvas simulation, UI, internal guide modal, and leaderboard client.
- `api/orbit-mission-api.php` — Lightweight PHP + PDO SQLite REST micro-endpoint with optional `password_hash()` / `password_verify()` pilot protection and `.htaccess` data-folder guarding.
- `orbit-mission.md` — Full technical and pedagogical documentation.
- `LICENSE` — MIT License.
- `CITATION.cff` — Academic/OER citation metadata.

## OER & Classroom Use

- **Target level:** Lower/upper secondary STEM, introductory physics, coding/math workshops.
- **Offline/local resilience:** Works client-side with `localStorage` fallback if the PHP/SQLite endpoint is not deployed.
- **Companion tool:** Optional unconstrained pilot passwords can reference [EqPass](https://mathfest.it/eqpass.html).

# Orbit Mission — Interactive Space Physics & Orbital Mechanics Lab

**Version:** 3.0  
**Authors:** Fabrizio and Irene Pivari  
**Official URL:** [https://mathfest.it/orbit-mission.html](https://mathfest.it/orbit-mission.html)  
**Documentation:** [https://mathfest.it/orbit-mission.md](https://mathfest.it/orbit-mission.md)  
**Category:** Open Educational Resource (OER) / STEM Physics Simulator  
**License:** MIT License ([LICENSE](./LICENSE)) · Citation: [CITATION.cff](./CITATION.cff)

---

## 1. Overview

**Orbit Mission** is an open-licensed (MIT), browser-based educational physics lab designed to let students and science enthusiasts experiment with Newtonian gravitation, rocket mass/cargo classes, and orbital trajectories in a progressive challenge format.

Starting from Level 1, players progress through a deterministic **Rocket Class rotation** (structural mass & payload economics), adjusting the **Launch Angle** and **Thrust Power** of a space probe to navigate around a central planet's gravitational well and dock with a **Target Space Station**. Each successful docking advances the mission to the next level, scaling up planetary gravity and relocating the planet, launch pad, and station within guaranteed navigable bounds, while recording personal bests on a shared leaderboard.

---

## 2. What's New in Version 3.0 (Deterministic Rocket Mass Rotation)

- **Deterministic Rocket Mass Rotation:** Added a repeating 4-level cycle from lightest to heaviest so every pilot faces the exact same class at each level: **Lvl 1: Alloy / Next-Gen (`0.78x`)** → **Lvl 2: Standard (`1.00x`)** → **Lvl 3: Heavy Cargo (`1.32x`)** → **Lvl 4: Super-Heavy Freighter (`1.65x`)**, repeating from Level 5 onward.
- **Range & Inertia Trade-Offs:** Lighter structural materials widen effective propulsion range (`1.18x`) and maneuverability; heavier cargo transport increases inertia and requires earlier/more deliberate burns.
- **Cargo Docking Bonuses:** Heavy Cargo grants **+15%** and Super-Heavy Freighter grants **+30%** on top of base + level docking points.
- **Preserved v2.1 Features:** Retains MIT licensing, Schema.org/Open Graph metadata, 3-miss-per-level Game Over rule, **💾 Save Record** UX, internal Guide modal, Fullscreen toggle, and PHP/SQLite + `localStorage` leaderboard.

---

## 3. Physics Model & Simulation Mechanics

The simulation runs a 2D real-time numerical integration loop on an HTML5 `<canvas>` element:

1. **Rocket Mass Classes & Effective Launch Vector:**
   - Launch Angle $\theta \in [0^\circ, 90^\circ]$ converted to radians.
   - Thrust Power $P \in [10\%, 100\%]$ mapped to base speed and modulated by the active rocket class range factor $r_{\text{class}}$:
     $$v_0 = \left(\frac{P}{100}\right) \times 11.5 \times r_{\text{class}}$$
   - Initial velocity components:
     $$v_x = v_0 \cos(\theta), \quad v_y = -v_0 \sin(\theta)$$

2. **Newtonian Gravitational Acceleration:**
   - Base planetary mass $M_0 = 4500$, scaled by the level multiplier $m_{\text{lvl}} = \min(2.2,\; 1.0 + 0.12 \cdot (\text{level} - 1))$, with gravitational constant $G = 1.2$.
   - At distance $r = \sqrt{(x_p - x)^2 + (y_p - y)^2}$ from the planet center (clamped at $r^2 \ge 900$ to avoid numerical singularities):
     $$a = \frac{G \cdot (M_0 \cdot m_{\text{lvl}})}{r^2}$$
   - Velocity and position update at each animation frame:
     $$v_x \leftarrow v_x + a \frac{x_p - x}{r}, \quad v_y \leftarrow v_y + a \frac{y_p - y}{r}$$
     $$x \leftarrow x + v_x, \quad y \leftarrow y + v_y$$

3. **Collision, Docking & Boundary Outcomes:**
   - **Planetary Impact:** Triggered when $r \le R_{\text{planet}} + R_{\text{probe}}$ (counts as 1 miss on the current level).
   - **Lost in Deep Space:** Triggered when the probe exits the viewport margin (`45 px` beyond canvas bounds) without capture (counts as 1 miss on the current level).
   - **Game Over:** Triggered upon reaching **3 misses** on the same level.
   - **Successful Docking:** Triggered when distance to the space station is $\le R_{\text{target}} + R_{\text{probe}}$, resetting level misses and unlocking the next level.

---

## 4. Controls & Interface Guide

| Control / Element | Range / Function | Description |
| :--- | :--- | :--- |
| **Rocket Class** | `0.78x`–`1.65x` (Automated Cycle) | Displays the level's assigned rocket class in the 4-level rotation (Alloy → Standard → Heavy Cargo → Super-Heavy). |
| **Launch Angle** | `0°` – `90°` (Default: `45°`) | Sets initial launch direction (`0°` horizontal right, `90°` vertical up). |
| **Thrust Power** | `10%` – `100%` (Default: `55%`) | Controls base propulsion speed; dynamically scales the dashed launch preview vector. |
| **Level Planet Mass** | `1.0x` – `2.2x` (Automated) | Displays the current level's gravitational multiplier. |
| **🚀 LAUNCH PROBE** | Action Button | Launches the probe with the selected angle, thrust, and level's rocket class. |
| **↺ RESET** | Action Button | Restarts a fresh mission from **Level 1**, restoring `3` tries, `0` launches, `0` score, and default sliders (`45°`, `55%`). |
| **Guide** | Header Button | Opens the built-in documentation modal with direct access to `orbit-mission.md`. |
| **Fullscreen** | Header Button | Toggles fullscreen mode (`Fullscreen` / `Exit Fullscreen`) and automatically rescales the canvas while preserving normalized level coordinates. |
| **Pilot & Leaderboard ID** | Nickname + Optional Password | Allows registering or updating a pilot's personal best score (`💾 Save Current Score`, automatic submission on level clear / Game Over, and `💾 Save Record` on Game Over). |

---

## 5. Scoring & Progression System

Base points (`base + level × 15`) are awarded upon successful docking on each level, then multiplied by the active rocket class cargo bonus:

| Attempts on Current Level | Base Points | Level Bonus | Cargo Bonus (Class) |
| :--- | :---: | :---: | :--- |
| **1st attempt** | `100 pts` | `+ level × 15` | `0%` (Alloy/Standard), `+15%` (Cargo), `+30%` (Freighter) |
| **2nd attempt** | `75 pts` | `+ level × 15` | `0%` (Alloy/Standard), `+15%` (Cargo), `+30%` (Freighter) |
| **3rd attempt** | `50 pts` | `+ level × 15` | `0%` (Alloy/Standard), `+15%` (Cargo), `+30%` (Freighter) |

- **3-Miss Limit per Level:** Because a 3rd failed launch on the same level triggers **Game Over**, every level must be cleared within at most 3 total launches on that layout.
- **Full Reset (`↺ RESET`):** Resets Level, Tries Left, Launches, Score, and default control values while keeping the player's saved nickname ready for the next run.

---

## 6. Leaderboard & Backend Architecture (SQLite + PHP)

Orbit Mission v3.0 includes a self-contained PHP + SQLite API (`./api/orbit-mission-api.php`) that automatically initializes its SQLite database (`./api/data/orbit-mission.sqlite`) and `.htaccess` protection on first request:

- **Optional, Unconstrained Password:** Players only need a `nickname` (up to 32 characters) to submit scores. A `password` is completely optional and imposes no length or character constraints; if provided, it is stored securely using PHP's `password_hash()` and verified via `password_verify()` before updating an existing nickname's record. Players seeking memorable passwords are invited to explore [EqPass](https://mathfest.it/eqpass.html).
- **Ranking Tie-Breakers:** Pilots are ranked by `best_score DESC`, then `max_level DESC`, then fewest `launches ASC`.
- **Automatic & Manual Submission:** Scores are automatically sent when clearing a level or reaching **Game Over** (if a nickname is present), and can also be saved manually or from the Game Over modal via **💾 Save Record**.
- **Local Fallback:** If the PHP endpoint is unreachable (e.g., offline testing), scores are cached locally in `localStorage` so the leaderboard remains functional.

---

## 7. Deployment & File Structure

- `orbit-mission.html` — Single-file client-side simulation, UI, and leaderboard client (HTML5 + Tailwind CSS CDN + Vanilla JavaScript).
- `orbit-mission.md` — Markdown project documentation linked from the application interface.
- `api/orbit-mission-api.php` — Lightweight PHP REST micro-endpoint managing SQLite initialization, optional password verification, score updates, and top-15 leaderboard queries.
- `api/data/orbit-mission.sqlite` — Auto-generated SQLite database storing pilot records (excluded from Git via `.gitignore` and protected via `api/data/.htaccess`).
- `LICENSE` — MIT License file.
- `README.md` — GitHub and OER repository overview.
- `CITATION.cff` — Academic/OER citation metadata.
- `.gitignore` — Git exclusion rules.
- `./favicon.png` — Shared website favicon and Apple Touch Icon.
- `orbit-mission-og.jpeg` — Social preview image (`1200×630`) referenced by Open Graph and Twitter Card tags.

---

*Developed by Fabrizio and Irene Pivari for Math Fest (`https://mathfest.it`) · Licensed under the MIT License.*

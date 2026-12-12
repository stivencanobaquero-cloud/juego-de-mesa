<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dados y Triqui — Arcade</title>
  <style>
    :root {
      --bg-0: #070b14;
      --bg-1: #0e1628;
      --card: rgba(17, 26, 46, 0.88);
      --card-2: rgba(24, 36, 62, 0.92);
      --border: rgba(148, 163, 184, 0.18);
      --border-strong: rgba(99, 102, 241, 0.45);
      --text: #f8fafc;
      --muted: #94a3b8;
      --accent: #6366f1;
      --accent-2: #06b6d4;
      --success: #10b981;
      --warning: #f59e0b;
      --danger: #f43f5e;
      --x-color: #38bdf8;
      --o-color: #fb7185;
      --shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
      --radius-lg: 22px;
      --radius-md: 16px;
      --radius-sm: 12px;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      min-height: 100vh;
      font-family: "Inter", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      color: var(--text);
      background:
        radial-gradient(circle at 15% 10%, rgba(99, 102, 241, 0.22), transparent 42%),
        radial-gradient(circle at 85% 15%, rgba(6, 182, 212, 0.18), transparent 40%),
        radial-gradient(circle at 50% 100%, rgba(244, 63, 94, 0.12), transparent 50%),
        linear-gradient(160deg, var(--bg-0), var(--bg-1));
      padding: 24px 16px 48px;
    }

    .app {
      max-width: 1040px;
      margin: 0 auto;
    }

    /* Encabezado */
    .topbar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: var(--radius-lg);
      padding: 18px 22px;
      box-shadow: var(--shadow);
      backdrop-filter: blur(14px);
      margin-bottom: 22px;
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 14px;
    }

    .brand-badge {
      width: 48px;
      height: 48px;
      border-radius: 15px;
      display: grid;
      place-items: center;
      font-size: 1.45rem;
      font-weight: 800;
      background: linear-gradient(135deg, var(--accent), var(--accent-2));
      box-shadow: 0 10px 24px rgba(99, 102, 241, 0.35);
    }

    .brand h1 {
      font-size: 1.35rem;
      font-weight: 800;
      letter-spacing: -0.02em;
    }

    .brand p {
      font-size: 0.85rem;
      color: var(--muted);
      margin-top: 2px;
    }

    .nav-tabs {
      display: flex;
      gap: 10px;
      background: rgba(7, 11, 20, 0.65);
      padding: 6px;
      border-radius: 15px;
      border: 1px solid var(--border);
    }

    .tab-btn {
      border: none;
      background: transparent;
      color: var(--muted);
      font-weight: 700;
      font-size: 0.92rem;
      padding: 10px 18px;
      border-radius: 11px;
      cursor: pointer;
      transition: all 0.2s ease;
    }

    .tab-btn:hover {
      color: var(--text);
    }

    .tab-btn.active {
      color: #fff;
      background: linear-gradient(135deg, var(--accent), #4f46e5);
      box-shadow: 0 6px 18px rgba(99, 102, 241, 0.4);
    }

    /* Secciones */
    .game-section {
      display: none;
      animation: fadeIn 0.25s ease;
    }

    .game-section.active {
      display: block;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(6px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .panel {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: var(--radius-lg);
      padding: 24px;
      box-shadow: var(--shadow);
      backdrop-filter: blur(14px);
    }

    .panel-header {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      margin-bottom: 20px;
      padding-bottom: 16px;
      border-bottom: 1px solid var(--border);
    }

    .panel-title {
      font-size: 1.2rem;
      font-weight: 800;
    }

    .controls-row {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      align-items: center;
    }

    select, .btn {
      font-family: inherit;
      font-size: 0.9rem;
      font-weight: 700;
      border-radius: var(--radius-sm);
      transition: all 0.18s ease;
    }

    select {
      background: var(--card-2);
      color: var(--text);
      border: 1px solid var(--border);
      padding: 9px 12px;
      cursor: pointer;
      outline: none;
    }

    select:focus {
      border-color: var(--accent-2);
    }

    .btn {
      border: 1px solid transparent;
      padding: 10px 16px;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }

    .btn:disabled {
      opacity: 0.45;
      cursor: not-allowed;
      transform: none !important;
    }

    .btn-primary {
      background: linear-gradient(135deg, var(--accent), var(--accent-2));
      color: #fff;
      box-shadow: 0 8px 22px rgba(6, 182, 212, 0.25);
    }

    .btn-primary:hover:not(:disabled) {
      transform: translateY(-1px);
      filter: brightness(1.08);
    }

    .btn-success {
      background: linear-gradient(135deg, #059669, var(--success));
      color: #fff;
    }

    .btn-success:hover:not(:disabled) {
      transform: translateY(-1px);
      filter: brightness(1.06);
    }

    .btn-ghost {
      background: var(--card-2);
      color: var(--text);
      border-color: var(--border);
    }

    .btn-ghost:hover:not(:disabled) {
      border-color: var(--border-strong);
      background: rgba(99, 102, 241, 0.14);
    }

    /* Marcador de Dados */
    .scoreboard {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 14px;
      margin-bottom: 20px;
    }

    .score-card {
      background: var(--card-2);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 16px;
      position: relative;
      overflow: hidden;
    }

    .score-card.active-turn {
      border-color: var(--accent-2);
      box-shadow: 0 0 0 1px rgba(6, 182, 212, 0.35), 0 12px 26px rgba(6, 182, 212, 0.14);
    }

    .score-label {
      font-size: 0.8rem;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: var(--muted);
      font-weight: 700;
    }

    .score-value {
      font-size: 2rem;
      font-weight: 900;
      margin-top: 4px;
      line-height: 1.1;
    }

    .score-sub {
      font-size: 0.8rem;
      color: var(--muted);
      margin-top: 6px;
    }

    /* Banner de estado */
    .status-banner {
      background: rgba(99, 102, 241, 0.12);
      border: 1px solid rgba(99, 102, 241, 0.35);
      border-radius: var(--radius-md);
      padding: 13px 16px;
      font-size: 0.94rem;
      font-weight: 600;
      margin-bottom: 22px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }

    .status-banner.ia-turn {
      background: rgba(6, 182, 212, 0.12);
      border-color: rgba(6, 182, 212, 0.38);
    }

    /* Dados */
    .dice-arena {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 20px;
      padding: 24px 16px;
      background: rgba(7, 11, 20, 0.55);
      border: 1px solid var(--border);
      border-radius: var(--radius-lg);
      margin-bottom: 20px;
    }

    .dice-pair {
      display: flex;
      gap: 24px;
      justify-content: center;
      flex-wrap: wrap;
    }

    .die {
      width: 102px;
      height: 102px;
      border-radius: 22px;
      background: linear-gradient(145deg, #ffffff, #e2e8f0);
      color: #0f172a;
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      grid-template-rows: repeat(3, 1fr);
      padding: 14px;
      box-shadow:
        0 14px 28px rgba(0, 0, 0, 0.45),
        inset 0 2px 3px rgba(255, 255, 255, 0.9);
      transition: transform 0.2s ease;
    }

    .die.rolling {
      animation: diceShake 0.42s ease;
    }

    @keyframes diceShake {
      0% { transform: rotate(0deg) scale(1); }
      25% { transform: rotate(-12deg) scale(1.06); }
      50% { transform: rotate(10deg) scale(0.96); }
      75% { transform: rotate(-7deg) scale(1.04); }
      100% { transform: rotate(0deg) scale(1); }
    }

    .pip {
      width: 16px;
      height: 16px;
      border-radius: 50%;
      background: #0f172a;
      align-self: center;
      justify-self: center;
      opacity: 0;
      transform: scale(0.4);
      transition: all 0.15s ease;
    }

    .pip.on {
      opacity: 1;
      transform: scale(1);
    }

    .pip.crimson {
      background: #e11d48;
      box-shadow: 0 0 8px rgba(225, 29, 72, 0.35);
    }

    .dice-actions {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      justify-content: center;
    }

    .rules-box {
      background: var(--card-2);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 16px 18px;
      font-size: 0.87rem;
      color: var(--muted);
      line-height: 1.55;
    }

    .rules-box strong {
      color: var(--text);
    }

    /* Triqui */
    .triqui-layout {
      display: grid;
      grid-template-columns: 1fr 310px;
      gap: 24px;
      align-items: start;
    }

    .board-frame {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      background: rgba(7, 11, 20, 0.55);
      border: 1px solid var(--border);
      border-radius: var(--radius-lg);
      padding: 26px 16px;
    }

    .triqui-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(84px, 112px));
      grid-template-rows: repeat(3, minmax(84px, 112px));
      gap: 12px;
    }

    /* Centrado estricto de X y O */
    .cell {
      width: 100%;
      height: 100%;
      aspect-ratio: 1 / 1;
      display: grid;
      place-items: center;
      background: linear-gradient(145deg, rgba(30, 41, 69, 0.92), rgba(15, 23, 42, 0.96));
      border: 1.5px solid rgba(148, 163, 184, 0.24);
      border-radius: 18px;
      cursor: pointer;
      padding: 0;
      position: relative;
      transition: transform 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
    }

    .cell:hover:not(:disabled) {
      transform: translateY(-2px);
      border-color: var(--accent-2);
      box-shadow: 0 10px 22px rgba(6, 182, 212, 0.18);
    }

    .cell:disabled {
      cursor: default;
    }

    .cell.win-cell {
      border-color: var(--success);
      background: linear-gradient(145deg, rgba(16, 185, 129, 0.24), rgba(15, 23, 42, 0.96));
      box-shadow: 0 0 24px rgba(16, 185, 129, 0.28);
    }

    .glyph {
      width: 56%;
      height: 56%;
      display: block;
      margin: auto;
      overflow: visible;
      animation: popIn 0.2s cubic-bezier(0.22, 1, 0.36, 1);
    }

    @keyframes popIn {
      0% { transform: scale(0.45); opacity: 0; }
      100% { transform: scale(1); opacity: 1; }
    }

    .triqui-side {
      display: flex;
      flex-direction: column;
      gap: 14px;
    }

    .mini-card {
      background: var(--card-2);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 16px;
    }

    .mini-card h3 {
      font-size: 0.95rem;
      font-weight: 800;
      margin-bottom: 10px;
    }

    .stats-3 {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 8px;
      text-align: center;
    }

    .stat-box {
      background: rgba(7, 11, 20, 0.55);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 10px 6px;
    }

    .stat-num {
      font-size: 1.35rem;
      font-weight: 900;
    }

    .stat-lbl {
      font-size: 0.75rem;
      color: var(--muted);
      margin-top: 2px;
    }

    @media (max-width: 820px) {
      .triqui-layout {
        grid-template-columns: 1fr;
      }
      .scoreboard {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 460px) {
      .triqui-grid {
        grid-template-columns: repeat(3, 82px);
        grid-template-rows: repeat(3, 82px);
        gap: 10px;
      }
      .die {
        width: 88px;
        height: 88px;
        padding: 12px;
      }
    }
  </style>
</head>
<body>
  <div class="app">
    <header class="topbar">
      <div class="brand">
        <div class="brand-badge">🎲</div>
        <div>
          <h1>Dados y Triqui</h1>
          <p>Modo Arcade · Juega contra la IA</p>
        </div>
      </div>

      <nav class="nav-tabs" aria-label="Selector de juego">
        <button id="tab-dados" class="tab-btn active" type="button">Dados</button>
        <button id="tab-triqui" class="tab-btn" type="button">Triqui</button>
      </nav>
    </header>

    <!-- SECCIÓN DADOS -->
    <section id="section-dados" class="game-section active">
      <div class="panel">
        <div class="panel-header">
          <div class="panel-title">Dados</div>
          <div class="controls-row">
            <label for="dados-mode" class="sr-only">Modo de juego</label>
            <select id="dados-mode">
              <option value="tactico">Modo Táctico (Racha + Riesgo)</option>
              <option value="clasico">Modo Clásico</option>
            </select>

            <select id="dados-goal">
              <option value="50">Meta: 50 pts</option>
              <option value="100" selected>Meta: 100 pts</option>
              <option value="150">Meta: 150 pts</option>
            </select>

            <select id="dados-starter">
              <option value="human">Empieza: Tú</option>
              <option value="ia">Empieza: IA</option>
            </select>

            <button id="dados-reset" class="btn btn-ghost" type="button">Reiniciar</button>
          </div>
        </div>

        <div class="scoreboard">
          <div id="card-human" class="score-card active-turn">
            <div class="score-label">Tú</div>
            <div id="score-human" class="score-value">0</div>
            <div id="sub-human" class="score-sub">Puntos acumulados</div>
          </div>

          <div class="score-card">
            <div class="score-label">Bolsa del turno</div>
            <div id="turn-pot" class="score-value">0</div>
            <div id="streak-info" class="score-sub">Racha: 0</div>
          </div>

          <div id="card-ia" class="score-card">
            <div class="score-label">IA</div>
            <div id="score-ia" class="score-value">0</div>
            <div id="sub-ia" class="score-sub">Puntos acumulados</div>
          </div>
        </div>

        <div id="dados-status" class="status-banner">
          <span id="dados-status-text">Tu turno: lanza los dados para empezar.</span>
          <span id="dados-goal-badge">Meta: 100</span>
        </div>

        <div class="dice-arena">
          <div class="dice-pair">
            <div id="die-1" class="die" aria-label="Dado 1"></div>
            <div id="die-2" class="die" aria-label="Dado 2"></div>
          </div>

          <div class="dice-actions">
            <button id="btn-roll" class="btn btn-primary" type="button">Lanzar dados</button>
            <button id="btn-bank" class="btn btn-success" type="button" disabled>Plantarse y sumar</button>
          </div>
        </div>

        <div class="rules-box">
          <strong>Cómo se juega:</strong>
          En <strong>Modo Táctico</strong>, cada lanzamiento suma a la bolsa del turno; sacar <strong>dobles</strong> suma <strong>+10 extra</strong> y mantiene la racha, pero sacar <strong>doble 1 (1 y 1)</strong> provoca pifia y borra la bolsa del turno. Puedes <strong>Plantarse</strong> para guardar tus puntos o seguir arriesgando. Cuando te plantas o pierdes la bolsa, el turno pasa automáticamente a la <strong>IA</strong>. En <strong>Modo Clásico</strong>, cada lanzamiento suma directo y pasa el turno al terminar la jugada.
        </div>
      </div>
    </section>

    <!-- SECCIÓN TRIQUI -->
    <section id="section-triqui" class="game-section">
      <div class="panel">
        <div class="panel-header">
          <div class="panel-title">Triqui</div>
          <div class="controls-row">
            <select id="triqui-diff">
              <option value="smart">IA Estratégica</option>
              <option value="casual">IA Casual</option>
            </select>

            <select id="triqui-starter">
              <option value="human">Empieza: Tú (X)</option>
              <option value="ia">Empieza: IA (O)</option>
            </select>

            <button id="triqui-reset" class="btn btn-ghost" type="button">Nueva partida</button>
          </div>
        </div>

        <div class="triqui-layout">
          <div class="board-frame">
            <div id="triqui-status" class="status-banner" style="width: 100%; max-width: 360px;">
              <span id="triqui-status-text">Tu turno (X)</span>
            </div>

            <div id="triqui-grid" class="triqui-grid" role="grid" aria-label="Tablero de Triqui"></div>
          </div>

          <aside class="triqui-side">
            <div class="mini-card">
              <h3>Marcador</h3>
              <div class="stats-3">
                <div class="stat-box">
                  <div id="t-wins" class="stat-num" style="color: var(--x-color);">0</div>
                  <div class="stat-lbl">Tú</div>
                </div>
                <div class="stat-box">
                  <div id="t-draws" class="stat-num" style="color: var(--warning);">0</div>
                  <div class="stat-lbl">Empates</div>
                </div>
                <div class="stat-box">
                  <div id="t-losses" class="stat-num" style="color: var(--o-color);">0</div>
                  <div class="stat-lbl">IA</div>
                </div>
              </div>
            </div>

            <div class="mini-card">
              <h3>Símbolos</h3>
              <p style="font-size: 0.88rem; color: var(--muted); line-height: 1.55;">
                Tú juegas con <strong style="color: var(--x-color);">X</strong> y la <strong style="color: var(--o-color);">IA</strong> juega con <strong style="color: var(--o-color);">O</strong>. Completa 3 en línea en horizontal, vertical o diagonal para ganar.
              </p>
            </div>
          </aside>
        </div>
      </div>
    </section>
  </div>

  <script>
    /* =========================
       NAVEGACIÓN ENTRE JUEGOS
       ========================= */
    const tabDados = document.getElementById("tab-dados");
    const tabTriqui = document.getElementById("tab-triqui");
    const secDados = document.getElementById("section-dados");
    const secTriqui = document.getElementById("section-triqui");

    function switchTab(target) {
      const isDados = target === "dados";
      tabDados.classList.toggle("active", isDados);
      tabTriqui.classList.toggle("active", !isDados);
      secDados.classList.toggle("active", isDados);
      secTriqui.classList.toggle("active", !isDados);
    }

    tabDados.addEventListener("click", () => switchTab("dados"));
    tabTriqui.addEventListener("click", () => switchTab("triqui"));

    /* =========================
       JUEGO DE DADOS
       ========================= */
    const PIP_POSITIONS = {
      1: [4],
      2: [0, 8],
      3: [0, 4, 8],
      4: [0, 2, 6, 8],
      5: [0, 2, 4, 6, 8],
      6: [0, 2, 3, 5, 6, 8]
    };

    const die1El = document.getElementById("die-1");
    const die2El = document.getElementById("die-2");
    const modeSelect = document.getElementById("dados-mode");
    const goalSelect = document.getElementById("dados-goal");
    const starterSelect = document.getElementById("dados-starter");
    const resetDadosBtn = document.getElementById("dados-reset");
    const rollBtn = document.getElementById("btn-roll");
    const bankBtn = document.getElementById("btn-bank");

    const scoreHumanEl = document.getElementById("score-human");
    const scoreIaEl = document.getElementById("score-ia");
    const turnPotEl = document.getElementById("turn-pot");
    const streakInfoEl = document.getElementById("streak-info");
    const statusTextEl = document.getElementById("dados-status-text");
    const goalBadgeEl = document.getElementById("dados-goal-badge");
    const statusBannerEl = document.getElementById("dados-status");
    const cardHumanEl = document.getElementById("card-human");
    const cardIaEl = document.getElementById("card-ia");

    function buildDiceDOM() {
      [die1El, die2El].forEach((die) => {
        die.innerHTML = "";
        for (let i = 0; i < 9; i++) {
          const pip = document.createElement("span");
          pip.className = "pip";
          die.appendChild(pip);
        }
      });
    }

    function renderDie(dieEl, value, animate = true) {
      const pips = dieEl.querySelectorAll(".pip");
      const active = PIP_POSITIONS[value] || PIP_POSITIONS[1];
      pips.forEach((pip, idx) => {
        pip.classList.toggle("on", active.includes(idx));
        pip.classList.toggle("crimson", value === 1 && active.includes(idx));
      });
      if (animate) {
        dieEl.classList.remove("rolling");
        void dieEl.offsetWidth;
        dieEl.classList.add("rolling");
      }
    }

    let dadosState = {
      scoreHuman: 0,
      scoreIa: 0,
      pot: 0,
      streak: 0,
      turn: "human", // "human" | "ia"
      busy: false,
      gameOver: false,
      timerId: null
    };

    function clearDadosTimer() {
      if (dadosState.timerId) {
        clearTimeout(dadosState.timerId);
        dadosState.timerId = null;
      }
    }

    function getGoal() {
      return parseInt(goalSelect.value, 10) || 100;
    }

    function isTactico() {
      return modeSelect.value === "tactico";
    }

    function updateDadosUI(message) {
      const goal = getGoal();
      scoreHumanEl.textContent = dadosState.scoreHuman;
      scoreIaEl.textContent = dadosState.scoreIa;
      turnPotEl.textContent = dadosState.pot;
      streakInfoEl.textContent = isTactico()
        ? `Racha: ${dadosState.streak}`
        : "Modo clásico";
      goalBadgeEl.textContent = `Meta: ${goal}`;

      cardHumanEl.classList.toggle("active-turn", dadosState.turn === "human" && !dadosState.gameOver);
      cardIaEl.classList.toggle("active-turn", dadosState.turn === "ia" && !dadosState.gameOver);
      statusBannerEl.classList.toggle("ia-turn", dadosState.turn === "ia" && !dadosState.gameOver);

      if (message) {
        statusTextEl.textContent = message;
      }

      const canHumanAct = !dadosState.gameOver && !dadosState.busy && dadosState.turn === "human";
      rollBtn.disabled = !canHumanAct;
      bankBtn.disabled = !canHumanAct || !isTactico() || dadosState.pot <= 0;
      bankBtn.style.display = isTactico() ? "inline-flex" : "none";
    }

    function checkDadosWinner() {
      const goal = getGoal();
      if (dadosState.scoreHuman >= goal) {
        dadosState.gameOver = true;
        dadosState.busy = false;
        updateDadosUI(`¡Ganaste! Alcanzaste ${dadosState.scoreHuman} puntos.`);
        return true;
      }
      if (dadosState.scoreIa >= goal) {
        dadosState.gameOver = true;
        dadosState.busy = false;
        updateDadosUI(`La IA ganó con ${dadosState.scoreIa} puntos.`);
        return true;
      }
      return false;
    }

    function startIaTurn() {
      if (dadosState.gameOver) return;
      dadosState.turn = "ia";
      dadosState.pot = 0;
      dadosState.streak = 0;
      dadosState.busy = true;
      updateDadosUI("Turno de la IA...");

      function iaStep(rollsDone) {
        if (dadosState.gameOver) return;

        const d1 = Math.floor(Math.random() * 6) + 1;
        const d2 = Math.floor(Math.random() * 6) + 1;
        renderDie(die1El, d1, true);
        renderDie(die2El, d2, true);

        if (!isTactico()) {
          dadosState.scoreIa += d1 + d2;
          updateDadosUI(`La IA sacó ${d1} y ${d2} (+${d1 + d2} pts).`);
          if (checkDadosWinner()) return;

          dadosState.timerId = setTimeout(() => {
            dadosState.turn = "human";
            dadosState.busy = false;
            updateDadosUI("Tu turno: lanza los dados.");
          }, 850);
          return;
        }

        // Modo Táctico para la IA
        if (d1 === 1 && d2 === 1) {
          dadosState.pot = 0;
          dadosState.streak = 0;
          updateDadosUI("¡Pifia de la IA! Sacó 1 y 1 y perdió la bolsa del turno.");
          dadosState.timerId = setTimeout(() => {
            dadosState.turn = "human";
            dadosState.busy = false;
            updateDadosUI("Tu turno: lanza los dados.");
          }, 950);
          return;
        }

        const isDouble = d1 === d2;
        const bonus = isDouble ? 10 : 0;
        dadosState.streak = isDouble ? dadosState.streak + 1 : 0;
        dadosState.pot += d1 + d2 + bonus;

        const projectedTotal = dadosState.scoreIa + dadosState.pot;
        const shouldBank =
          projectedTotal >= getGoal() ||
          rollsDone >= 2 ||
          (dadosState.pot >= 18 && rollsDone >= 1);

        if (shouldBank) {
          dadosState.scoreIa += dadosState.pot;
          const gained = dadosState.pot;
          dadosState.pot = 0;
          updateDadosUI(`La IA sacó ${d1} y ${d2} y sumó ${gained} pts.`);
          if (checkDadosWinner()) return;

          dadosState.timerId = setTimeout(() => {
            dadosState.turn = "human";
            dadosState.busy = false;
            updateDadosUI("Tu turno: lanza los dados.");
          }, 900);
        } else {
          updateDadosUI(
            `La IA sacó ${d1} y ${d2}${isDouble ? " (doble +10)" : ""} · Bolsa: ${dadosState.pot}`
          );
          dadosState.timerId = setTimeout(() => {
            iaStep(rollsDone + 1);
          }, 850);
        }
      }

      dadosState.timerId = setTimeout(() => {
        iaStep(0);
      }, 650);
    }

    function handleHumanRoll() {
      if (dadosState.gameOver || dadosState.busy || dadosState.turn !== "human") return;

      const d1 = Math.floor(Math.random() * 6) + 1;
      const d2 = Math.floor(Math.random() * 6) + 1;
      renderDie(die1El, d1, true);
      renderDie(die2El, d2, true);

      if (!isTactico()) {
        dadosState.scoreHuman += d1 + d2;
        updateDadosUI(`Sacaste ${d1} y ${d2} (+${d1 + d2} pts). Turno de la IA...`);
        if (checkDadosWinner()) return;

        dadosState.busy = true;
        dadosState.timerId = setTimeout(() => {
          startIaTurn();
        }, 750);
        return;
      }

      // Modo Táctico
      if (d1 === 1 && d2 === 1) {
        dadosState.pot = 0;
        dadosState.streak = 0;
        dadosState.busy = true;
        updateDadosUI("¡Pifia! Sacaste 1 y 1 y perdiste la bolsa. Turno de la IA...");
        dadosState.timerId = setTimeout(() => {
          startIaTurn();
        }, 900);
        return;
      }

      const isDouble = d1 === d2;
      const bonus = isDouble ? 10 : 0;
      dadosState.streak = isDouble ? dadosState.streak + 1 : 0;
      dadosState.pot += d1 + d2 + bonus;

      updateDadosUI(
        `Sacaste ${d1} y ${d2}${isDouble ? " (¡Doble! +10 extra)" : ""} · Bolsa: ${dadosState.pot}`
      );
    }

    function handleHumanBank() {
      if (dadosState.gameOver || dadosState.busy || dadosState.turn !== "human" || !isTactico()) return;
      if (dadosState.pot <= 0) return;

      const banked = dadosState.pot;
      dadosState.scoreHuman += banked;
      dadosState.pot = 0;
      dadosState.streak = 0;
      updateDadosUI(`Aseguraste +${banked} pts. Turno de la IA...`);

      if (checkDadosWinner()) return;

      dadosState.busy = true;
      dadosState.timerId = setTimeout(() => {
        startIaTurn();
      }, 650);
    }

    function resetDados() {
      clearDadosTimer();
      const starter = starterSelect.value;
      dadosState = {
        scoreHuman: 0,
        scoreIa: 0,
        pot: 0,
        streak: 0,
        turn: starter,
        busy: false,
        gameOver: false,
        timerId: null
      };
      renderDie(die1El, 6, false);
      renderDie(die2El, 6, false);

      if (starter === "ia") {
        updateDadosUI("La IA empieza la partida...");
        dadosState.busy = true;
        dadosState.timerId = setTimeout(() => {
          startIaTurn();
        }, 550);
      } else {
        updateDadosUI("Tu turno: lanza los dados para empezar.");
      }
    }

    rollBtn.addEventListener("click", handleHumanRoll);
    bankBtn.addEventListener("click", handleHumanBank);
    resetDadosBtn.addEventListener("click", resetDados);
    modeSelect.addEventListener("change", resetDados);
    goalSelect.addEventListener("change", resetDados);
    starterSelect.addEventListener("change", resetDados);

    buildDiceDOM();
    resetDados();

    /* =========================
       JUEGO DE TRIQUI
       ========================= */
    const WIN_LINES = [
      [0, 1, 2],
      [3, 4, 5],
      [6, 7, 8],
      [0, 3, 6],
      [1, 4, 7],
      [2, 5, 8],
      [0, 4, 8],
      [2, 4, 6]
    ];

    const triquiGridEl = document.getElementById("triqui-grid");
    const triquiStatusTextEl = document.getElementById("triqui-status-text");
    const triquiDiffEl = document.getElementById("triqui-diff");
    const triquiStarterEl = document.getElementById("triqui-starter");
    const triquiResetBtn = document.getElementById("triqui-reset");

    const tWinsEl = document.getElementById("t-wins");
    const tDrawsEl = document.getElementById("t-draws");
    const tLossesEl = document.getElementById("t-losses");

    let triquiState = {
      board: Array(9).fill(null),
      turn: "X", // "X" = Tú, "O" = IA
      over: false,
      locked: false,
      winLine: [],
      wins: 0,
      draws: 0,
      losses: 0,
      timerId: null
    };

    function createGlyphSVG(mark) {
      if (mark === "X") {
        return `
          <svg class="glyph" viewBox="0 0 100 100" aria-hidden="true">
            <line x1="22" y1="22" x2="78" y2="78"
              stroke="#38bdf8" stroke-width="13" stroke-linecap="round" />
            <line x1="78" y1="22" x2="22" y2="78"
              stroke="#38bdf8" stroke-width="13" stroke-linecap="round" />
          </svg>
        `;
      }
      return `
        <svg class="glyph" viewBox="0 0 100 100" aria-hidden="true">
          <circle cx="50" cy="50" r="29" fill="none"
            stroke="#fb7185" stroke-width="13" stroke-linecap="round" />
        </svg>
      `;
    }

    function renderTriqui() {
      triquiGridEl.innerHTML = "";
      triquiState.board.forEach((val, idx) => {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "cell";
        if (triquiState.winLine.includes(idx)) {
          btn.classList.add("win-cell");
        }
        btn.disabled = Boolean(val) || triquiState.over || triquiState.locked || triquiState.turn !== "X";
        btn.setAttribute("aria-label", `Casilla ${idx + 1}${val ? `, ocupada por ${val}` : ", vacía"}`);
        if (val) {
          btn.innerHTML = createGlyphSVG(val);
        }
        btn.addEventListener("click", () => handleTriquiMove(idx, "X"));
        triquiGridEl.appendChild(btn);
      });

      tWinsEl.textContent = triquiState.wins;
      tDrawsEl.textContent = triquiState.draws;
      tLossesEl.textContent = triquiState.losses;
    }

    function evaluateBoard(board) {
      for (const line of WIN_LINES) {
        const [a, b, c] = line;
        if (board[a] && board[a] === board[b] && board[a] === board[c]) {
          return { winner: board[a], line };
        }
      }
      if (board.every(Boolean)) {
        return { winner: "draw", line: [] };
      }
      return null;
    }

    function minimax(board, isMaximizing, depth) {
      const res = evaluateBoard(board);
      if (res) {
        if (res.winner === "O") return 10 - depth;
        if (res.winner === "X") return depth - 10;
        return 0;
      }

      if (isMaximizing) {
        let best = -Infinity;
        for (let i = 0; i < 9; i++) {
          if (!board[i]) {
            board[i] = "O";
            best = Math.max(best, minimax(board, false, depth + 1));
            board[i] = null;
          }
        }
        return best;
      } else {
        let best = Infinity;
        for (let i = 0; i < 9; i++) {
          if (!board[i]) {
            board[i] = "X";
            best = Math.min(best, minimax(board, true, depth + 1));
            board[i] = null;
          }
        }
        return best;
      }
    }

    function pickIaMove(board) {
      const empty = board
        .map((val, idx) => (val === null ? idx : null))
        .filter((idx) => idx !== null);

      if (empty.length === 0) return -1;

      if (triquiDiffEl.value === "casual" && Math.random() < 0.45) {
        return empty[Math.floor(Math.random() * empty.length)];
      }

      if (empty.length === 9) {
        const corners = [0, 2, 4, 6, 8];
        return corners[Math.floor(Math.random() * corners.length)];
      }

      let bestScore = -Infinity;
      let bestMove = empty[0];
      for (const idx of empty) {
        board[idx] = "O";
        const score = minimax(board, false, 0);
        board[idx] = null;
        if (score > bestScore) {
          bestScore = score;
          bestMove = idx;
        }
      }
      return bestMove;
    }

    function scheduleIaTriqui() {
      if (triquiState.over) return;
      triquiState.turn = "O";
      triquiState.locked = true;
      triquiStatusTextEl.textContent = "Turno de la IA (O)...";
      renderTriqui();

      triquiState.timerId = setTimeout(() => {
        if (triquiState.over) return;
        const move = pickIaMove([...triquiState.board]);
        if (move !== -1) {
          handleTriquiMove(move, "O");
        }
      }, 420);
    }

    function handleTriquiMove(idx, player) {
      if (triquiState.over || triquiState.board[idx] !== null) return;

      triquiState.board[idx] = player;
      const outcome = evaluateBoard(triquiState.board);

      if (outcome) {
        triquiState.over = true;
        triquiState.locked = false;
        triquiState.winLine = outcome.line;

        if (outcome.winner === "X") {
          triquiState.wins += 1;
          triquiStatusTextEl.textContent = "¡Ganaste esta ronda!";
        } else if (outcome.winner === "O") {
          triquiState.losses += 1;
          triquiStatusTextEl.textContent = "La IA ganó esta ronda.";
        } else {
          triquiState.draws += 1;
          triquiStatusTextEl.textContent = "Empate en el tablero.";
        }
        renderTriqui();
        return;
      }

      if (player === "X") {
        scheduleIaTriqui();
      } else {
        triquiState.turn = "X";
        triquiState.locked = false;
        triquiStatusTextEl.textContent = "Tu turno (X)";
        renderTriqui();
      }
    }

    function resetTriqui() {
      if (triquiState.timerId) {
        clearTimeout(triquiState.timerId);
        triquiState.timerId = null;
      }
      const iaStarts = triquiStarterEl.value === "ia";
      triquiState.board = Array(9).fill(null);
      triquiState.over = false;
      triquiState.winLine = [];
      triquiState.turn = iaStarts ? "O" : "X";
      triquiState.locked = iaStarts;

      if (iaStarts) {
        triquiStatusTextEl.textContent = "La IA empieza (O)...";
        renderTriqui();
        triquiState.timerId = setTimeout(() => {
          const move = pickIaMove([...triquiState.board]);
          if (move !== -1) handleTriquiMove(move, "O");
        }, 420);
      } else {
        triquiStatusTextEl.textContent = "Tu turno (X)";
        renderTriqui();
      }
    }

    triquiResetBtn.addEventListener("click", resetTriqui);
    triquiStarterEl.addEventListener("change", resetTriqui);
    triquiDiffEl.addEventListener("change", resetTriqui);

    resetTriqui();
  </script>
</body>
</html>
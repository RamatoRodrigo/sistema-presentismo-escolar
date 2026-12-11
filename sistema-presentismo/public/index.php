<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7fb">
    <title>Presentismo escolar</title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="#" data-view-link="risk" aria-label="Presentismo, inicio">
                <span class="brand-mark">P</span>
                <span><strong>Presentismo</strong><small>Gestión escolar</small></span>
            </a>
            <span class="nav-caption">GESTIÓN</span>
            <nav aria-label="Navegación principal">
                <button class="nav-link active" data-view-link="risk"><span class="nav-icon">◈</span> Panel de riesgo</button>
                <button class="nav-link" data-view-link="students"><span class="nav-icon">▤</span> Alumnos</button>
                <button class="nav-link" data-view-link="settings"><span class="nav-icon">⚙</span> Configuración</button>
            </nav>
            <div class="sidebar-bottom">
                <div class="sidebar-note"><span class="status-dot"></span> Sistema local</div>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div>
                    <p class="eyebrow">ADMINISTRACIÓN ESCOLAR</p>
                    <h1 id="page-title">Panel de riesgo</h1>
                </div>
                <div class="topbar-date" id="today"></div>
            </header>

            <div id="notice" class="notice hidden" role="alert"></div>

            <section id="risk-view" class="view">
                <div class="intro-row">
                    <div>
                        <h2>Seguimiento de inasistencias</h2>
                        <p>Identificá a tiempo a los alumnos que se acercan al límite.</p>
                    </div>
                    <button class="button button-light" id="refresh-dashboard" type="button"><span aria-hidden="true">↻</span> Actualizar</button>
                </div>
                <div class="stat-grid">
                    <article class="stat-card"><span class="stat-label">Alumnos activos</span><strong id="active-count">—</strong><span class="stat-foot">En seguimiento</span></article>
                    <article class="stat-card stat-warning"><span class="stat-label">Atención</span><strong id="medium-count">—</strong><span class="stat-foot">Desde el primer umbral</span></article>
                    <article class="stat-card stat-danger"><span class="stat-label">Riesgo alto</span><strong id="high-count">—</strong><span class="stat-foot">Próximos o sobre el límite</span></article>
                    <article class="stat-card stat-limit"><span class="stat-label">Límite configurado</span><strong id="max-absences">—</strong><span class="stat-foot">Inasistencias computables</span></article>
                </div>

                <section class="panel">
                    <div class="panel-heading">
                        <div><h2>Alumnos en seguimiento</h2><p>Los alumnos dados de baja no aparecen en este panel.</p></div>
                        <label class="search-box"><span aria-hidden="true">⌕</span><input id="risk-search" type="search" placeholder="Buscar alumno o curso" autocomplete="off"></label>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr>
                                <th><button class="sort-button" data-sort="apellido">Alumno <span>↕</span></button></th>
                                <th><button class="sort-button" data-sort="curso">Curso <span>↕</span></button></th>
                                <th>Turno</th>
                                <th><button class="sort-button" data-sort="total">Inasistencias <span>↕</span></button></th>
                                <th>Justificadas</th>
                                <th>Nivel de riesgo</th>
                                <th></th>
                            </tr></thead>
                            <tbody id="risk-table"><tr><td colspan="7" class="empty-cell">Cargando datos…</td></tr></tbody>
                        </table>
                    </div>
                    <div class="table-footer" id="risk-footer"></div>
                </section>
            </section>

            <section id="students-view" class="view hidden">
                <div class="intro-row">
                    <div><h2>Listado de alumnos</h2><p>Consultá el estado y el acumulado de asistencia de cada estudiante.</p></div>
                </div>
                <section class="panel">
                    <div class="panel-heading">
                        <div><h2>Alumnos de la institución</h2><p>Incluye alumnos activos y dados de baja.</p></div>
                        <label class="search-box"><span aria-hidden="true">⌕</span><input id="students-search" type="search" placeholder="Buscar por nombre, DNI o curso" autocomplete="off"></label>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr>
                                <th><button class="sort-button" data-sort="apellido">Alumno <span>↕</span></button></th>
                                <th>DNI</th>
                                <th><button class="sort-button" data-sort="curso">Curso <span>↕</span></button></th>
                                <th>Turno</th>
                                <th><button class="sort-button" data-sort="total">Inasistencias <span>↕</span></button></th>
                                <th>Estado</th>
                                <th></th>
                            </tr></thead>
                            <tbody id="students-table"><tr><td colspan="7" class="empty-cell">Cargando datos…</td></tr></tbody>
                        </table>
                    </div>
                    <div class="table-footer" id="students-footer"></div>
                </section>
            </section>

            <section id="settings-view" class="view hidden">
                <div class="intro-row">
                    <div><h2>Reglas de presentismo</h2><p>Los cambios se guardan en config/config.json y se aplican al recalcular.</p></div>
                </div>
                <form id="settings-form" class="settings-grid">
                    <section class="panel settings-panel">
                        <div class="panel-heading"><div><h2>Criterios de asistencia</h2><p>Valores de inasistencia según el registro.</p></div></div>
                        <div class="form-grid">
                            <label>Valor del estado presente<input type="number" step="0.05" min="0" max="10" name="presente" required></label>
                            <label>Valor de inasistencia en clase regular<input type="number" step="0.05" min="0" max="10" name="ausente" required></label>
                            <label>Multiplicador de Educación Física<input type="number" step="0.05" min="0" max="10" name="ed_fisica" required></label>
                            <label>Multiplicador de clase regular<input type="number" step="0.05" min="0" max="10" name="regular" required></label>
                            <label>Llegada tarde dentro de tolerancia<input type="number" step="0.05" min="0" max="10" name="tarde_tolerada" required></label>
                            <label>Llegada tarde excedida<input type="number" step="0.05" min="0" max="10" name="tarde_excedida" required></label>
                            <label>Retiro anticipado<input type="number" step="0.05" min="0" max="10" name="retiro" required></label>
                            <label>Minutos máximos de tardanza<input type="number" step="1" min="0" max="240" name="minutos_tarde" required></label>
                        </div>
                        <div class="justification-setting">
                            <label class="check-label"><input type="checkbox" name="sin_limite_justificaciones"> Sin límite de justificaciones</label>
                            <label class="limit-input">Límite de justificaciones<input type="number" step="1" min="0" max="10000" name="limite_justificaciones"></label>
                            <p>Al superar el límite, las justificaciones siguientes se computan como inasistencias.</p>
                        </div>
                    </section>
                    <section class="panel settings-panel">
                        <div class="panel-heading"><div><h2>Umbrales de riesgo</h2><p>Los porcentajes se aplican al límite máximo.</p></div></div>
                        <div class="form-grid">
                            <label>Límite máximo de inasistencias<input type="number" step="1" min="1" max="365" name="max_inasistencias" required></label>
                            <label>Primer nivel de riesgo (%)<input type="number" step="1" min="1" max="99" name="umbral_medio" required></label>
                            <label>Segundo nivel de riesgo (%)<input type="number" step="1" min="2" max="100" name="umbral_alto" required></label>
                        </div>
                        <div class="rule-note"><span class="risk-dot medium"></span> Atención <span class="risk-dot high"></span> Riesgo alto <small>Los valores de inasistencia se suman; los umbrales de riesgo se redondean hacia arriba.</small></div>
                        <div class="form-actions"><span id="settings-feedback" role="status"></span><button class="button button-primary" type="submit">Guardar configuración</button></div>
                    </section>
                </form>
            </section>

            <footer class="page-footer">Sistema de gestión del presentismo <span>•</span> Uso administrativo local</footer>
        </main>
    </div>

    <dialog id="student-dialog" class="student-dialog" aria-labelledby="student-name">
        <div class="dialog-header">
            <div><p class="eyebrow">FICHA DEL ALUMNO</p><h2 id="student-name">Detalle del alumno</h2></div>
            <button type="button" class="icon-button" id="close-dialog" aria-label="Cerrar">×</button>
        </div>
        <div id="student-details"></div>
    </dialog>
    <script src="assets/js/app.js" defer></script>
</body>
</html>

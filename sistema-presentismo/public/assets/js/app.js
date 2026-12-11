const state = {
    dashboard: [],
    students: [],
    config: null,
    sort: { risk: { key: "total", direction: "desc" }, students: { key: "apellido", direction: "asc" } },
};

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
const api = async (action, options = {}) => {
    const response = await fetch(`api.php?action=${encodeURIComponent(action)}${options.query || ""}`, {
        headers: options.body ? { "Content-Type": "application/json" } : {},
        method: options.body ? "POST" : "GET",
        body: options.body ? JSON.stringify(options.body) : undefined,
    });
    const result = await response.json();
    if (!response.ok) throw new Error(result.error || "No se pudo completar la solicitud.");
    return result;
};
const escapeHtml = (value) => String(value ?? "").replace(/[&<>"']/g, (character) => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
}[character]));
const formatNumber = (value) => Number(value).toLocaleString("es-AR", { maximumFractionDigits: 2 });
const displayName = (student) => `${student.apellido}, ${student.nombre}`;
const avatarText = (student) => `${student.nombre?.[0] || ""}${student.apellido?.[0] || ""}`.toUpperCase();
const showNotice = (message) => {
    const notice = $("#notice");
    notice.textContent = message;
    notice.classList.remove("hidden");
};
const clearNotice = () => $("#notice").classList.add("hidden");
const setPage = (view) => {
    const titles = { risk: "Panel de riesgo", students: "Alumnos", settings: "Configuración" };
    $$(".view").forEach((section) => section.classList.toggle("hidden", section.id !== `${view}-view`));
    $$("[data-view-link]").forEach((link) => link.classList.toggle("active", link.dataset.viewLink === view));
    $("#page-title").textContent = titles[view];
    clearNotice();
    if (view === "students" && !state.students.length) loadStudents();
    if (view === "settings" && !state.config?.attendance) loadSettings();
};

const riskBadge = (risk) => {
    const labels = { bajo: "En seguimiento", medio: "Atención", alto: "Riesgo alto" };
    const styles = { bajo: "low", medio: "medium", alto: "high" };
    return `<span class="badge ${styles[risk.nivel]}">${labels[risk.nivel]}</span>`;
};
const studentCell = (student) => `<span class="student-name"><span class="avatar">${escapeHtml(avatarText(student))}</span>${escapeHtml(displayName(student))}</span>`;
const sortRows = (rows, view) => {
    const { key, direction } = state.sort[view];
    return [...rows].sort((a, b) => {
        const first = key === "apellido" ? displayName(a) : a[key];
        const second = key === "apellido" ? displayName(b) : b[key];
        const comparison = typeof first === "number" && typeof second === "number"
            ? first - second
            : String(first ?? "").localeCompare(String(second ?? ""), "es", { sensitivity: "base" });
        return comparison * (direction === "asc" ? 1 : -1);
    });
};

function renderRisk() {
    const query = $("#risk-search").value.trim().toLocaleLowerCase("es");
    const rows = sortRows(state.dashboard.filter((student) =>
        `${displayName(student)} ${student.curso} ${student.turno}`.toLocaleLowerCase("es").includes(query)), "risk");
    $("#risk-table").innerHTML = rows.length ? rows.map((student) => `
        <tr>
            <td>${studentCell(student)}</td>
            <td>${escapeHtml(student.curso)}</td>
            <td>${escapeHtml(student.turno)}</td>
            <td><span class="absence-value">${formatNumber(student.total)}</span>${student.duplicados ? `<span class="duplicate-note" title="Registros duplicados excluidos">! ${student.duplicados}</span>` : ""}</td>
            <td>${formatNumber(student.justificadas)}</td>
            <td>${riskBadge(student.riesgo)}</td>
            <td><button class="mini-link" data-student-id="${student.id}">Ver ficha</button></td>
        </tr>`).join("") : '<tr><td colspan="7" class="empty-cell">No se encontraron alumnos con esos criterios.</td></tr>';
    $("#risk-footer").textContent = `${rows.length} alumno${rows.length === 1 ? "" : "s"} en seguimiento`;
    $("#active-count").textContent = state.dashboard.length.toLocaleString("es-AR");
    $("#medium-count").textContent = state.dashboard.filter((student) => student.riesgo.nivel === "medio").length.toLocaleString("es-AR");
    $("#high-count").textContent = state.dashboard.filter((student) => student.riesgo.nivel === "alto").length.toLocaleString("es-AR");
    $("#max-absences").textContent = state.dashboard[0]?.riesgo.maximo ?? state.config?.risk.max_absences ?? "—";
}

function renderStudents() {
    const query = $("#students-search").value.trim().toLocaleLowerCase("es");
    const rows = sortRows(state.students.filter((student) =>
        `${displayName(student)} ${student.dni} ${student.curso} ${student.turno}`.toLocaleLowerCase("es").includes(query)), "students");
    $("#students-table").innerHTML = rows.length ? rows.map((student) => `
        <tr>
            <td>${studentCell(student)}</td>
            <td>${escapeHtml(student.dni)}</td>
            <td>${escapeHtml(student.curso)}</td>
            <td>${escapeHtml(student.turno)}</td>
            <td><span class="absence-value">${formatNumber(student.total)}</span>${student.duplicados ? `<span class="duplicate-note" title="Registros duplicados excluidos">! ${student.duplicados}</span>` : ""}</td>
            <td>${student.activo ? riskBadge(student.riesgo) : '<span class="badge inactive">Dado de baja</span>'}</td>
            <td><button class="mini-link" data-student-id="${student.id}">Ver ficha</button></td>
        </tr>`).join("") : '<tr><td colspan="7" class="empty-cell">No se encontraron alumnos con esos criterios.</td></tr>';
    $("#students-footer").textContent = `${rows.length} de ${state.students.length} alumno${state.students.length === 1 ? "" : "s"}`;
}

async function loadDashboard() {
    try {
        clearNotice();
        const result = await api("dashboard");
        state.dashboard = result.alumnos;
        state.config = { ...(state.config || {}), risk: result.configuracion_riesgo };
        renderRisk();
        if (state.students.length) renderStudents();
    } catch (error) {
        showNotice(error.message);
        $("#risk-table").innerHTML = `<tr><td colspan="7" class="empty-cell">${escapeHtml(error.message)}</td></tr>`;
    }
}

async function loadStudents() {
    try {
        const result = await api("students");
        state.students = result.alumnos;
        renderStudents();
    } catch (error) {
        showNotice(error.message);
        $("#students-table").innerHTML = `<tr><td colspan="7" class="empty-cell">${escapeHtml(error.message)}</td></tr>`;
    }
}

function setSettingsForm(config) {
    const form = $("#settings-form");
    const attendance = config.attendance;
    const risk = config.risk;
    form.elements.regular.value = attendance.class_multipliers.regular;
    form.elements.ed_fisica.value = attendance.class_multipliers.ed_fisica;
    form.elements.presente.value = attendance.states.presente;
    form.elements.ausente.value = attendance.states.ausente;
    form.elements.tarde_tolerada.value = attendance.states.tarde.within_tolerance;
    form.elements.tarde_excedida.value = attendance.states.tarde.beyond_tolerance;
    form.elements.retiro.value = attendance.states.retiro_anticipado;
    form.elements.minutos_tarde.value = attendance.max_late_minutes;
    form.elements.sin_limite_justificaciones.checked = attendance.justified_absences_limit === null;
    form.elements.limite_justificaciones.value = attendance.justified_absences_limit ?? "";
    form.elements.limite_justificaciones.disabled = attendance.justified_absences_limit === null;
    form.elements.max_inasistencias.value = risk.max_absences;
    form.elements.umbral_medio.value = Math.round(risk.thresholds[0] * 100);
    form.elements.umbral_alto.value = Math.round(risk.thresholds[1] * 100);
    form.querySelectorAll("input, button").forEach((control) => { control.disabled = false; });
    form.elements.limite_justificaciones.disabled = attendance.justified_absences_limit === null;
}

async function loadSettings() {
    $("#settings-form").querySelectorAll("input, button").forEach((control) => { control.disabled = true; });
    try {
        const result = await api("settings");
        state.config = result.configuracion;
        setSettingsForm(state.config);
    } catch (error) {
        showNotice(error.message);
    }
}

function readSettingsForm() {
    const form = $("#settings-form");
    const number = (name) => {
        const value = form.elements[name].value;
        if (value === "") throw new Error("Completá todos los valores numéricos de la configuración.");
        return Number(value);
    };
    return {
        attendance: {
            class_multipliers: { regular: number("regular"), ed_fisica: number("ed_fisica") },
            states: {
                presente: number("presente"),
                ausente: number("ausente"),
                tarde: { within_tolerance: number("tarde_tolerada"), beyond_tolerance: number("tarde_excedida") },
                retiro_anticipado: number("retiro"),
            },
            max_late_minutes: number("minutos_tarde"),
            justified_absences_limit: form.elements.sin_limite_justificaciones.checked ? null : number("limite_justificaciones"),
        },
        risk: {
            max_absences: number("max_inasistencias"),
            thresholds: [number("umbral_medio") / 100, number("umbral_alto") / 100],
        },
    };
}

async function saveSettings(event) {
    event.preventDefault();
    const feedback = $("#settings-feedback");
    feedback.textContent = "";
    try {
        const result = await api("settings", { body: readSettingsForm() });
        state.config = result.configuracion;
        setSettingsForm(state.config);
        feedback.textContent = "Configuración guardada.";
        await loadDashboard();
        if (state.students.length) await loadStudents();
    } catch (error) {
        feedback.textContent = error.message;
        feedback.style.color = "var(--red)";
    }
}

function renderStudentDetails(result) {
    const { alumno: student, asistencia: attendance, riesgo: risk } = result;
    $("#student-name").textContent = `${student.apellido}, ${student.nombre}`;
    const records = attendance.historial;
    const categoryLabels = {
        justificada: "Justificada",
        no_justificada: "No justificada",
        justificacion_excedida: "Límite excedido",
        no_aplica: "Sin inasistencia",
    };
    $("#student-details").innerHTML = `
        <div class="detail-meta">
            <span class="detail-chip">DNI ${escapeHtml(student.dni)}</span>
            <span class="detail-chip">Curso ${escapeHtml(student.curso)} · ${escapeHtml(student.turno)}</span>
            <span class="detail-chip">${Number(student.activo) === 1 ? "Activo" : "Dado de baja"}</span>
            <span class="detail-chip">Ingreso ${escapeHtml(student.fecha_alta)}</span>
            ${risk.nivel === "alto" && Number(student.activo) === 1 ? `<span class="detail-chip">${riskBadge(risk)}</span>` : ""}
        </div>
        <div class="detail-stats">
            <div class="detail-stat"><span>Computables al límite</span><strong>${formatNumber(attendance.total)} / ${risk.maximo}</strong></div>
            <div class="detail-stat"><span>Justificadas reconocidas</span><strong>${formatNumber(attendance.justificadas)}</strong></div>
            <div class="detail-stat"><span>No justificadas / excedidas</span><strong>${formatNumber(attendance.no_justificadas)}</strong></div>
        </div>
        ${attendance.duplicados ? `<p class="detail-warning">Se excluyeron ${attendance.duplicados} registro(s) duplicado(s) de los cálculos. IDs: ${attendance.ids_duplicados.map(escapeHtml).join(", ")}.</p>` : ""}
        <h3 class="history-title">Historial de asistencia (${records.length} registros únicos)</h3>
        <div class="history-wrap"><div class="table-wrap"><table class="history-table">
            <thead><tr><th>Fecha</th><th>Clase</th><th>Estado</th><th>Tardanza</th><th>Resultado</th><th>Valor</th><th>Observaciones</th></tr></thead>
            <tbody>${records.length ? records.map((record) => `
                <tr>
                    <td>${escapeHtml(record.fecha)}</td>
                    <td>${record.tipo_clase === "ed_fisica" ? "Ed. Física" : "Regular"}</td>
                    <td>${escapeHtml(record.estado.replaceAll("_", " "))}</td>
                    <td>${record.minutos_tarde === null ? "—" : `${record.minutos_tarde} min`}</td>
                    <td>${categoryLabels[record.clasificacion]}</td>
                    <td>${formatNumber(record.computable)}</td>
                    <td>${escapeHtml(record.observaciones || "—")}</td>
                </tr>`).join("") : '<tr><td colspan="7" class="empty-cell">Sin registros de asistencia.</td></tr>'}</tbody>
        </table></div></div>`;
}

async function openStudent(id) {
    const dialog = $("#student-dialog");
    $("#student-name").textContent = "Cargando ficha…";
    $("#student-details").innerHTML = '<p class="detail-loading">Consultando historial…</p>';
    dialog.showModal();
    try {
        const result = await api("student", { query: `&id=${encodeURIComponent(id)}` });
        renderStudentDetails(result);
    } catch (error) {
        $("#student-details").textContent = error.message;
    }
}

document.addEventListener("click", (event) => {
    const viewLink = event.target.closest("[data-view-link]");
    if (viewLink) {
        event.preventDefault();
        setPage(viewLink.dataset.viewLink);
    }

    const detailButton = event.target.closest("[data-student-id]");
    if (detailButton) openStudent(detailButton.dataset.studentId);

    const sortButton = event.target.closest(".sort-button");
    if (sortButton) {
        const table = sortButton.closest("table");
        const view = table.id === "risk-table" ? "risk" : "students";
        const sorting = state.sort[view];
        sorting.direction = sorting.key === sortButton.dataset.sort && sorting.direction === "asc" ? "desc" : "asc";
        sorting.key = sortButton.dataset.sort;
        view === "risk" ? renderRisk() : renderStudents();
    }
});

$("#risk-search").addEventListener("input", renderRisk);
$("#students-search").addEventListener("input", renderStudents);
$("#refresh-dashboard").addEventListener("click", loadDashboard);
$("#settings-form").addEventListener("submit", saveSettings);
$("#settings-form").querySelectorAll("input, button").forEach((control) => { control.disabled = true; });
$("#settings-form").elements.sin_limite_justificaciones.addEventListener("change", (event) => {
    $("#settings-form").elements.limite_justificaciones.disabled = event.target.checked;
    if (event.target.checked) $("#settings-form").elements.limite_justificaciones.value = "";
});
$("#close-dialog").addEventListener("click", () => $("#student-dialog").close());
$("#student-dialog").addEventListener("click", (event) => {
    if (event.target === $("#student-dialog")) $("#student-dialog").close();
});
$("#today").textContent = new Intl.DateTimeFormat("es-AR", {
    weekday: "long", day: "numeric", month: "long", year: "numeric",
}).format(new Date());
loadDashboard();

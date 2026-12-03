<?php
session_start();
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz-tulokset</title>
    <link rel="stylesheet" href="tyyli.css">
</head>
<body>
<?php include "header.php"; ?>
<main class="section-wrap">
    <section aria-labelledby="statistics-title">
        <div class="section-heading">
            <div>
                <p class="eyebrow">TILASTOT</p>
                <h1 id="statistics-title">Quiz-tulokset</h1>
            </div>
        </div>

        <p id="statistics-message" role="status" aria-live="polite">Haetaan tilastoja...</p>

        <div id="statistics-content" hidden>
            <div id="teacher-actions" hidden>
                <button class="button button-secondary" id="delete-all-results" type="button">Poista kaikki tilastot</button>
            </div>

            <div class="topic-grid">
                <article class="topic-card">
                    <h2>Suoritukset</h2>
                    <p id="attempt-count">0</p>
                </article>
                <article class="topic-card">
                    <h2>Keskiarvo</h2>
                    <p id="average-score">0</p>
                </article>
                <article class="topic-card">
                    <h2>Paras tulos</h2>
                    <p id="best-score">0</p>
                </article>
            </div>

            <section id="student-section" hidden>
                <h2>Opiskelijat</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Nimi</th>
                                <th>Suorituksia</th>
                                <th>Viimeisin</th>
                                <th>Toiminnot</th>
                            </tr>
                        </thead>
                        <tbody id="student-results"></tbody>
                    </table>
                </div>
            </section>

            <h2>Paketit</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Paketti</th>
                            <th>Suorituksia</th>
                            <th>Keskiarvo</th>
                            <th>Paras tulos</th>
                            <th>Viimeisin</th>
                        </tr>
                    </thead>
                    <tbody id="package-results"></tbody>
                </table>
            </div>

            <h2>Viimeisimmät suoritukset</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr id="attempt-header">
                            <th>Päivämäärä</th>
                            <th>Paketti</th>
                            <th>Pisteet</th>
                        </tr>
                    </thead>
                    <tbody id="attempt-results"></tbody>
                </table>
            </div>
        </div>
    </section>
</main>

<script>
    (async () => {
        const message = document.getElementById("statistics-message");
        let csrfToken = "";

        async function sendDelete(action, fields, confirmation) {
            if (!window.confirm(confirmation)) return;

            const body = new URLSearchParams(fields);
            const response = await fetch(`api.php?action=${action}`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8",
                    "X-CSRF-Token": csrfToken
                },
                body
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.virhe || "Poisto epäonnistui.");
            await loadStatistics();
        }

        async function loadStatistics() {
            try {
                const response = await fetch("api.php?action=statistiikka");
                const data = await response.json();
                if (!response.ok) throw new Error(data.virhe || "Tilastojen lataus epäonnistui.");

                csrfToken = data.csrf_token || "";
                const isTeacher = data.rooli === "opettaja";
                document.getElementById("teacher-actions").hidden = !isTeacher;
                document.getElementById("student-section").hidden = !isTeacher;

                const summary = data.yhteenveto;
                document.getElementById("attempt-count").textContent = Number(summary.suoritukset);
                document.getElementById("average-score").textContent =
                    Number(summary.keskiarvo).toFixed(1);
                document.getElementById("best-score").textContent =
                    Number(summary.paras_tulos);

                const packageRows = document.getElementById("package-results");
                packageRows.innerHTML = "";
                if (!data.paketit || data.paketit.length === 0) {
                    packageRows.innerHTML = '<tr><td colspan="5">Ei suorituksia.</td></tr>';
                } else {
                    data.paketit.forEach((item) => {
                        const row = document.createElement("tr");
                        row.innerHTML =
                            `<td>${escapeHtml(item.nimi)}</td>` +
                            `<td>${Number(item.suoritukset)}</td>` +
                            `<td>${Number(item.keskiarvo).toFixed(1)}</td>` +
                            `<td>${Number(item.paras_tulos)}</td>` +
                            `<td>${formatDate(item.viimeisin)}</td>`;
                        packageRows.appendChild(row);
                    });
                }

                const studentRows = document.getElementById("student-results");
                studentRows.innerHTML = "";
                if (isTeacher) {
                    if (!data.opiskelijat || data.opiskelijat.length === 0) {
                        studentRows.innerHTML = '<tr><td colspan="4">Ei opiskelijoita.</td></tr>';
                    } else {
                        data.opiskelijat.forEach((student) => {
                            const row = document.createElement("tr");
                            row.innerHTML =
                                `<td>${escapeHtml(student.nimi)}</td>` +
                                `<td>${Number(student.suorituksia)}</td>` +
                                `<td>${formatDate(student.viimeisin)}</td>` +
                                '<td><button class="button button-secondary delete-student" type="button">Poista opiskelija</button></td>';
                            row.querySelector(".delete-student").addEventListener("click", async () => {
                                try {
                                    await sendDelete(
                                        "poista_opiskelija",
                                        { kayttaja_id: student.id },
                                        `Poistetaanko opiskelija "${student.nimi}" ja kaikki hänen tilastonsa?`
                                    );
                                } catch (error) {
                                    message.textContent = error.message;
                                }
                            });
                            studentRows.appendChild(row);
                        });
                    }
                }

                const attemptRows = document.getElementById("attempt-results");
                const attemptHeader = document.getElementById("attempt-header");
                attemptHeader.innerHTML =
                    "<th>Päivämäärä</th><th>Paketti</th><th>Pisteet</th>" +
                    (isTeacher ? "<th>Opiskelija</th><th>Toiminnot</th>" : "");
                attemptRows.innerHTML = "";
                if (!data.suoritukset || data.suoritukset.length === 0) {
                    attemptRows.innerHTML =
                        `<tr><td colspan="${isTeacher ? 5 : 3}">Ei suorituksia.</td></tr>`;
                } else {
                    data.suoritukset.forEach((item) => {
                        const row = document.createElement("tr");
                        row.innerHTML =
                            `<td>${formatDate(item.alkoi)}</td>` +
                            `<td>${escapeHtml(item.nimi)}</td>` +
                            `<td>${Number(item.pisteet)}</td>`;
                        if (isTeacher) {
                            row.insertAdjacentHTML("beforeend",
                                `<td>${escapeHtml(item.kayttaja)}</td>` +
                                '<td><button class="button button-secondary delete-attempt" type="button">Poista</button></td>'
                            );
                            row.querySelector(".delete-attempt").addEventListener("click", async () => {
                                try {
                                    await sendDelete(
                                        "poista_suoritus",
                                        { pelikerta_id: item.id },
                                        "Poistetaanko tämä suorituksen tilasto?"
                                    );
                                } catch (error) {
                                    message.textContent = error.message;
                                }
                            });
                        }
                        attemptRows.appendChild(row);
                    });
                }

                message.hidden = true;
                document.getElementById("statistics-content").hidden = false;
            } catch (error) {
                message.textContent = error.message;
                message.innerHTML += ' <a href="kirjaudu.php">Kirjaudu sisään</a>';
            }
        }

        document.getElementById("delete-all-results").addEventListener("click", async () => {
            try {
                await sendDelete(
                    "poista_kaikki_tilastot",
                    {},
                    "Poistetaanko kaikki quiz-suoritukset ja tilastot?"
                );
            } catch (error) {
                message.textContent = error.message;
            }
        });

        function escapeHtml(value) {
            const element = document.createElement("span");
            element.textContent = String(value);
            return element.innerHTML;
        }

        function formatDate(value) {
            if (!value) return "-";
            const date = new Date(value);
            return Number.isNaN(date.getTime())
                ? String(value)
                : date.toLocaleString("fi-FI");
        }

        await loadStatistics();
    })();
</script>
</body>
</html>

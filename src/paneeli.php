<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (($_SESSION['rooli'] ?? '') !== 'opettaja') {
    header('Location: kirjaudu.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ohjauspaneeli</title>
    <link rel="stylesheet" href="tyyli.css">
</head>
<body>
    <?php include "header.php"; ?>
    <main>
        <section class="teacher-panel section-wrap" aria-labelledby="teacher-panel-title">
    <div class="section-heading">
        <div>
            <p class="eyebrow">OPETTAJALLE</p>
            <h2 id="teacher-panel-title">Omat kysymyspaketit</h2>
        </div>
        <p>Luo, muokkaa, julkaise tai poista omia kysymyspakettejasi.</p>
    </div>

    <form class="package-form" id="package-form">
        <input type="hidden" name="paketti_id" id="package-id" value="">
        <label>
            Paketin nimi
            <input name="nimi" type="text" maxlength="150" required>
        </label>
        <label>
            Kuvaus
            <textarea name="kuvaus" rows="3"></textarea>
        </label>
        <label>
            Aihealue
            <select name="aihealue_id" id="package-topic">
                <option value="">Ei aihealuetta</option>
            </select>
        </label>
        <label class="package-publish">
            <input name="julkaistu" type="checkbox" value="1">
            Julkaise paketti heti
        </label>
        <div class="question-editor">
            <div class="question-editor-heading">
                <h3>Kysymykset</h3>
                <button class="button button-secondary" id="add-question" type="button">Lisää kysymys</button>
            </div>
            <div id="question-list"></div>
        </div>
        <div class="package-form-actions">
            <button class="button button-primary" id="submit-package" type="submit">Luo kysymyspaketti</button>
            <button class="button button-secondary" id="cancel-edit" type="button" hidden>Peruuta muokkaus</button>
        </div>
    </form>

    <p class="teacher-panel-message" id="teacher-panel-message" role="status" aria-live="polite"></p>
    <div class="teacher-package-list" id="teacher-package-list">
        <p>Haetaan omia kysymyspaketteja...</p>
    </div>
        </section>
    </main>

<script>
    (() => {
        const form = document.getElementById("package-form");
        const message = document.getElementById("teacher-panel-message");
        const packageList = document.getElementById("teacher-package-list");
        const topicSelect = document.getElementById("package-topic");
        const questionList = document.getElementById("question-list");
        const addQuestionButton = document.getElementById("add-question");
        const submitButton = document.getElementById("submit-package");
        const cancelButton = document.getElementById("cancel-edit");
        const packageIdInput = document.getElementById("package-id");
        let csrfToken = "";
        let questionCount = 0;

        async function sendRequest(url, options = {}) {
            const response = await fetch(url, options);
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(data.virhe || "Toiminto epäonnistui.");
            }
            return data;
        }

        function showMessage(text) {
            message.textContent = text;
        }

        function renumberQuestions() {
            [...questionList.querySelectorAll(".question-card")].forEach((card, index) => {
                card.querySelector("legend").textContent = `Kysymys ${index + 1}`;
                card.querySelectorAll('input[type="radio"]').forEach((radio) => {
                    radio.name = `correct_${index + 1}`;
                });
            });
        }

        function addQuestion(question = null) {
            questionCount++;
            const card = document.createElement("fieldset");
            card.className = "question-card";
            const correctIndex = question?.oikea_indeksi ?? 0;
            card.innerHTML = `
                <legend>Kysymys ${questionCount}</legend>
                ${questionCount > 1 ? '<button class="remove-question button button-secondary" type="button">Poista kysymys</button>' : ""}
                <label>Kysymysteksti
                    <input name="question_text" type="text" maxlength="500" required>
                </label>
                <div class="answer-grid">
                    ${[0, 1, 2, 3].map((index) => `
                        <label>
                            <span>Vaihtoehto ${String.fromCharCode(65 + index)}</span>
                            <span class="answer-input">
                                <input name="correct_${questionCount}" type="radio" value="${index}" ${index === correctIndex ? "required checked" : ""}>
                                <input name="option_${questionCount}_${index}" type="text" maxlength="300" required>
                            </span>
                        </label>
                    `).join("")}
                </div>
                <label>Selite (valinnainen)
                    <textarea name="explanation" rows="2" maxlength="1000"></textarea>
                </label>
            `;
            if (question) {
                card.querySelector('input[name="question_text"]').value = question.teksti || "";
                card.querySelector('textarea[name="explanation"]').value = question.selite || "";
                [...card.querySelectorAll('input[name^="option_"]')].forEach((input, index) => {
                    input.value = question.vaihtoehdot?.[index] || "";
                });
            }
            card.querySelector(".remove-question")?.addEventListener("click", () => {
                card.remove();
                renumberQuestions();
            });
            questionList.appendChild(card);
        }

        function resetEditor() {
            packageIdInput.value = "";
            form.reset();
            questionList.replaceChildren();
            questionCount = 0;
            submitButton.textContent = "Luo kysymyspaketti";
            cancelButton.hidden = true;
            addQuestion();
        }

        async function editPackage(quizPackage) {
            try {
                const data = await sendRequest(`api.php?action=hae_paketti&paketti_id=${encodeURIComponent(quizPackage.id)}`);
                const packageData = data.package;
                packageIdInput.value = packageData.id;
                form.elements.namedItem("nimi").value = packageData.nimi;
                form.elements.namedItem("kuvaus").value = packageData.kuvaus || "";
                form.elements.namedItem("aihealue_id").value = packageData.aihealue_id || "";
                form.elements.namedItem("julkaistu").checked = Number(packageData.julkaistu) === 1;
                questionList.replaceChildren();
                questionCount = 0;
                data.questions.forEach(addQuestion);
                if (data.questions.length === 0) addQuestion();
                submitButton.textContent = "Tallenna muutokset";
                cancelButton.hidden = false;
                showMessage(`Muokataan pakettia "${packageData.nimi}".`);
                form.scrollIntoView({ behavior: "smooth", block: "start" });
            } catch (error) {
                showMessage(error.message);
            }
        }

        function renderPackages(packages) {
            packageList.replaceChildren();

            if (packages.length === 0) {
                packageList.innerHTML = "<p>Et ole vielä luonut kysymyspaketteja.</p>";
                return;
            }

            packages.forEach((quizPackage) => {
                const item = document.createElement("article");
                item.className = "teacher-package";

                const title = document.createElement("h3");
                title.textContent = quizPackage.nimi;

                const details = document.createElement("p");
                details.textContent = `${quizPackage.kuvaus || quizPackage.aihealue || "Ei kuvausta"} · ${Number(quizPackage.kysymys_maara)} kysymystä · ${Number(quizPackage.julkaistu) === 1 ? "Julkaistu" : "Luonnos"}`;

                const actions = document.createElement("div");
                actions.className = "teacher-package-actions";

                const editButton = document.createElement("button");
                editButton.className = "button button-secondary";
                editButton.type = "button";
                editButton.textContent = "Muokkaa";
                editButton.addEventListener("click", () => editPackage(quizPackage));

                const visibilityButton = document.createElement("button");
                visibilityButton.className = "button button-secondary";
                visibilityButton.type = "button";
                const isPublic = Number(quizPackage.julkaistu) === 1;
                visibilityButton.textContent = isPublic ? "Muuta yksityiseksi" : "Julkaise";
                visibilityButton.addEventListener("click", async () => {
                    visibilityButton.disabled = true;
                    try {
                        const result = await sendRequest("api.php?action=vaihda_julkisuus", {
                            method: "POST",
                            headers: {
                                "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8",
                                "X-CSRF-Token": csrfToken
                            },
                            body: new URLSearchParams({
                                paketti_id: quizPackage.id,
                                julkaistu: isPublic ? "0" : "1"
                            })
                        });
                        showMessage(`Kysymyspaketti on nyt ${result.tila.toLowerCase()}.`);
                        await loadPackages();
                    } catch (error) {
                        showMessage(error.message);
                        visibilityButton.disabled = false;
                    }
                });

                const deleteButton = document.createElement("button");
                deleteButton.className = "button button-secondary";
                deleteButton.type = "button";
                deleteButton.textContent = "Poista";
                deleteButton.addEventListener("click", async () => {
                    if (!window.confirm(`Poistetaanko kysymyspaketti "${quizPackage.nimi}"?`)) {
                        return;
                    }

                    deleteButton.disabled = true;
                    try {
                        await sendRequest("api.php?action=poista_paketti", {
                            method: "POST",
                            headers: {
                                "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8",
                                "X-CSRF-Token": csrfToken
                            },
                            body: new URLSearchParams({ paketti_id: quizPackage.id })
                        });
                        showMessage("Kysymyspaketti poistettiin.");
                        await loadPackages();
                    } catch (error) {
                        showMessage(error.message);
                        deleteButton.disabled = false;
                    }
                });

                actions.append(editButton, visibilityButton, deleteButton);
                item.append(title, details, actions);
                packageList.appendChild(item);
            });
        }

        async function loadPackages() {
            try {
                const data = await sendRequest("api.php?action=omat_paketit");
                csrfToken = data.csrf_token;
                topicSelect.querySelectorAll("option:not(:first-child)").forEach((option) => option.remove());
                data.aihealueet.forEach((aihealue) => {
                    const option = document.createElement("option");
                    option.value = aihealue.id;
                    option.textContent = aihealue.nimi;
                    topicSelect.appendChild(option);
                });
                renderPackages(data.packages);
            } catch (error) {
                showMessage(error.message);
                packageList.innerHTML = "<p>Kysymyspaketteja ei voitu hakea.</p>";
            }
        }

        form.addEventListener("submit", async (event) => {
            event.preventDefault();
            submitButton.disabled = true;

            try {
                const questions = [...questionList.querySelectorAll(".question-card")].map((card) => ({
                    teksti: card.querySelector('input[name="question_text"]').value.trim(),
                    selite: card.querySelector('textarea[name="explanation"]').value.trim() || null,
                    vaihtoehdot: [...card.querySelectorAll('input[type="text"][name^="option_"]')].map((input) => input.value.trim()),
                    oikea_indeksi: Number(card.querySelector('input[type="radio"]:checked')?.value)
                }));
                if (questions.length === 0) throw new Error("Lisää vähintään yksi kysymys.");

                const body = new URLSearchParams();
                body.set("nimi", form.elements.namedItem("nimi").value);
                body.set("kuvaus", form.elements.namedItem("kuvaus").value);
                body.set("aihealue_id", form.elements.namedItem("aihealue_id").value);
                if (form.elements.namedItem("julkaistu").checked) body.set("julkaistu", "1");
                body.set("kysymykset", JSON.stringify(questions));

                const editingId = packageIdInput.value;
                if (editingId) body.set("paketti_id", editingId);
                await sendRequest(editingId ? "api.php?action=muokkaa_paketti" : "api.php?action=luo_paketti", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8",
                        "X-CSRF-Token": csrfToken
                    },
                    body
                });
                showMessage(editingId ? "Muutokset tallennettiin." : "Kysymyspaketti luotiin.");
                resetEditor();
                await loadPackages();
            } catch (error) {
                showMessage(error.message);
            } finally {
                submitButton.disabled = false;
            }
        });

        addQuestionButton.addEventListener("click", () => addQuestion());
        cancelButton.addEventListener("click", resetEditor);
        addQuestion();
        loadPackages();
    
    })();
    
</script>
</body>
</html>

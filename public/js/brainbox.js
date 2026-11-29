
const API = '/api';

let token = localStorage.getItem('brainbox_token');
let currentUser = JSON.parse(localStorage.getItem('brainbox_user') || 'null');
let currentAttempt = null;
let timerInterval = null;

const app = document.getElementById('app');

async function api(url, method = 'GET', body = null) {
    const headers = {
        'Accept': 'application/json',
        'Content-Type': 'application/json'
    };

    if (token) {
        headers.Authorization = `Bearer ${token}`;
    }

    const response = await fetch(API + url, {
        method,
        headers,
        body: body ? JSON.stringify(body) : null
    });

    const result = await response.json().catch(() => ({}));

    if (!response.ok) {
        if (response.status === 401 && token) {
            logout(false);
        }

        const message = result.message ||
            Object.values(result.errors || {}).flat().join('\n') ||
            'Something went wrong.';

        throw new Error(message);
    }

    return result;
}

function dataOf(response) {
    return response.data ?? response;
}

function listOf(response) {
    const data = dataOf(response);
    return Array.isArray(data) ? data : (data.data ?? []);
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);
}

function showError(error) {
    alert(error.message || 'Unexpected error');
}

function saveSession(response) {
    const data = dataOf(response);

    token = data.token;
    currentUser = data.user;

    localStorage.setItem('brainbox_token', token);
    localStorage.setItem('brainbox_user', JSON.stringify(currentUser));
}

function logout(redirect = true) {
    if (token) {
        api('/auth/logout', 'POST').catch(() => {});
    }

    token = null;
    currentUser = null;

    localStorage.removeItem('brainbox_token');
    localStorage.removeItem('brainbox_user');

    if (redirect) loginPage();
}

function loginPage() {
    app.innerHTML = `
        <div class="auth-wrapper">
            <div class="auth-card">
                <div class="text-center mb-4">
                    <h2 class="fw-bold" style="color:#635bdb">BrainBox</h2>
                    <p class="muted">Smart Quiz & Assessment System</p>
                </div>

                <h4 class="fw-bold mb-2">Welcome Back!</h4>
                <p class="muted mb-4">Login to continue learning.</p>

                <form id="loginForm">
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>

                    <button class="btn btn-primary w-100 py-2">Login</button>
                </form>

                <div class="text-center mt-3">
                    <span class="muted">Don't have an account?</span>
                    <a href="#" onclick="registerPage()">Register</a>
                </div>
            </div>
        </div>
    `;

    document.getElementById('loginForm').onsubmit = async e => {
        e.preventDefault();

        const form = new FormData(e.target);

        try {
            const response = await api('/auth/login', 'POST', {
                email: form.get('email'),
                password: form.get('password')
            });

            saveSession(response);
            renderApp();
        } catch (error) {
            showError(error);
        }
    };
}

function registerPage() {
    app.innerHTML = `
        <div class="auth-wrapper">
            <div class="auth-card">
                <div class="text-center mb-4">
                    <h2 class="fw-bold" style="color:#635bdb">BrainBox</h2>
                    <p class="muted">Create your student account</p>
                </div>

                <form id="registerForm">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input name="name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" minlength="8" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>

                    <button class="btn btn-primary w-100">Create Account</button>
                </form>

                <div class="text-center mt-3">
                    <a href="#" onclick="loginPage()">Back to Login</a>
                </div>
            </div>
        </div>
    `;

    document.getElementById('registerForm').onsubmit = async e => {
        e.preventDefault();

        const form = new FormData(e.target);

        try {
            const response = await api('/auth/register', 'POST', {
                name: form.get('name'),
                email: form.get('email'),
                password: form.get('password'),
                password_confirmation: form.get('password_confirmation')
            });

            saveSession(response);
            renderApp();
        } catch (error) {
            showError(error);
        }
    };
}

function renderApp() {
    if (!token || !currentUser) {
        loginPage();
        return;
    }

    const isAdmin = currentUser.role === 'admin';

    app.innerHTML = `
        <aside class="sidebar">
            <h4><i class="bi bi-boxes"></i> BrainBox</h4>

            <a onclick="dashboardPage()" class="active">
                <i class="bi bi-grid"></i> Dashboard
            </a>

            ${isAdmin ? `
                <a onclick="quizzesPage()">
                    <i class="bi bi-journal-text"></i> Manage Quizzes
                </a>
            ` : `
                <a onclick="quizzesPage()">
                    <i class="bi bi-journal-check"></i> Available Quizzes
                </a>

                <a onclick="historyPage()">
                    <i class="bi bi-clock-history"></i> My Attempts
                </a>
            `}

            <a onclick="logout()">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </aside>

        <main class="main">
            <div class="topbar d-flex justify-content-between align-items-center">
                <div>
                    <strong>BrainBox</strong>
                    <span class="muted ms-2">/ Workspace</span>
                </div>

                <div>
                    <span class="me-2">${escapeHtml(currentUser.name)}</span>
                    <span class="badge bg-primary">${escapeHtml(currentUser.role)}</span>
                </div>
            </div>

            <div id="pageContent"></div>
        </main>
    `;

    dashboardPage();
}

async function dashboardPage() {
    const content = document.getElementById('pageContent');

    content.innerHTML = '<p>Loading dashboard...</p>';

    try {
        const endpoint = currentUser.role === 'admin'
            ? '/admin/dashboard'
            : '/student/dashboard';

        const response = await api(endpoint);
        const data = dataOf(response);

        const stats = flattenStats(data);

        content.innerHTML = `
            <h3 class="page-title">Dashboard</h3>
            <p class="muted mb-4">
                Welcome back, ${escapeHtml(currentUser.name)}!
            </p>

            <div class="row g-3 mb-4">
                ${stats.map((item, index) => `
                    <div class="col-md-6 col-xl-3">
                        <div class="stat-card">
                            <div class="stat-icon mb-3">
                                <i class="bi ${[
                                    'bi-people',
                                    'bi-journal-text',
                                    'bi-pencil-square',
                                    'bi-trophy'
                                ][index % 4]}"></i>
                            </div>
                            <p class="muted mb-1">${escapeHtml(item.label)}</p>
                            <h3 class="fw-bold">${escapeHtml(item.value)}</h3>
                        </div>
                    </div>
                `).join('')}
            </div>

            <div class="content-card">
                <h5 class="fw-bold mb-3">
                    ${currentUser.role === 'admin' ? 'Admin Workspace' : 'Student Workspace'}
                </h5>

                <p class="muted">
                    ${currentUser.role === 'admin'
                        ? 'Manage quizzes, questions, and monitor student performance.'
                        : 'Explore available quizzes, track your progress, and review your results.'}
                </p>

                <button class="btn btn-primary" onclick="quizzesPage()">
                    ${currentUser.role === 'admin' ? 'Manage Quizzes' : 'Explore Quizzes'}
                </button>
            </div>
        `;
    } catch (error) {
        content.innerHTML = `<div class="alert alert-danger">${escapeHtml(error.message)}</div>`;
    }
}

function flattenStats(data) {
    const result = [];

    function walk(object, prefix = '') {
        if (!object || typeof object !== 'object' || Array.isArray(object)) return;

        Object.entries(object).forEach(([key, value]) => {
            if (value !== null && typeof value === 'object') {
                walk(value, prefix ? `${prefix} / ${key}` : key);
            } else if (typeof value === 'number' || typeof value === 'string') {
                result.push({
                    label: `${prefix ? prefix + ' / ' : ''}${key.replaceAll('_', ' ')}`,
                    value
                });
            }
        });
    }

    walk(data);
    return result.slice(0, 8);
}

async function quizzesPage() {
    const content = document.getElementById('pageContent');
    const isAdmin = currentUser.role === 'admin';

    content.innerHTML = '<p>Loading quizzes...</p>';

    try {
        const response = await api('/quizzes');
        const quizzes = listOf(response);

        content.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="page-title">${isAdmin ? 'Manage Quizzes' : 'Available Quizzes'}</h3>
                    <p class="muted mb-0">${isAdmin ? 'Create and manage assessments.' : 'Choose a quiz and test your knowledge.'}</p>
                </div>

                ${isAdmin ? `
                    <button class="btn btn-primary" onclick="quizForm()">
                        <i class="bi bi-plus-lg"></i> Create Quiz
                    </button>
                ` : ''}
            </div>

            <div class="row g-3">
                ${quizzes.length ? quizzes.map(quiz => `
                    <div class="col-md-6 col-xl-4">
                        <div class="content-card">
                            <div class="d-flex justify-content-between mb-3">
                                <span class="badge bg-light text-dark">
                                    ${escapeHtml(quiz.status || 'Published')}
                                </span>
                                <i class="bi bi-journal-text fs-4 text-primary"></i>
                            </div>

                            <h5 class="fw-bold">${escapeHtml(quiz.title)}</h5>
                            <p class="muted">${escapeHtml(quiz.description || 'No description available.')}</p>

                            <div class="small muted mb-3">
                                <div><i class="bi bi-clock"></i> ${quiz.duration_minutes} minutes</div>
                                <div><i class="bi bi-arrow-repeat"></i> ${quiz.max_attempts ?? 'Unlimited'} attempts</div>
                                <div><i class="bi bi-award"></i> Pass: ${quiz.pass_percentage}%</div>
                            </div>

                            ${isAdmin ? `
                                <div class="d-flex gap-2">
                                    <button class="btn btn-primary btn-sm" onclick="quizForm(${quiz.id})">Edit</button>
                                    <button class="btn btn-outline-primary btn-sm" onclick="questionsPage(${quiz.id})">Questions</button>
                                    <button class="btn btn-outline-danger btn-sm" onclick="deleteQuiz(${quiz.id})">Delete</button>
                                </div>
                            ` : `
                                <button class="btn btn-primary w-100" onclick="startQuiz(${quiz.id})">
                                    Start Quiz
                                </button>
                            `}
                        </div>
                    </div>
                `).join('') : '<div class="col-12"><div class="content-card">No quizzes found.</div></div>'}
            </div>
        `;
    } catch (error) {
        content.innerHTML = `<div class="alert alert-danger">${escapeHtml(error.message)}</div>`;
    }
}

async function quizForm(id = null) {
    let quiz = {};

    if (id) {
        try {
            quiz = dataOf(await api(`/quizzes/${id}`));
        } catch (error) {
            showError(error);
            return;
        }
    }

    const content = document.getElementById('pageContent');

    content.innerHTML = `
        <h3 class="page-title mb-4">${id ? 'Edit Quiz' : 'Create New Quiz'}</h3>

        <div class="content-card">
            <form id="quizForm">
                <div class="mb-3">
                    <label class="form-label">Quiz Title</label>
                    <input class="form-control" name="title" value="${escapeHtml(quiz.title || '')}" required minlength="3">
                </div>

                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description">${escapeHtml(quiz.description || '')}</textarea>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Duration (Minutes)</label>
                        <input type="number" min="1" max="1440" class="form-control" name="duration_minutes" value="${quiz.duration_minutes || 30}" required>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Maximum Attempts</label>
                        <input type="number" min="1" class="form-control" name="max_attempts" value="${quiz.max_attempts ?? 1}">
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Pass Percentage</label>
                        <input type="number" min="0" max="100" class="form-control" name="pass_percentage" value="${quiz.pass_percentage ?? 50}" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            ${['draft', 'published', 'archived'].map(status =>
                                `<option value="${status}" ${quiz.status === status ? 'selected' : ''}>${status}</option>`
                            ).join('')}
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Shuffle Questions</label>
                        <select class="form-select" name="shuffle_questions">
                            <option value="0" ${!quiz.shuffle_questions ? 'selected' : ''}>No</option>
                            <option value="1" ${quiz.shuffle_questions ? 'selected' : ''}>Yes</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button class="btn btn-primary">${id ? 'Save Changes' : 'Create Quiz'}</button>
                    <button type="button" class="btn btn-light" onclick="quizzesPage()">Cancel</button>
                </div>
            </form>
        </div>
    `;

    document.getElementById('quizForm').onsubmit = async e => {
        e.preventDefault();

        const form = new FormData(e.target);

        const payload = {
            title: form.get('title'),
            description: form.get('description') || null,
            duration_minutes: Number(form.get('duration_minutes')),
            max_attempts: form.get('max_attempts') ? Number(form.get('max_attempts')) : null,
            pass_percentage: Number(form.get('pass_percentage')),
            status: form.get('status'),
            shuffle_questions: form.get('shuffle_questions') === '1'
        };

        try {
            await api(id ? `/quizzes/${id}` : '/quizzes', id ? 'PUT' : 'POST', payload);
            alert('Quiz saved successfully.');
            quizzesPage();
        } catch (error) {
            showError(error);
        }
    };
}

async function deleteQuiz(id) {
    if (!confirm('Are you sure you want to delete this quiz?')) return;

    try {
        await api(`/quizzes/${id}`, 'DELETE');
        quizzesPage();
    } catch (error) {
        showError(error);
    }
}

async function questionsPage(quizId) {
    const content = document.getElementById('pageContent');

    try {
        const response = await api(`/quizzes/${quizId}/questions`);
        const questions = listOf(response);

        content.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="page-title">Quiz Questions</h3>
                    <p class="muted">Manage questions and their answer options.</p>
                </div>

                <button class="btn btn-primary" onclick="questionForm(${quizId})">
                    <i class="bi bi-plus-lg"></i> Add Question
                </button>
            </div>

            ${questions.map((question, index) => `
                <div class="content-card mb-3">
                    <div class="d-flex justify-content-between">
                        <div>
                            <span class="badge bg-primary">${escapeHtml(question.type)}</span>
                            <span class="muted small ms-2">${question.points} points</span>
                        </div>
                        <button class="btn btn-sm btn-outline-danger"
                            onclick="deleteQuestion(${quizId}, ${question.id})">Delete</button>
                    </div>

                    <h5 class="mt-3">${index + 1}. ${escapeHtml(question.question_text)}</h5>

                    ${(question.options || []).map(option => `
                        <div class="option-row">
                            ${escapeHtml(option.option_text)}
                            ${option.is_correct ? '<span class="badge bg-success float-end">Correct</span>' : ''}
                        </div>
                    `).join('')}
                </div>
            `).join('')}

            <button class="btn btn-light" onclick="quizzesPage()">Back to Quizzes</button>
        `;
    } catch (error) {
        showError(error);
    }
}

function questionForm(quizId) {
    const content = document.getElementById('pageContent');

    content.innerHTML = `
        <h3 class="page-title mb-4">Create Question</h3>

        <div class="content-card">
            <form id="questionForm">
                <div class="mb-3">
                    <label class="form-label">Question Text</label>
                    <textarea name="question_text" class="form-control" required></textarea>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Question Type</label>
                        <select name="type" id="questionType" class="form-select">
                            <option value="mcq">Multiple Choice</option>
                            <option value="truefalse">True / False</option>
                            <option value="multiselect">Multiple Select</option>
                        </select>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Points</label>
                        <input type="number" name="points" min="0.01" step="0.01" value="1" class="form-control" required>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Position</label>
                        <input type="number" name="position" min="1" value="1" class="form-control" required>
                    </div>
                </div>

                <label class="form-label fw-bold">Options</label>
                <p class="small muted">Mark the correct answer. For Multiple Select, mark at least two.</p>

                <div id="optionsContainer"></div>

                <button type="button" class="btn btn-outline-primary btn-sm mb-3" onclick="addOption()">
                    Add Option
                </button>

                <div class="mb-3">
                    <label class="form-label">Explanation (Optional)</label>
                    <textarea name="explanation" class="form-control"></textarea>
                </div>

                <div class="d-flex gap-2">
                    <button class="btn btn-primary">Save Question</button>
                    <button type="button" class="btn btn-light" onclick="questionsPage(${quizId})">Cancel</button>
                </div>
            </form>
        </div>
    `;

    const typeSelect = document.getElementById('questionType');

    typeSelect.onchange = () => {
        if (typeSelect.value === 'truefalse') {
            document.getElementById('optionsContainer').innerHTML = `
                ${optionInput('True')}
                ${optionInput('False')}
            `;
        } else {
            document.getElementById('optionsContainer').innerHTML =
                optionInput() + optionInput() + optionInput() + optionInput();
        }
    };

    typeSelect.dispatchEvent(new Event('change'));

    document.getElementById('questionForm').onsubmit = async e => {
        e.preventDefault();

        const form = new FormData(e.target);

        const options = [...document.querySelectorAll('.option-item')].map((row, index) => ({
            option_text: row.querySelector('.option-text').value,
            is_correct: row.querySelector('.option-correct').checked,
            position: index + 1
        }));

        const payload = {
            question_text: form.get('question_text'),
            type: form.get('type'),
            points: Number(form.get('points')),
            position: Number(form.get('position')),
            explanation: form.get('explanation') || null,
            options
        };

        try {
            await api(`/quizzes/${quizId}/questions`, 'POST', payload);
            alert('Question created successfully.');
            questionsPage(quizId);
        } catch (error) {
            showError(error);
        }
    };
}

function optionInput(value = '') {
    return `
        <div class="option-item option-row d-flex gap-2 align-items-center">
            <input class="form-control option-text" value="${escapeHtml(value)}" placeholder="Option text" required>
            <label class="small text-nowrap">
                <input type="checkbox" class="option-correct"> Correct
            </label>
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.option-item').remove()">×</button>
        </div>
    `;
}

function addOption() {
    document.getElementById('optionsContainer').insertAdjacentHTML('beforeend', optionInput());
}

async function deleteQuestion(quizId, questionId) {
    if (!confirm('Delete this question?')) return;

    try {
        await api(`/quizzes/${quizId}/questions/${questionId}`, 'DELETE');
        questionsPage(quizId);
    } catch (error) {
        showError(error);
    }
}

async function startQuiz(quizId) {
    if (!confirm('Start this quiz now? The timer will begin immediately.')) return;

    try {
        const response = await api(`/quizzes/${quizId}/attempts`, 'POST');
        const attempt = dataOf(response);

        openAttempt(attempt.id);
    } catch (error) {
        showError(error);
    }
}

async function openAttempt(attemptId) {
    try {
        const response = await api(`/attempts/${attemptId}`);
        currentAttempt = dataOf(response);

        renderAttempt();
    } catch (error) {
        showError(error);
    }
}

function renderAttempt() {
    const attempt = currentAttempt;
    const content = document.getElementById('pageContent');

    if (attempt.status !== 'in_progress') {
        renderResult(attempt);
        return;
    }

    const answers = attempt.answers || [];

    content.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="page-title">${escapeHtml(attempt.quiz?.title || 'Quiz')}</h3>
                <p class="muted">Attempt #${attempt.attempt_number}</p>
            </div>

            <div class="content-card text-center">
                <small class="muted">Time Remaining</small>
                <h3 id="timer" class="fw-bold text-danger">--:--</h3>
            </div>
        </div>

        <div id="attemptQuestions">
            ${(attempt.questions || []).map((question, index) => {
                const saved = answers.find(a => a.question_id == question.id);
                const selected = (saved?.selected_options || []).map(o => Number(o.id));

                return `
                    <div class="content-card mb-3">
                        <h5 class="fw-bold mb-3">
                            ${index + 1}. ${escapeHtml(question.question_text)}
                        </h5>

                        <p class="small muted">${question.points} points</p>

                        ${(question.options || []).map(option => `
                            <label class="option-row d-flex gap-2 align-items-center">
                                <input
                                    type="${question.type === 'multiselect' ? 'checkbox' : 'radio'}"
                                    name="question_${question.id}"
                                    value="${option.id}"
                                    ${selected.includes(Number(option.id)) ? 'checked' : ''}
                                    onchange="saveAnswer(${question.id})"
                                >
                                ${escapeHtml(option.option_text)}
                            </label>
                        `).join('')}
                    </div>
                `;
            }).join('')}
        </div>

        <button class="btn btn-success btn-lg" onclick="submitAttempt()">
            Submit Quiz
        </button>
    `;

    startTimer(Number(attempt.remaining_seconds || 0));
}

async function saveAnswer(questionId) {
    const question = currentAttempt.questions.find(q => q.id == questionId);

    const selected = [
        ...document.querySelectorAll(`[name="question_${questionId}"]:checked`)
    ].map(input => Number(input.value));

    try {
        await api(
            `/attempts/${currentAttempt.id}/answers/${questionId}`,
            'PUT',
            { selected_option_ids: selected }
        );
    } catch (error) {
        showError(error);
    }
}

function startTimer(seconds) {
    clearInterval(timerInterval);

    let remaining = seconds;

    const update = () => {
        const timer = document.getElementById('timer');
        if (!timer) {
            clearInterval(timerInterval);
            return;
        }

        const minutes = Math.floor(remaining / 60);
        const secondsLeft = remaining % 60;

        timer.textContent =
            `${String(minutes).padStart(2, '0')}:${String(secondsLeft).padStart(2, '0')}`;

        if (remaining <= 0) {
            clearInterval(timerInterval);
            submitAttempt();
            return;
        }

        remaining--;
    };

    update();
    timerInterval = setInterval(update, 1000);
}

async function submitAttempt() {
    if (!confirm('Are you sure you want to submit your answers?')) return;

    clearInterval(timerInterval);

    try {
        const response = await api(
            `/attempts/${currentAttempt.id}/submit`,
            'POST'
        );

        currentAttempt = dataOf(response);
        renderResult(currentAttempt);
    } catch (error) {
        showError(error);
        openAttempt(currentAttempt.id);
    }
}

function renderResult(attempt) {
    clearInterval(timerInterval);

    const result = attempt.result || {};

    document.getElementById('pageContent').innerHTML = `
        <div class="content-card text-center py-5">
            <div class="stat-icon mx-auto mb-3">
                <i class="bi bi-trophy"></i>
            </div>

            <h2 class="fw-bold">Quiz Completed!</h2>
            <p class="muted">${escapeHtml(attempt.quiz?.title || 'Your assessment result')}</p>

            <h1 class="display-4 fw-bold text-primary my-4">
                ${result.percentage ?? 0}%
            </h1>

            <div class="row justify-content-center mb-4">
                <div class="col-md-3">
                    <h5>${result.score ?? 0} / ${result.total_points ?? 0}</h5>
                    <p class="muted">Your Score</p>
                </div>

                <div class="col-md-3">
                    <h5>${result.is_passed ? 'Passed' : 'Failed'}</h5>
                    <p class="muted">Result</p>
                </div>
            </div>

            <button class="btn btn-primary" onclick="historyPage()">View My Attempts</button>
            <button class="btn btn-light ms-2" onclick="dashboardPage()">Dashboard</button>
        </div>
    `;
}

async function historyPage() {
    const content = document.getElementById('pageContent');
    content.innerHTML = '<p>Loading your attempts...</p>';

    try {
        const response = await api('/student/attempts');
        const attempts = listOf(response);

        content.innerHTML = `
            <h3 class="page-title mb-2">My Attempts</h3>
            <p class="muted mb-4">Review your previous quiz attempts.</p>

            <div class="content-card table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Quiz</th>
                            <th>Attempt</th>
                            <th>Status</th>
                            <th>Score</th>
                            <th>Percentage</th>
                        </tr>
                    </thead>

                    <tbody>
                        ${attempts.map(attempt => `
                            <tr>
                                <td>${escapeHtml(attempt.quiz?.title || 'Quiz')}</td>
                                <td>#${attempt.attempt_number}</td>
                                <td>
                                    <span class="badge ${attempt.status === 'submitted' ? 'bg-success' : 'bg-warning text-dark'}">
                                        ${escapeHtml(attempt.status)}
                                    </span>
                                </td>
                                <td>${attempt.score ?? '-'}</td>
                                <td>${attempt.percentage != null ? attempt.percentage + '%' : '-'}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>

                ${attempts.length === 0 ? '<p class="text-center muted">No attempts yet.</p>' : ''}
            </div>
        `;
    } catch (error) {
        showError(error);
    }
}

if (token && currentUser) {
    renderApp();
} else {
    loginPage();
}

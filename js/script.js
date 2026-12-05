/* ==========================================================
   Biblioteca Central — JavaScript (interatividade e validação)
   - Validação dos formulários antes do envio (a validação final é feita no PHP)
   - Busca em tempo real nas tabelas
   - Confirmação antes de excluir e filtro com envio automático
   ========================================================== */
(function () {
    'use strict';

    /* ---------- Utilitários ---------- */
    function normalizar(texto) {
        return String(texto || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    function emailValido(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    function campo(form, nome) {
        return form.elements[nome];
    }

    function limparErros(form) {
        form.querySelectorAll('.erro-campo').forEach(function (e) { e.remove(); });
        form.querySelectorAll('.invalido').forEach(function (i) {
            i.classList.remove('invalido');
            i.removeAttribute('aria-invalid');
        });
    }

    function erroCampo(input, texto) {
        input.classList.add('invalido');
        input.setAttribute('aria-invalid', 'true');
        var aviso = document.createElement('small');
        aviso.className = 'erro-campo';
        aviso.textContent = texto;
        input.insertAdjacentElement('afterend', aviso);
    }

    /* ---------- Regras de validação por formulário ---------- */
    var VALIDADORES = {
        'form-login': function (f) {
            var ok = true;
            if (!emailValido(campo(f, 'email').value.trim())) { erroCampo(campo(f, 'email'), 'Informe um e-mail válido.'); ok = false; }
            if (campo(f, 'senha').value.length < 6) { erroCampo(campo(f, 'senha'), 'A senha deve ter no mínimo 6 caracteres.'); ok = false; }
            return ok;
        },

        'form-cadastro': function (f) {
            var ok = true;
            var matricula = campo(f, 'matricula').value.trim();
            if (campo(f, 'nome').value.trim().length < 3) { erroCampo(campo(f, 'nome'), 'Informe o nome completo (mínimo 3 caracteres).'); ok = false; }
            if (!emailValido(campo(f, 'email').value.trim())) { erroCampo(campo(f, 'email'), 'Informe um e-mail válido.'); ok = false; }
            if (matricula !== '' && !/^[A-Za-z0-9-]{4,20}$/.test(matricula)) { erroCampo(campo(f, 'matricula'), 'Use de 4 a 20 letras, números ou hífen.'); ok = false; }
            if (campo(f, 'senha').value.length < 6) { erroCampo(campo(f, 'senha'), 'A senha deve ter no mínimo 6 caracteres.'); ok = false; }
            if (campo(f, 'confirmar-senha').value !== campo(f, 'senha').value) { erroCampo(campo(f, 'confirmar-senha'), 'As senhas não conferem.'); ok = false; }
            return ok;
        },

        'form-livro': function (f) {
            var ok = true;
            var isbn = campo(f, 'isbn').value.trim();
            var exemplares = Number(campo(f, 'exemplares').value);
            if (campo(f, 'titulo').value.trim().length < 2) { erroCampo(campo(f, 'titulo'), 'Informe o título do livro.'); ok = false; }
            if (campo(f, 'autor').value.trim().length < 3) { erroCampo(campo(f, 'autor'), 'Informe o autor (mínimo 3 caracteres).'); ok = false; }
            if (isbn !== '' && !/^[0-9-]{10,17}$/.test(isbn)) { erroCampo(campo(f, 'isbn'), 'ISBN inválido: use de 10 a 17 números/hífens.'); ok = false; }
            if (!Number.isInteger(exemplares) || exemplares < 1) { erroCampo(campo(f, 'exemplares'), 'Informe uma quantidade inteira maior que zero.'); ok = false; }

            var arquivo = campo(f, 'capa').files[0];
            if (arquivo) {
                if (['image/jpeg', 'image/png', 'image/webp', 'image/gif'].indexOf(arquivo.type) === -1) {
                    erroCampo(campo(f, 'capa'), 'Arquivo inválido: envie uma imagem JPG, PNG, WEBP ou GIF.'); ok = false;
                } else if (arquivo.size > 2 * 1024 * 1024) {
                    erroCampo(campo(f, 'capa'), 'A imagem excede o tamanho máximo de 2 MB.'); ok = false;
                }
            }
            return ok;
        },

        'form-usuario': function (f) {
            var ok = true;
            var matricula = campo(f, 'matricula').value.trim();
            var senha = campo(f, 'senha').value;
            var novo = campo(f, 'id').value === '0' || campo(f, 'id').value === '';
            if (campo(f, 'nome').value.trim().length < 3) { erroCampo(campo(f, 'nome'), 'Informe o nome completo (mínimo 3 caracteres).'); ok = false; }
            if (!emailValido(campo(f, 'email').value.trim())) { erroCampo(campo(f, 'email'), 'Informe um e-mail válido.'); ok = false; }
            if (matricula !== '' && !/^[A-Za-z0-9-]{4,20}$/.test(matricula)) { erroCampo(campo(f, 'matricula'), 'Use de 4 a 20 letras, números ou hífen.'); ok = false; }
            if ((novo || senha !== '') && senha.length < 6) { erroCampo(campo(f, 'senha'), 'A senha deve ter no mínimo 6 caracteres.'); ok = false; }
            return ok;
        }
    };

    Object.keys(VALIDADORES).forEach(function (id) {
        var form = document.getElementById(id);
        if (!form) { return; }
        form.noValidate = true; // as mensagens são exibidas pelo script, no lugar do balão do navegador
        form.addEventListener('submit', function (ev) {
            limparErros(form);
            if (!VALIDADORES[id](form)) {
                ev.preventDefault();
                var primeiro = form.querySelector('.invalido');
                if (primeiro) { primeiro.focus(); }
            }
        });
    });

    /* ---------- Busca em tempo real nas tabelas ---------- */
    document.querySelectorAll('input[data-filtro]').forEach(function (input) {
        var corpo = document.getElementById(input.getAttribute('data-filtro'));
        if (!corpo) { return; }

        var vazio = document.createElement('tr');
        vazio.className = 'sem-resultados';
        vazio.hidden = true;
        var celula = document.createElement('td');
        celula.colSpan = corpo.closest('table').querySelectorAll('thead th').length;
        celula.textContent = 'Nenhum resultado encontrado.';
        vazio.appendChild(celula);
        corpo.appendChild(vazio);

        input.addEventListener('input', function () {
            var termo = normalizar(input.value);
            var visiveis = 0;
            corpo.querySelectorAll('tr:not(.sem-resultados):not(.sem-dados)').forEach(function (linha) {
                var mostra = normalizar(linha.textContent).indexOf(termo) !== -1;
                linha.hidden = !mostra;
                if (mostra) { visiveis++; }
            });
            vazio.hidden = visiveis > 0 || corpo.querySelector('.sem-dados') !== null;
        });
    });

    /* ---------- Confirmação antes de excluir ---------- */
    document.querySelectorAll('form[data-confirmar]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!window.confirm(form.getAttribute('data-confirmar'))) { ev.preventDefault(); }
        });
    });

    /* ---------- Filtros com envio automático ---------- */
    document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
        select.addEventListener('change', function () { select.form.submit(); });
    });
})();

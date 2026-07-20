
// js/documentos.js
document.addEventListener('DOMContentLoaded', function() {
    const checkboxes = document.querySelectorAll('.form-check-input');
    const searchInput = document.querySelector('input[name="busca"]');
    const documentos = document.querySelectorAll('.documento-item');

    function filtrarDocumentos() {
        // Coletar categorias selecionadas
        const categoriasSelecionadas = Array.from(document.querySelectorAll('input[name="categoria[]"]:checked')).map(cb => cb.value);
        const tiposSelecionados = Array.from(document.querySelectorAll('input[name="tipo[]"]:checked')).map(cb => cb.value);
        const termoBusca = searchInput ? searchInput.value.toLowerCase() : '';

        documentos.forEach(doc => {
            const categoriaDoc = doc.dataset.categoria;
            const tipoDoc = doc.dataset.tipo;
            const titulo = doc.querySelector('.card-title') ? doc.querySelector('.card-title').textContent.toLowerCase() : '';
            const descricao = doc.querySelector('.text-muted') ? doc.querySelector('.text-muted').textContent.toLowerCase() : '';

            let categoriaOk = categoriasSelecionadas.length === 0 || categoriasSelecionadas.includes(categoriaDoc);
            let tipoOk = tiposSelecionados.length === 0 || tiposSelecionados.includes(tipoDoc);
            let buscaOk = termoBusca === '' || titulo.includes(termoBusca) || descricao.includes(termoBusca);

            if (categoriaOk && tipoOk && buscaOk) {
                doc.style.display = 'block';
            } else {
                doc.style.display = 'none';
            }
        });
    }

    // Adicionar eventos a todos os checkboxes e ao campo de busca
    checkboxes.forEach(cb => cb.addEventListener('change', filtrarDocumentos));
    if (searchInput) {
        searchInput.addEventListener('keyup', filtrarDocumentos);
    }

    // Botão Limpar Filtros (se existir na página)
    const btnLimpar = document.querySelector('a[href="documentos.php"]');
    if (btnLimpar) {
        btnLimpar.addEventListener('click', function(e) {
            // Apenas se for o link de limpar filtros (href="documentos.php")
            // O comportamento padrão já recarrega a página sem filtros, então não precisa fazer nada aqui
        });
    }
});